<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    /**
     * List mahasiswa in the mentor's bidang.
     */
    public function index(Request $request): View
    {
        $mentor = auth()->user()->mentor;

        $mahasiswas = $mentor?->bidang_id
            ? Mahasiswa::with(['user', 'bidang', 'mentor', 'addedBy'])
                ->where('bidang_id', $mentor->bidang_id)
                ->when($request->filled('search'), fn ($q) => $q->where('nama', 'ilike', '%'.$request->search.'%'))
                ->latest()
                ->paginate(15)
                ->withQueryString()
            : Mahasiswa::whereRaw('1 = 0')->paginate(15);

        return view('mentor.mahasiswa.index', compact('mentor', 'mahasiswas'));
    }

    /**
     * Show form to add a new mahasiswa under the mentor's bidang.
     */
    public function create(): View|RedirectResponse
    {
        $mentor = auth()->user()->mentor;

        if (! $mentor || ! $mentor->bidang_id) {
            return redirect()->route('mentor.mahasiswa.index')
                ->withErrors(['bidang' => 'Anda belum ditempatkan di bidang manapun sehingga tidak dapat menambahkan mahasiswa.']);
        }

        return view('mentor.mahasiswa.create', compact('mentor'));
    }

    /**
     * Store a new mahasiswa created by mentor (auto-active, locked to mentor's bidang).
     */
    public function store(Request $request): RedirectResponse
    {
        $mentor = auth()->user()->mentor;

        if (! $mentor || ! $mentor->bidang_id) {
            return redirect()->route('mentor.mahasiswa.index')
                ->withErrors(['bidang' => 'Anda belum ditempatkan di bidang manapun sehingga tidak dapat menambahkan mahasiswa.']);
        }

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'nama' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:50', 'unique:mahasiswas,nim'],
            'asal_universitas' => ['required', 'string', 'max:255'],
            'program_studi' => ['required', 'string', 'max:255'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'dokumen_pendaftaran' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $request->file('dokumen_pendaftaran');
        $path = Storage::disk('local')->putFileAs(
            'pendaftaran',
            $file,
            uniqid('mnt_', true).'.'.$file->getClientOriginalExtension()
        );

        try {
            DB::transaction(function () use ($validated, $path, $mentor) {
                $bidang = Bidang::lockForUpdate()->findOrFail($mentor->bidang_id);
                $terisi = $bidang->activeMahasiswas()->count();

                if ($terisi >= $bidang->kuota) {
                    throw ValidationException::withMessages([
                        'bidang' => "Kuota bidang {$bidang->nama_bidang} sudah penuh.",
                    ]);
                }

                $user = User::create([
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role' => 'mahasiswa',
                    'status' => 'active',
                ]);

                Mahasiswa::create([
                    'user_id' => $user->id,
                    'added_by_user_id' => auth()->id(),
                    'bidang_id' => $mentor->bidang_id,
                    'nama' => $validated['nama'],
                    'nim' => $validated['nim'] ?? null,
                    'asal_universitas' => $validated['asal_universitas'],
                    'program_studi' => $validated['program_studi'],
                    'no_telepon' => $validated['no_telepon'] ?? null,
                    'status_verifikasi' => 'disetujui',
                    'dokumen_pendaftaran' => $path,
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('mentor.mahasiswa.index')
            ->with('success', 'Mahasiswa berhasil ditambahkan dan langsung aktif.');
    }

    /**
     * Show mahasiswa detail (restricted strictly to mentor's current bidang).
     */
    public function show(Mahasiswa $mahasiswa): View
    {
        $mentor = auth()->user()->mentor;

        $sameBidang = $mentor?->bidang_id !== null && $mahasiswa->bidang_id === $mentor->bidang_id;

        abort_if(! $sameBidang, 403, 'Anda tidak berwenang mengakses data mahasiswa ini.');

        $mahasiswa->load(['user', 'bidang', 'mentor', 'addedBy']);

        return view('mentor.mahasiswa.show', compact('mahasiswa'));
    }
}
