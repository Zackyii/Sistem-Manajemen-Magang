@extends('layouts.app')

@section('title', 'Login - SIMANG')

@section('body')
<div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8 bg-gradient-to-br from-slate-900 via-blue-950 to-slate-900 text-slate-100 relative overflow-hidden">
    <!-- Subtle Background Glows -->
    <div class="absolute top-0 left-1/4 w-96 h-96 bg-blue-600/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-0 right-1/4 w-96 h-96 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="sm:mx-auto sm:w-full sm:max-w-md relative z-10 px-4">
        <!-- Logo Brand -->
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-tr from-blue-700 to-sky-500 shadow-xl shadow-blue-500/30 text-white font-extrabold text-3xl border border-white/20 mb-4">
                S
            </div>
            <h2 class="text-2xl font-extrabold tracking-tight text-white font-heading">SIMANG</h2>
            <p class="text-xs font-semibold uppercase tracking-widest text-amber-400 mt-1">Dinas Komunikasi dan Informatika Provinsi Jawa Timur</p>
            <p class="mt-2 text-sm text-slate-300">Sistem Informasi Manajemen Magang & Praktik Kerja</p>
        </div>

        <!-- Card Container -->
        <div class="mt-8 bg-white/95 dark:bg-slate-800/95 backdrop-blur-md py-8 px-6 shadow-2xl rounded-3xl sm:px-10 border border-white/20 dark:border-slate-700/50 text-slate-800 dark:text-slate-200">
            <x-alert />

            <form class="space-y-5" action="{{ route('login.post') }}" method="POST">
                @csrf

                <div>
                    <label for="username" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Username</label>
                    <div class="mt-1.5 relative">
                        <input id="username" name="username" type="text" autocomplete="username" required value="{{ old('username') }}" placeholder="Masukkan username Anda" class="block w-full rounded-xl border border-slate-300 dark:border-slate-600 px-4 py-3 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 transition-all bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Password</label>
                    <div class="mt-1.5 relative">
                        <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="••••••••" class="block w-full rounded-xl border border-slate-300 dark:border-slate-600 pl-4 pr-11 py-3 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 transition-all bg-white dark:bg-slate-900 dark:text-slate-200">
                        <button type="button" id="toggle-password" onclick="togglePasswordVisibility()" aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600/40 rounded-r-xl transition-colors">
                            <svg id="icon-eye" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg id="icon-eye-off" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                                <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                                <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                                <path d="m2 2 20 20"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input id="remember" name="remember" type="checkbox" class="h-4 w-4 rounded border-slate-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500">
                        <label for="remember" class="ml-2 block text-xs text-slate-600 dark:text-slate-400">Ingat saya</label>
                    </div>
                    <span class="text-xs text-slate-400">Hubungi admin jika lupa password</span>
                </div>

                <div>
                    <button type="submit" class="w-full flex justify-center py-3.5 px-4 border border-transparent rounded-xl shadow-lg shadow-blue-700/30 text-sm font-bold text-white bg-gradient-to-r from-blue-700 to-blue-800 hover:from-blue-800 hover:to-blue-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-600 transition-all active:scale-[0.99]">
                        Masuk ke SIMANG
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-200/80 dark:border-slate-700 text-center">
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="font-bold text-blue-600 dark:text-blue-400 hover:underline">Daftar di sini</a>
                </p>
            </div>
        </div>

        <p class="mt-8 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} Dinas Komunikasi dan Informatika Provinsi Jawa Timur.
        </p>
    </div>
</div>

<script>
    function togglePasswordVisibility() {
        const input = document.getElementById('password');
        const btn = document.getElementById('toggle-password');
        const iconEye = document.getElementById('icon-eye');
        const iconEyeOff = document.getElementById('icon-eye-off');
        const isHidden = input.type === 'password';

        input.type = isHidden ? 'text' : 'password';
        iconEye.classList.toggle('hidden', isHidden);
        iconEyeOff.classList.toggle('hidden', !isHidden);

        const label = isHidden ? 'Sembunyikan password' : 'Tampilkan password';
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
        btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
    }
</script>
@endsection
