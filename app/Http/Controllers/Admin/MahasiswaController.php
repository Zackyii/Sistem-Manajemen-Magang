<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Mahasiswa;
use App\Models\MahasiswaStatusHistory;
use App\Models\Mentor;
use App\Models\User;
use App\Services\MahasiswaLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    /**
     * List all mahasiswa with filter support.
     */
    public function index(Request $request): View
    {
        $query = Mahasiswa::with(['user', 'bidang', 'mentor', 'addedBy'])
            ->when($request->filled('status'), fn ($q) => $q->where('status_verifikasi', $request->status))
            ->when($request->filled('account_status'), function ($q) use ($request) {
                $q->whereHas('user', fn ($uq) => $uq->where('status', $request->account_status));
            })
            ->when($request->filled('search'), fn ($q) => $q->where('nama', 'ilike', '%'.$request->search.'%'))
            ->latest();

        $mahasiswas = $query->paginate(15)->withQueryString();
        $bidangs = Bidang::all();

        return view('admin.mahasiswa.index', compact('mahasiswas', 'bidangs'));
    }

    /**
     * Show mahasiswa registration detail, placement, lifecycle, and history.
     */
    public function show(Mahasiswa $mahasiswa): View
    {
        $mahasiswa->load([
            'user',
            'bidang',
            'mentor',
            'addedBy',
            'deactivatedBy',
            'statusHistories.changedBy',
            'statusHistories.oldBidang',
            'statusHistories.newBidang',
            'statusHistories.oldMentor',
            'statusHistories.newMentor',
        ]);

        $bidangs = Bidang::orderBy('nama_bidang')->get();
        $mentors = Mentor::with('bidang')->orderBy('nama')->get();

        return view('admin.mahasiswa.show', compact('mahasiswa', 'bidangs', 'mentors'));
    }

    /**
     * Approve mahasiswa account.
     */
    public function approve(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $validated = $request->validate([
            'bidang_id' => ['nullable', 'exists:bidang,id'],
            'mentor_id' => ['nullable', 'exists:mentors,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $bidangId = $validated['bidang_id'] ?? null;
        $mentorId = $validated['mentor_id'] ?? null;

        DB::transaction(function () use ($mahasiswa, $bidangId, $mentorId, $validated) {
            $lockedMahasiswa = Mahasiswa::lockForUpdate()->findOrFail($mahasiswa->id);

            if ($lockedMahasiswa->status_verifikasi !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Akun mahasiswa ini sudah diproses sebelumnya.',
                ]);
            }

            $this->validateMentorBidangMatch($bidangId ? (int) $bidangId : null, $mentorId ? (int) $mentorId : null);

            if ($bidangId) {
                $bidang = Bidang::lockForUpdate()->findOrFail($bidangId);
                $terisi = $bidang->activeMahasiswas()->count();

                if ($terisi >= $bidang->kuota) {
                    throw ValidationException::withMessages([
                        'bidang_id' => "Kuota bidang {$bidang->nama_bidang} sudah penuh.",
                    ]);
                }
            }

            $oldStatus = $lockedMahasiswa->user->status;
            $oldBidangId = $lockedMahasiswa->bidang_id;
            $oldMentorId = $lockedMahasiswa->mentor_id;

            $lockedMahasiswa->update([
                'status_verifikasi' => 'disetujui',
                'bidang_id' => $bidangId,
                'mentor_id' => $mentorId,
                'tanggal_mulai' => $validated['tanggal_mulai'] ?? $lockedMahasiswa->tanggal_mulai,
                'tanggal_selesai' => $validated['tanggal_selesai'] ?? $lockedMahasiswa->tanggal_selesai,
                'catatan_verifikasi' => null,
            ]);

            $lockedMahasiswa->user->update(['status' => 'active']);

            MahasiswaStatusHistory::create([
                'mahasiswa_id' => $lockedMahasiswa->id,
                'changed_by' => auth()->id(),
                'action' => 'approved',
                'old_status' => $oldStatus,
                'new_status' => 'active',
                'old_bidang_id' => $oldBidangId,
                'new_bidang_id' => $bidangId,
                'old_mentor_id' => $oldMentorId,
                'new_mentor_id' => $mentorId,
            ]);
        });

        return redirect()->route('admin.mahasiswa.index')
            ->with('success', "Mahasiswa {$mahasiswa->nama} berhasil disetujui.");
    }

    /**
     * Reject mahasiswa account.
     */
    public function reject(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($mahasiswa, $validated) {
            $lockedMahasiswa = Mahasiswa::lockForUpdate()->findOrFail($mahasiswa->id);

            if ($lockedMahasiswa->status_verifikasi !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Akun mahasiswa ini sudah diproses sebelumnya.',
                ]);
            }

            $oldStatus = $lockedMahasiswa->user->status;
            $oldBidangId = $lockedMahasiswa->bidang_id;
            $oldMentorId = $lockedMahasiswa->mentor_id;

            $lockedMahasiswa->update([
                'status_verifikasi' => 'ditolak',
                'catatan_verifikasi' => $validated['catatan_verifikasi'],
                'bidang_id' => null,
                'mentor_id' => null,
            ]);

            $lockedMahasiswa->user->update(['status' => 'rejected']);

            MahasiswaStatusHistory::create([
                'mahasiswa_id' => $lockedMahasiswa->id,
                'changed_by' => auth()->id(),
                'action' => 'rejected',
                'old_status' => $oldStatus,
                'new_status' => 'rejected',
                'old_bidang_id' => $oldBidangId,
                'new_bidang_id' => null,
                'old_mentor_id' => $oldMentorId,
                'new_mentor_id' => null,
                'reason' => $validated['catatan_verifikasi'],
            ]);
        });

        return redirect()->route('admin.mahasiswa.index')
            ->with('success', "Mahasiswa {$mahasiswa->nama} telah ditolak.");
    }

    /**
     * Update placement (bidang, personal mentor, and internship dates) for approved mahasiswa.
     */
    public function updatePlacement(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $validated = $request->validate([
            'bidang_id' => ['nullable', 'exists:bidang,id'],
            'mentor_id' => ['nullable', 'exists:mentors,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        DB::transaction(function () use ($mahasiswa, $validated) {
            $lockedMahasiswa = Mahasiswa::with('user')->lockForUpdate()->findOrFail($mahasiswa->id);

            if ($lockedMahasiswa->status_verifikasi !== 'disetujui') {
                throw ValidationException::withMessages([
                    'status' => 'Penempatan hanya dapat diatur untuk mahasiswa yang sudah disetujui.',
                ]);
            }

            $newBidangId = isset($validated['bidang_id']) && $validated['bidang_id'] !== ''
                ? (int) $validated['bidang_id']
                : null;
            $newMentorId = isset($validated['mentor_id']) && $validated['mentor_id'] !== ''
                ? (int) $validated['mentor_id']
                : null;

            $oldBidangId = $lockedMahasiswa->bidang_id;
            $oldMentorId = $lockedMahasiswa->mentor_id;

            // If bidang changed and no mentor_id explicitly chosen, clear incompatible old mentor
            if ($newBidangId !== $oldBidangId && $newMentorId === $oldMentorId) {
                $newMentorId = null;
            }

            $this->validateMentorBidangMatch($newBidangId, $newMentorId);

            // Lock involved bidang records in consistent ID order to prevent deadlocks
            $bidangIdsToLock = collect([$oldBidangId, $newBidangId])
                ->filter()
                ->unique()
                ->sort()
                ->values();

            $lockedBidangs = collect();
            foreach ($bidangIdsToLock as $lockBidangId) {
                $lockedBidangs[$lockBidangId] = Bidang::lockForUpdate()->findOrFail($lockBidangId);
            }

            // Check quota only when moving into a new bidang and student user is active
            if ($newBidangId && $newBidangId !== $oldBidangId && $lockedMahasiswa->user->isActive()) {
                $targetBidang = $lockedBidangs[$newBidangId];
                $terisi = $targetBidang->activeMahasiswas()->count();

                if ($terisi >= $targetBidang->kuota) {
                    throw ValidationException::withMessages([
                        'bidang_id' => "Kuota bidang {$targetBidang->nama_bidang} sudah penuh.",
                    ]);
                }
            }

            $lockedMahasiswa->update([
                'bidang_id' => $newBidangId,
                'mentor_id' => $newMentorId,
                'tanggal_mulai' => $validated['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $validated['tanggal_selesai'] ?? null,
            ]);

            if ($oldBidangId !== $newBidangId || $oldMentorId !== $newMentorId) {
                MahasiswaStatusHistory::create([
                    'mahasiswa_id' => $lockedMahasiswa->id,
                    'changed_by' => auth()->id(),
                    'action' => 'placement_updated',
                    'old_status' => $lockedMahasiswa->user->status,
                    'new_status' => $lockedMahasiswa->user->status,
                    'old_bidang_id' => $oldBidangId,
                    'new_bidang_id' => $newBidangId,
                    'old_mentor_id' => $oldMentorId,
                    'new_mentor_id' => $newMentorId,
                ]);
            }
        });

        return redirect()->route('admin.mahasiswa.show', $mahasiswa)
            ->with('success', 'Penempatan bidang, mentor personal, dan periode magang berhasil diperbarui.');
    }

    /**
     * Manually deactivate an active mahasiswa account (with mandatory reason) and revoke sessions.
     */
    public function deactivate(Request $request, Mahasiswa $mahasiswa, MahasiswaLifecycleService $lifecycleService): RedirectResponse
    {
        $validated = $request->validate([
            'deactivation_reason' => ['required', 'string', 'max:500'],
        ]);

        $deactivated = $lifecycleService->deactivate(
            $mahasiswa,
            $validated['deactivation_reason'],
            'manual',
            auth()->id()
        );

        if (! $deactivated) {
            return redirect()->route('admin.mahasiswa.show', $mahasiswa)
                ->withErrors(['status' => 'Akun mahasiswa ini tidak berada dalam status aktif yang dapat dinonaktifkan.']);
        }

        return redirect()->route('admin.mahasiswa.show', $mahasiswa)
            ->with('success', "Akun mahasiswa {$mahasiswa->nama} berhasil dinonaktifkan dan sesi aktif telah dicabut.");
    }

    /**
     * Reactivate an inactive mahasiswa account after checking dates and bidang quota.
     */
    public function reactivate(Request $request, Mahasiswa $mahasiswa, MahasiswaLifecycleService $lifecycleService): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
            'tanggal_selesai' => ['nullable', 'date'],
        ]);

        $lifecycleService->reactivate(
            $mahasiswa,
            (int) auth()->id(),
            $validated['reason'] ?? null,
            $validated['tanggal_selesai'] ?? null
        );

        return redirect()->route('admin.mahasiswa.show', $mahasiswa)
            ->with('success', "Akun mahasiswa {$mahasiswa->nama} berhasil diaktifkan kembali.");
    }

    /**
     * Show registration form for creating mahasiswa by admin.
     */
    public function create(): View
    {
        $bidangs = Bidang::orderBy('nama_bidang')->get();
        $mentors = Mentor::with('bidang')->orderBy('nama')->get();

        return view('admin.mahasiswa.create', compact('bidangs', 'mentors'));
    }

    /**
     * Store a new mahasiswa created by admin.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'nama' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:50', 'unique:mahasiswas,nim'],
            'asal_universitas' => ['required', 'string', 'max:255'],
            'program_studi' => ['required', 'string', 'max:255'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'bidang_id' => ['nullable', 'exists:bidang,id'],
            'mentor_id' => ['nullable', 'exists:mentors,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'dokumen_pendaftaran' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $request->file('dokumen_pendaftaran');
        $path = Storage::disk('local')->putFileAs(
            'pendaftaran',
            $file,
            uniqid('adm_', true).'.'.$file->getClientOriginalExtension()
        );

        try {
            DB::transaction(function () use ($validated, $path) {
                $bidangId = isset($validated['bidang_id']) ? (int) $validated['bidang_id'] : null;
                $mentorId = isset($validated['mentor_id']) ? (int) $validated['mentor_id'] : null;

                $this->validateMentorBidangMatch($bidangId, $mentorId);

                if ($bidangId) {
                    $bidang = Bidang::lockForUpdate()->findOrFail($bidangId);
                    $terisi = $bidang->activeMahasiswas()->count();

                    if ($terisi >= $bidang->kuota) {
                        throw ValidationException::withMessages([
                            'bidang_id' => "Kuota bidang {$bidang->nama_bidang} sudah penuh.",
                        ]);
                    }
                }

                $user = User::create([
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role' => 'mahasiswa',
                    'status' => 'active',
                ]);

                $mahasiswa = Mahasiswa::create([
                    'user_id' => $user->id,
                    'added_by_user_id' => auth()->id(),
                    'bidang_id' => $bidangId,
                    'mentor_id' => $mentorId,
                    'nama' => $validated['nama'],
                    'nim' => $validated['nim'] ?? null,
                    'asal_universitas' => $validated['asal_universitas'],
                    'program_studi' => $validated['program_studi'],
                    'no_telepon' => $validated['no_telepon'] ?? null,
                    'tanggal_mulai' => $validated['tanggal_mulai'] ?? null,
                    'tanggal_selesai' => $validated['tanggal_selesai'] ?? null,
                    'status_verifikasi' => 'disetujui',
                    'dokumen_pendaftaran' => $path,
                ]);

                MahasiswaStatusHistory::create([
                    'mahasiswa_id' => $mahasiswa->id,
                    'changed_by' => auth()->id(),
                    'action' => 'created_by_admin',
                    'old_status' => null,
                    'new_status' => 'active',
                    'old_bidang_id' => null,
                    'new_bidang_id' => $bidangId,
                    'old_mentor_id' => null,
                    'new_mentor_id' => $mentorId,
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('admin.mahasiswa.index')
            ->with('success', 'Mahasiswa berhasil ditambahkan.');
    }

    /**
     * Validate that personal mentor belongs to the selected bidang.
     */
    private function validateMentorBidangMatch(?int $bidangId, ?int $mentorId): void
    {
        if (! $mentorId) {
            return;
        }

        if (! $bidangId) {
            throw ValidationException::withMessages([
                'mentor_id' => 'Bidang penempatan wajib dipilih sebelum menetapkan mentor personal.',
            ]);
        }

        $mentor = Mentor::findOrFail($mentorId);

        if ((int) $mentor->bidang_id !== $bidangId) {
            throw ValidationException::withMessages([
                'mentor_id' => 'Mentor personal harus berasal dari bidang yang sama dengan mahasiswa.',
            ]);
        }
    }
}
