<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BidangController extends Controller
{
    /**
     * List all bidang.
     */
    public function index(): View
    {
        $bidangs = Bidang::withCount([
            'mentors',
            'activeMahasiswas as active_mahasiswas_count',
        ])->latest()->paginate(15);

        return view('admin.bidang.index', compact('bidangs'));
    }

    /**
     * Store a new bidang.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_bidang' => ['required', 'string', 'max:255', 'unique:bidang,nama_bidang'],
            'kuota' => ['required', 'integer', 'min:1'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        Bidang::create($validated);

        return redirect()->route('admin.bidang.index')
            ->with('success', 'Bidang berhasil ditambahkan.');
    }

    /**
     * Update bidang.
     */
    public function update(Request $request, Bidang $bidang): RedirectResponse
    {
        $validated = $request->validate([
            'nama_bidang' => ['required', 'string', 'max:255', 'unique:bidang,nama_bidang,'.$bidang->id],
            'kuota' => ['required', 'integer', 'min:1'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($bidang, $validated) {
            $lockedBidang = Bidang::lockForUpdate()->findOrFail($bidang->id);
            $activeCount = $lockedBidang->activeMahasiswas()->count();

            if ((int) $validated['kuota'] < $activeCount) {
                throw ValidationException::withMessages([
                    'kuota' => "Kuota tidak boleh lebih kecil dari jumlah mahasiswa aktif saat ini ({$activeCount} orang).",
                ]);
            }

            $lockedBidang->update($validated);
        });

        return redirect()->route('admin.bidang.index')
            ->with('success', 'Bidang berhasil diperbarui.');
    }

    /**
     * Delete bidang (blocked if related records exist).
     */
    public function destroy(Bidang $bidang): RedirectResponse
    {
        $hasRelations = $bidang->mahasiswas()->exists()
            || $bidang->mentors()->exists()
            || $bidang->pengumuman()->exists()
            || $bidang->kuotaRequests()->exists();

        if ($hasRelations) {
            return redirect()->route('admin.bidang.index')
                ->withErrors(['bidang' => "Bidang {$bidang->nama_bidang} tidak dapat dihapus karena masih memiliki data terkait (mahasiswa, mentor, atau pengumuman)."]);
        }

        $bidang->delete();

        return redirect()->route('admin.bidang.index')
            ->with('success', 'Bidang berhasil dihapus.');
    }
}
