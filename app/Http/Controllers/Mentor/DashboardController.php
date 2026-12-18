<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\Kehadiran;
use App\Models\Tanggalan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the mentor dashboard — location monitoring view.
     * Approve/reject removed; shows attendance + location data for today.
     */
    public function index(): View
    {
        $mentor = auth()->user()->mentor;

        $mahasiswas = $mentor->bidang
            ? $mentor->bidang->activeMahasiswas()->with('mentor')->get()
            : collect();

        $mahasiswaIds = $mahasiswas->pluck('id');

        $stats = [
            'total_mahasiswa' => $mahasiswas->count(),
            'kehadiran_hari_ini' => Kehadiran::whereIn('mahasiswa_id', $mahasiswaIds)
                ->whereDate('tanggal', today())
                ->count(),
            'logbook_pending' => Tanggalan::whereIn('mahasiswa_id', $mahasiswaIds)
                ->where('status_logbook', 'submitted')
                ->count(),
            'hadir_hari_ini' => Kehadiran::whereIn('mahasiswa_id', $mahasiswaIds)
                ->whereDate('tanggal', today())
                ->whereIn('status', ['hadir', 'terlambat'])
                ->count(),
        ];

        // Today's attendance with location info — no pending filter (monitoring, not verification)
        $kehadiranHariIni = Kehadiran::with('mahasiswa')
            ->whereIn('mahasiswa_id', $mahasiswaIds)
            ->whereDate('tanggal', today())
            ->latest()
            ->take(10)
            ->get();

        return view('mentor.dashboard', compact('mentor', 'mahasiswas', 'stats', 'kehadiranHariIni'));
    }
}
