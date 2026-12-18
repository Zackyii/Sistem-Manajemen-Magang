@extends('layouts.app')

@section('title', 'Registrasi Akun - SIMANG')

@section('body')
<div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8 bg-gradient-to-br from-slate-900 via-blue-950 to-slate-900 text-slate-100 relative overflow-hidden">
    <!-- Subtle Background Glows -->
    <div class="absolute top-0 left-1/4 w-96 h-96 bg-blue-600/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-0 right-1/4 w-96 h-96 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="sm:mx-auto sm:w-full sm:max-w-2xl relative z-10 px-4">
        <!-- Logo Brand -->
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-700 to-sky-500 shadow-xl shadow-blue-500/30 text-white font-extrabold text-2xl border border-white/20 mb-3">
                S
            </div>
            <h2 class="text-2xl font-extrabold tracking-tight text-white font-heading">Registrasi Akun SIMANG</h2>
            <p class="text-xs font-semibold uppercase tracking-widest text-amber-400 mt-1">Dinas Komunikasi dan Informatika Provinsi Jawa Timur</p>
            <p class="mt-2 text-xs text-slate-300">Pembuatan akun khusus peserta magang yang telah memperoleh surat persetujuan dari Diskominfo Jatim.</p>
        </div>

        <!-- Card Container -->
        <div class="mt-7 bg-white/95 dark:bg-slate-800/95 backdrop-blur-md py-8 px-6 shadow-2xl rounded-3xl sm:px-10 border border-white/20 dark:border-slate-700/50 text-slate-800 dark:text-slate-200">
            <x-alert />

            <form class="space-y-5" action="{{ route('register.post') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- Akun Login -->
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white pb-2 border-b border-slate-200 dark:border-slate-700">
                        1. Informasi Akun
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                        <div>
                            <label for="username" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Username <span class="text-rose-500">*</span></label>
                            <input id="username" name="username" type="text" autocomplete="username" required value="{{ old('username') }}" placeholder="Contoh: mhs_budi" class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Email Aktif <span class="text-rose-500">*</span></label>
                            <input id="email" name="email" type="email" autocomplete="email" required value="{{ old('email') }}" placeholder="nama@kampus.ac.id" class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Password <span class="text-rose-500">*</span></label>
                            <input id="password" name="password" type="password" autocomplete="new-password" required placeholder="Minimal 8 karakter" class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Konfirmasi Password <span class="text-rose-500">*</span></label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required placeholder="Ulangi password" class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                        </div>
                    </div>
                </div>

                <!-- Identitas Mahasiswa -->
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white pb-2 border-b border-slate-200 dark:border-slate-700">
                        2. Identitas Mahasiswa
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                        <div>
                            <label for="nama" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input id="nama" name="nama" type="text" required value="{{ old('nama') }}" placeholder="Sesuai KTM" class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                        </div>

                        <div>
                            <label for="nim" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">NIM / NPM</label>
                            <input id="nim" name="nim" type="text" value="{{ old('nim') }}" placeholder="Opsional jika belum ada" class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                        </div>

                        <div>
                            <label for="asal_universitas" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Perguruan Tinggi / Sekolah <span class="text-rose-500">*</span></label>
                            <input id="asal_universitas" name="asal_universitas" type="text" required value="{{ old('asal_universitas') }}" placeholder="Contoh: Universitas Airlangga" class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                        </div>

                        <div>
                            <label for="program_studi" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Program Studi / Jurusan <span class="text-rose-500">*</span></label>
                            <input id="program_studi" name="program_studi" type="text" required value="{{ old('program_studi') }}" placeholder="Contoh: Teknik Informatika" class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="no_telepon" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">No. WhatsApp / Telepon</label>
                            <input id="no_telepon" name="no_telepon" type="text" value="{{ old('no_telepon') }}" placeholder="Contoh: 081234567890" class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                        </div>
                    </div>
                </div>

                <!-- Dokumen Persetujuan Kominfo -->
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white pb-2 border-b border-slate-200 dark:border-slate-700">
                        3. Dokumen Persyaratan Administrasi
                    </h3>
                    <div class="mt-3">
                        <label for="dokumen_pendaftaran" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            Surat Balasan Persetujuan Magang dari Kominfo <span class="text-rose-500">*</span>
                        </label>
                        <input id="dokumen_pendaftaran" name="dokumen_pendaftaran" type="file" accept=".pdf,.jpg,.jpeg,.png" required class="mt-1.5 block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 dark:file:bg-blue-900/40 dark:file:text-blue-300 border border-slate-300 dark:border-slate-600 rounded-xl p-1.5 bg-white dark:bg-slate-900">
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Format: PDF, JPG, JPEG, atau PNG (maksimal 5 MB).</p>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full flex justify-center py-3.5 px-4 border border-transparent rounded-xl shadow-lg shadow-blue-700/30 text-sm font-bold text-white bg-gradient-to-r from-blue-700 to-blue-800 hover:from-blue-800 hover:to-blue-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-600 transition-all active:scale-[0.99]">
                        Daftar Akun SIMANG
                    </button>
                </div>
            </form>

            <div class="mt-5 text-center border-t border-slate-200/80 dark:border-slate-700 pt-5">
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-bold text-blue-600 dark:text-blue-400 hover:underline">Masuk di sini</a>
                </p>
            </div>
        </div>

        <p class="mt-8 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} Dinas Komunikasi dan Informatika Provinsi Jawa Timur.
        </p>
    </div>
</div>
@endsection

