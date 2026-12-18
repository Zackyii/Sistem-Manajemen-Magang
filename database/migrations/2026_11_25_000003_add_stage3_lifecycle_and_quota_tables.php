<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Expand users.status to support 'inactive'
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_status_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_status_check CHECK (status::text = ANY (ARRAY['pending'::character varying, 'active'::character varying, 'rejected'::character varying, 'inactive'::character varying]::text[]))");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('status', ['pending', 'active', 'rejected', 'inactive'])
                    ->default('pending')
                    ->change();
            });
        }

        // 2. Add mentor_id and deactivation metadata columns to mahasiswas
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->foreignId('mentor_id')->nullable()->after('bidang_id')
                ->constrained('mentors')
                ->nullOnDelete();
            $table->timestamp('deactivated_at')->nullable()->after('catatan_verifikasi');
            $table->text('deactivation_reason')->nullable()->after('deactivated_at');
            $table->string('deactivation_type', 20)->nullable()->after('deactivation_reason');
            $table->foreignId('deactivated_by')->nullable()->after('deactivation_type')
                ->constrained('users')
                ->nullOnDelete();
        });

        // 3. Create mahasiswa_status_histories table
        Schema::create('mahasiswa_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswas')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('old_status', 30)->nullable();
            $table->string('new_status', 30)->nullable();
            $table->foreignId('old_bidang_id')->nullable()->constrained('bidang')->nullOnDelete();
            $table->foreignId('new_bidang_id')->nullable()->constrained('bidang')->nullOnDelete();
            $table->foreignId('old_mentor_id')->nullable()->constrained('mentors')->nullOnDelete();
            $table->foreignId('new_mentor_id')->nullable()->constrained('mentors')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        // 4. Create kuota_requests table
        Schema::create('kuota_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bidang_id')->constrained('bidang')->cascadeOnDelete();
            $table->foreignId('mentor_id')->constrained('mentors')->cascadeOnDelete();
            $table->unsignedInteger('requested_addition');
            $table->unsignedInteger('approved_addition')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kuota_requests');
        Schema::dropIfExists('mahasiswa_status_histories');

        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->dropForeign(['deactivated_by']);
            $table->dropForeign(['mentor_id']);
            $table->dropColumn([
                'mentor_id',
                'deactivated_at',
                'deactivation_reason',
                'deactivation_type',
                'deactivated_by',
            ]);
        });

        // Only narrow users.status check constraint if no rows use 'inactive'
        if (DB::getDriverName() === 'pgsql') {
            $hasInactive = DB::table('users')->where('status', 'inactive')->exists();
            if (! $hasInactive) {
                DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_status_check');
                DB::statement("ALTER TABLE users ADD CONSTRAINT users_status_check CHECK (status::text = ANY (ARRAY['pending'::character varying, 'active'::character varying, 'rejected'::character varying]::text[]))");
            }
        }
    }
};
