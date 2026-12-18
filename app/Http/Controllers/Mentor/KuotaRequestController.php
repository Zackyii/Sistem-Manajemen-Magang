<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\KuotaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KuotaRequestController extends Controller
{
    /**
     * Show mentor's bidang quota status, request form, and request history.
     */
    public function index(): View
    {
        $mentor = auth()->user()->mentor;
        $bidang = $mentor?->bidang;

        $requests = $bidang
            ? KuotaRequest::with(['mentor', 'decidedBy'])
                ->where('bidang_id', $bidang->id)
                ->latest()
                ->paginate(15)
            : KuotaRequest::whereRaw('1 = 0')->paginate(15);

        return view('mentor.kuota-requests.index', compact('mentor', 'bidang', 'requests'));
    }

    /**
     * Submit a new quota increase request for the mentor's own bidang.
     */
    public function store(Request $request): RedirectResponse
    {
        $mentor = auth()->user()->mentor;

        if (! $mentor || ! $mentor->bidang_id) {
            return redirect()->route('mentor.kuota-requests.index')
                ->withErrors(['bidang' => 'Anda belum terdaftar di bidang manapun.']);
        }

        $validated = $request->validate([
            'requested_addition' => ['required', 'integer', 'min:1', 'max:50'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        KuotaRequest::create([
            'bidang_id' => $mentor->bidang_id,
            'mentor_id' => $mentor->id,
            'requested_addition' => (int) $validated['requested_addition'],
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return redirect()->route('mentor.kuota-requests.index')
            ->with('success', 'Permintaan penambahan kuota berhasil dikirim ke Superadmin.');
    }
}
