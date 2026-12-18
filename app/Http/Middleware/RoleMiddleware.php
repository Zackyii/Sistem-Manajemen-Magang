<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        if (! $request->user()->isActive()) {
            $status = $request->user()->status;
            auth()->logout();
            $request->session()->invalidate();

            $message = match ($status) {
                'inactive' => 'Sesi berakhir: akun Anda telah dinonaktifkan.',
                'pending' => 'Akun Anda sedang menunggu verifikasi oleh Superadmin.',
                default => 'Akun Anda belum aktif atau telah ditolak. Hubungi admin.',
            };

            return redirect()->route('login')->withErrors([
                'username' => $message,
            ]);
        }

        if (! in_array($request->user()->role, $roles, true)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk halaman ini.');
        }

        return $next($request);
    }
}
