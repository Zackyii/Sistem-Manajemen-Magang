<?php

namespace App\Services;

use App\Models\Bidang;
use App\Models\Mahasiswa;
use App\Models\MahasiswaStatusHistory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MahasiswaLifecycleService
{
    /**
     * Deactivate an active mahasiswa account, revoke all sessions, and record history.
     * Returns true if deactivated, false if already non-active/ineligible (idempotent).
     */
    public function deactivate(
        Mahasiswa $mahasiswa,
        string $reason,
        string $type = 'manual',
        ?int $actorUserId = null
    ): bool {
        return DB::transaction(function () use ($mahasiswa, $reason, $type, $actorUserId): bool {
            $lockedMahasiswa = Mahasiswa::with('user')->lockForUpdate()->findOrFail($mahasiswa->id);
            $user = $lockedMahasiswa->user;

            if ($lockedMahasiswa->status_verifikasi !== 'disetujui' || ! $user || ! $user->isActive()) {
                return false;
            }

            $oldStatus = $user->status;

            $user->forceFill([
                'status' => 'inactive',
                'remember_token' => null,
            ])->save();

            // Revoke all active database sessions immediately
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $lockedMahasiswa->update([
                'deactivated_at' => now(),
                'deactivation_reason' => $reason,
                'deactivation_type' => $type,
                'deactivated_by' => $actorUserId,
            ]);

            MahasiswaStatusHistory::create([
                'mahasiswa_id' => $lockedMahasiswa->id,
                'changed_by' => $actorUserId,
                'action' => $type === 'automatic' ? 'deactivated_automatic' : 'deactivated_manual',
                'old_status' => $oldStatus,
                'new_status' => 'inactive',
                'old_bidang_id' => $lockedMahasiswa->bidang_id,
                'new_bidang_id' => $lockedMahasiswa->bidang_id,
                'old_mentor_id' => $lockedMahasiswa->mentor_id,
                'new_mentor_id' => $lockedMahasiswa->mentor_id,
                'reason' => $reason,
            ]);

            return true;
        });
    }

    /**
     * Reactivate an inactive mahasiswa account after consistency and quota checks.
     */
    public function reactivate(
        Mahasiswa $mahasiswa,
        int $actorUserId,
        ?string $reason = null,
        ?string $newTanggalSelesai = null
    ): void {
        DB::transaction(function () use ($mahasiswa, $actorUserId, $reason, $newTanggalSelesai): void {
            $lockedMahasiswa = Mahasiswa::with('user')->lockForUpdate()->findOrFail($mahasiswa->id);
            $user = $lockedMahasiswa->user;

            if ($lockedMahasiswa->status_verifikasi !== 'disetujui' || ! $user || ! $user->isInactive()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya akun mahasiswa berstatus nonaktif (inactive) yang dapat diaktifkan kembali.',
                ]);
            }

            $effectiveEndDate = $newTanggalSelesai
                ? Carbon::parse($newTanggalSelesai)
                : $lockedMahasiswa->tanggal_selesai;

            $todayJakarta = Carbon::today('Asia/Jakarta');

            if ($effectiveEndDate && $effectiveEndDate->lt($todayJakarta)) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => 'Masa magang mahasiswa ini sudah berakhir. Tetapkan tanggal selesai baru (>= hari ini) untuk mengaktifkan kembali.',
                ]);
            }

            if ($newTanggalSelesai && $lockedMahasiswa->tanggal_mulai && Carbon::parse($newTanggalSelesai)->lt($lockedMahasiswa->tanggal_mulai)) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai magang.',
                ]);
            }

            if ($lockedMahasiswa->bidang_id) {
                $bidang = Bidang::lockForUpdate()->findOrFail($lockedMahasiswa->bidang_id);
                $terisi = $bidang->activeMahasiswas()->count();

                if ($terisi >= $bidang->kuota) {
                    throw ValidationException::withMessages([
                        'bidang_id' => "Kuota bidang {$bidang->nama_bidang} sudah penuh sehingga akun belum dapat diaktifkan kembali.",
                    ]);
                }
            }

            $user->forceFill(['status' => 'active'])->save();

            $lockedMahasiswa->update([
                'tanggal_selesai' => $newTanggalSelesai ?? $lockedMahasiswa->tanggal_selesai,
                'deactivated_at' => null,
                'deactivation_reason' => null,
                'deactivation_type' => null,
                'deactivated_by' => null,
            ]);

            MahasiswaStatusHistory::create([
                'mahasiswa_id' => $lockedMahasiswa->id,
                'changed_by' => $actorUserId,
                'action' => 'reactivated',
                'old_status' => 'inactive',
                'new_status' => 'active',
                'old_bidang_id' => $lockedMahasiswa->bidang_id,
                'new_bidang_id' => $lockedMahasiswa->bidang_id,
                'old_mentor_id' => $lockedMahasiswa->mentor_id,
                'new_mentor_id' => $lockedMahasiswa->mentor_id,
                'reason' => $reason ?? 'Diaktifkan kembali oleh administrator.',
            ]);
        });
    }
}
