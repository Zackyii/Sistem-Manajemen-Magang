<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('auth.login');
    }

    /**
     * Handle login form submission.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            if (! $user->isActive()) {
                Auth::logout();
                $request->session()->invalidate();

                $message = match ($user->status) {
                    'pending' => 'Akun Anda sedang menunggu verifikasi oleh Superadmin.',
                    'rejected' => 'Akun Anda telah ditolak. Hubungi administrator untuk informasi lebih lanjut.',
                    'inactive' => 'Akun Anda telah dinonaktifkan karena masa magang selesai atau dinonaktifkan oleh administrator.',
                    default => 'Akun Anda tidak aktif.',
                };

                return back()->withErrors([
                    'username' => $message,
                ])->onlyInput('username');
            }

            return $this->redirectByRole($user->role);
        }

        return back()->withErrors([
            'username' => 'Username atau password salah.',
        ])->onlyInput('username');
    }

    /**
     * Show the registration form.
     */
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('auth.register');
    }

    /**
     * Handle registration form submission.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'nama' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:50', 'unique:mahasiswas,nim'],
            'asal_universitas' => ['required', 'string', 'max:255'],
            'program_studi' => ['required', 'string', 'max:255'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'dokumen_pendaftaran' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        // Upload file first (before transaction so we have path to cleanup on failure)
        $file = $request->file('dokumen_pendaftaran');
        $path = Storage::disk('local')->putFileAs(
            'pendaftaran',
            $file,
            uniqid('reg_', true).'.'.$file->getClientOriginalExtension()
        );

        try {
            DB::transaction(function () use ($validated, $path) {
                $user = User::create([
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role' => 'mahasiswa',
                    'status' => 'pending',
                ]);

                Mahasiswa::create([
                    'user_id' => $user->id,
                    'nama' => $validated['nama'],
                    'nim' => $validated['nim'] ?? null,
                    'asal_universitas' => $validated['asal_universitas'],
                    'program_studi' => $validated['program_studi'],
                    'no_telepon' => $validated['no_telepon'] ?? null,
                    'status_verifikasi' => 'pending',
                    'dokumen_pendaftaran' => $path,
                ]);
            });
        } catch (\Throwable $e) {
            // Atomic consistency: delete file if DB transaction fails
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('login')->with(
            'success',
            'Registrasi berhasil! Akun Anda sedang menunggu verifikasi oleh Superadmin.'
        );
    }

    /**
     * Handle logout.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Redirect user to their role-specific dashboard.
     */
    private function redirectByRole(string $role): RedirectResponse
    {
        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'mentor' => redirect()->route('mentor.dashboard'),
            'mahasiswa' => redirect()->route('mahasiswa.dashboard'),
            default => redirect()->route('login'),
        };
    }
}
