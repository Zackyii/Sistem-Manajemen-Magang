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
        // Add email column to users table
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->unique()->after('password');
        });

        // Add added_by_user_id column to mahasiswas table
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->foreignId('added_by_user_id')->nullable()->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        // Add partial unique index on mahasiswas.nim (only where nim is NOT NULL)
        // PostgreSQL supports partial indexes natively.
        // SQLite (used in tests) supports partial indexes via rawIndex.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS mahasiswas_nim_unique ON mahasiswas (nim) WHERE nim IS NOT NULL'
            );
        } else {
            // SQLite partial index syntax
            DB::statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS mahasiswas_nim_unique ON mahasiswas (nim) WHERE nim IS NOT NULL'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop partial index first
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS mahasiswas_nim_unique');
        } else {
            DB::statement('DROP INDEX IF EXISTS mahasiswas_nim_unique');
        }

        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->dropForeign(['added_by_user_id']);
            $table->dropColumn('added_by_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn('email');
        });
    }
};
