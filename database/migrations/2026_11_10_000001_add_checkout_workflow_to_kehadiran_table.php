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
        Schema::table('kehadiran', function (Blueprint $table) {
            $table->string('status_checkout', 30)->default('not_checked_out')->after('status');
            $table->text('alasan_checkout_terlambat')->nullable()->after('status_checkout');
            $table->foreignId('checkout_decided_by')->nullable()->after('alasan_checkout_terlambat')->constrained('mentors')->nullOnDelete();
            $table->timestampTz('checkout_decided_at')->nullable()->after('checkout_decided_by');
            $table->text('catatan_mentor_checkout')->nullable()->after('checkout_decided_at');

            $table->index(['tanggal', 'status_checkout']);
        });

        // Enforce valid checkout statuses at the PostgreSQL database level
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE kehadiran ADD CONSTRAINT chk_kehadiran_status_checkout CHECK (status_checkout IN (
                'not_required',
                'not_checked_out',
                'normal',
                'legacy_completed',
                'terlambat_pending',
                'terlambat_disetujui',
                'terlambat_ditolak'
            ))");
        }

        // Backfill historical attendance records accurately without altering historical attendance status
        DB::statement("
            UPDATE kehadiran
            SET status_checkout = CASE
                WHEN status IN ('izin', 'sakit', 'alpha') THEN 'not_required'
                WHEN waktu_keluar IS NULL THEN 'not_checked_out'
                WHEN waktu_keluar BETWEEN '15:00:00' AND '17:00:00' THEN 'normal'
                ELSE 'legacy_completed'
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Guard against accidental loss of historical and operational checkout data
        $hasCheckoutMetadata = DB::table('kehadiran')
            ->whereIn('status_checkout', [
                'normal',
                'legacy_completed',
                'terlambat_pending',
                'terlambat_disetujui',
                'terlambat_ditolak',
            ])
            ->orWhereNotNull('alasan_checkout_terlambat')
            ->orWhereNotNull('checkout_decided_by')
            ->orWhereNotNull('checkout_decided_at')
            ->orWhereNotNull('catatan_mentor_checkout')
            ->exists();

        if ($hasCheckoutMetadata) {
            throw new RuntimeException(
                "Rollback DIBATALKAN demi keamanan data: Ditemukan metadata status_checkout (normal, legacy_completed, pengajuan terlambat, atau keputusan mentor) pada tabel 'kehadiran'. ".
                'Operasi rollback berpotensi menghilangkan riwayat check-out. Lakukan backup data secara manual sebelum melanjutkan rollback jika tindakan ini disengaja.'
            );
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE kehadiran DROP CONSTRAINT IF EXISTS chk_kehadiran_status_checkout');
        }

        Schema::table('kehadiran', function (Blueprint $table) {
            $table->dropForeign(['checkout_decided_by']);
            $table->dropIndex(['tanggal', 'status_checkout']);
            $table->dropColumn([
                'status_checkout',
                'alasan_checkout_terlambat',
                'checkout_decided_by',
                'checkout_decided_at',
                'catatan_mentor_checkout',
            ]);
        });
    }
};
