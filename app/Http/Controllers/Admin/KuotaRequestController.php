<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\KuotaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KuotaRequestController extends Controller
{
    /**
     * List all quota increase requests from mentors.
     */
    public function index(Request $request): View
    {
        $requests = KuotaRequest::with(['bidang', 'mentor.user', 'decidedBy'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $pendingCount = KuotaRequest::where('status', 'pending')->count();

        return view('admin.kuota-requests.index', compact('requests', 'pendingCount'));
    }

    /**
     * Approve a quota increase request atomically.
     */
    public function approve(Request $request, KuotaRequest $kuotaRequest): RedirectResponse
    {
        $validated = $request->validate([
            'approved_addition' => ['required', 'integer', 'min:1', 'max:100'],
            'decision_note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($kuotaRequest, $validated) {
            $lockedRequest = KuotaRequest::lockForUpdate()->findOrFail($kuotaRequest->id);

            if (! $lockedRequest->isPending()) {
                throw ValidationException::withMessages([
                    'status' => 'Permintaan kuota ini sudah diproses sebelumnya.',
                ]);
            }

            $bidang = Bidang::lockForUpdate()->findOrFail($lockedRequest->bidang_id);
            $bidang->update([
                'kuota' => $bidang->kuota + (int) $validated['approved_addition'],
            ]);

            $lockedRequest->update([
                'status' => 'approved',
                'approved_addition' => (int) $validated['approved_addition'],
                'decided_by' => auth()->id(),
                'decision_note' => $validated['decision_note'] ?? null,
                'decided_at' => now(),
            ]);
        });

        return redirect()->route('admin.kuota-requests.index')
            ->with('success', 'Permintaan penambahan kuota disetujui dan kuota bidang telah diperbarui.');
    }

    /**
     * Reject a quota increase request.
     */
    public function reject(Request $request, KuotaRequest $kuotaRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision_note' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($kuotaRequest, $validated) {
            $lockedRequest = KuotaRequest::lockForUpdate()->findOrFail($kuotaRequest->id);

            if (! $lockedRequest->isPending()) {
                throw ValidationException::withMessages([
                    'status' => 'Permintaan kuota ini sudah diproses sebelumnya.',
                ]);
            }

            $lockedRequest->update([
                'status' => 'rejected',
                'approved_addition' => null,
                'decided_by' => auth()->id(),
                'decision_note' => $validated['decision_note'],
                'decided_at' => now(),
            ]);
        });

        return redirect()->route('admin.kuota-requests.index')
            ->with('success', 'Permintaan penambahan kuota telah ditolak.');
    }
}
