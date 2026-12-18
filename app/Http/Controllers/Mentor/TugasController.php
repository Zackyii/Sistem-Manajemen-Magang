<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Tanggalan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TugasController extends Controller
{
    /**
     * Show task assignment form.
     */
    public function index(): View
    {
        $mentor = auth()->user()->mentor;
        $mahasiswas = $mentor->bidang
            ? $mentor->bidang->activeMahasiswas()->get()
            : collect();

        $tugas = Tanggalan::with('mahasiswa')
            ->whereNotNull('info_tugas')
            ->whereIn('mahasiswa_id', $mahasiswas->pluck('id'))
            ->latest()
            ->paginate(10);

        $tugasTerbaru = $tugas;

        return view('mentor.tugas.index', compact('mentor', 'mahasiswas', 'tugasTerbaru', 'tugas'));
    }

    /**
     * Assign a task to a mahasiswa.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->mergeIfMissing(['tanggal' => today()->toDateString()]);

        $validated = $request->validate([
            'mahasiswa_id' => ['required', 'exists:mahasiswas,id'],
            'tanggal' => ['required', 'date'],
            'info_tugas' => ['required', 'string', 'max:500'],
            'deadline_tugas' => ['nullable', 'date'],
        ]);

        $mentor = auth()->user()->mentor;

        $mahasiswa = Mahasiswa::with('user')->findOrFail($validated['mahasiswa_id']);
        abort_if(
            ! $mentor || ! $mentor->bidang_id || $mahasiswa->bidang_id !== $mentor->bidang_id,
            403,
            'Anda tidak berwenang memberikan tugas kepada mahasiswa dari bidang lain.'
        );
        abort_if(
            $mahasiswa->status_verifikasi !== 'disetujui' || ! $mahasiswa->user?->isActive(),
            403,
            'Tugas hanya dapat diberikan kepada mahasiswa yang sudah disetujui dan berstatus aktif.'
        );

        $entry = Tanggalan::where('mahasiswa_id', $validated['mahasiswa_id'])
            ->whereDate('tanggal', $validated['tanggal'])
            ->first();

        if ($entry) {
            $entry->update([
                'mentor_id' => $mentor->id,
                'info_tugas' => $validated['info_tugas'],
                'deadline_tugas' => $validated['deadline_tugas'] ?? null,
            ]);
        } else {
            Tanggalan::create([
                'mahasiswa_id' => $validated['mahasiswa_id'],
                'tanggal' => $validated['tanggal'],
                'mentor_id' => $mentor->id,
                'info_tugas' => $validated['info_tugas'],
                'deadline_tugas' => $validated['deadline_tugas'] ?? null,
            ]);
        }

        return redirect()->route('mentor.tugas.index')
            ->with('success', 'Tugas berhasil diberikan.');
    }
}
