<?php

namespace App\Console\Commands;

use App\Models\Mahasiswa;
use App\Services\MahasiswaLifecycleService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class DeactivateExpiredMahasiswaCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mahasiswa:deactivate-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menonaktifkan otomatis akun mahasiswa yang tanggal selesai magangnya telah berakhir.';

    /**
     * Execute the console command.
     */
    public function handle(MahasiswaLifecycleService $lifecycleService): int
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        $expiredMahasiswas = Mahasiswa::with('user')
            ->where('status_verifikasi', 'disetujui')
            ->whereNotNull('tanggal_selesai')
            ->whereDate('tanggal_selesai', '<', $today)
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->get();

        $count = 0;

        foreach ($expiredMahasiswas as $mahasiswa) {
            $deactivated = $lifecycleService->deactivate(
                $mahasiswa,
                'Penonaktifan otomatis karena masa magang telah berakhir.',
                'automatic',
                null
            );

            if ($deactivated) {
                $count++;
            }
        }

        $this->info("{$count} akun mahasiswa berhasil dinonaktifkan secara otomatis.");

        return self::SUCCESS;
    }
}
