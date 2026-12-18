@extends('layouts.admin')

@section('page-title', 'Tambah Mahasiswa Magang')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-white font-heading">Tambah Mahasiswa Baru</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Daftarkan akun peserta magang secara langsung oleh Superadmin (langsung aktif)</p>
        </div>
        <a href="{{ route('admin.mahasiswa.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
            &larr; Kembali
        </a>
    </div>

    <div class="rounded-3xl bg-white dark:bg-slate-800 p-6 sm:p-8 shadow-sm border border-slate-200/80 dark:border-slate-700">
        <form action="{{ route('admin.mahasiswa.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6 text-xs">
            @csrf

            <!-- Section 1: Akun Pengguna -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white pb-2 border-b border-slate-100 dark:border-slate-700 flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 flex items-center justify-center font-bold">1</span>
                    Informasi Akun SIMANG
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                    <div>
                        <label for="username" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Username Login <span class="text-rose-500">*</span></label>
                        <input type="text" id="username" name="username" required value="{{ old('username') }}" placeholder="Contoh: mhs_zacky" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                    <div>
                        <label for="email" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Email Aktif <span class="text-rose-500">*</span></label>
                        <input type="email" id="email" name="email" required value="{{ old('email') }}" placeholder="nama@kampus.ac.id" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="password" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Password <span class="text-rose-500">*</span></label>
                        <input type="password" id="password" name="password" required placeholder="Minimal 8 karakter" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                </div>
            </div>

            <!-- Section 2: Data Pribadi Mahasiswa -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white pb-2 border-b border-slate-100 dark:border-slate-700 flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 flex items-center justify-center font-bold">2</span>
                    Biodata &amp; Asal Kampus
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                    <div>
                        <label for="nama" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap Mahasiswa <span class="text-rose-500">*</span></label>
                        <input type="text" id="nama" name="nama" required value="{{ old('nama') }}" placeholder="Nama lengkap sesuai KTM" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                    <div>
                        <label for="nim" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">NIM / Nomor Mahasiswa</label>
                        <input type="text" id="nim" name="nim" value="{{ old('nim') }}" placeholder="Opsional (unik jika diisi)" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                    <div>
                        <label for="asal_universitas" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Perguruan Tinggi / Universitas <span class="text-rose-500">*</span></label>
                        <input type="text" id="asal_universitas" name="asal_universitas" required value="{{ old('asal_universitas') }}" placeholder="Contoh: Universitas Airlangga" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                    <div>
                        <label for="program_studi" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Program Studi / Jurusan <span class="text-rose-500">*</span></label>
                        <input type="text" id="program_studi" name="program_studi" required value="{{ old('program_studi') }}" placeholder="Contoh: Sistem Informasi" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="no_telepon" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">No. WhatsApp / Telepon</label>
                        <input type="text" id="no_telepon" name="no_telepon" value="{{ old('no_telepon') }}" placeholder="Contoh: 08123456789" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                </div>
            </div>

            <!-- Section 3: Dokumen Persetujuan Kominfo -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white pb-2 border-b border-slate-100 dark:border-slate-700 flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 flex items-center justify-center font-bold">3</span>
                    Dokumen Persetujuan Magang Kominfo
                </h3>
                <div class="mt-3">
                    <label for="dokumen_pendaftaran" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Surat Balasan Persetujuan Kominfo <span class="text-rose-500">*</span></label>
                    <input type="file" id="dokumen_pendaftaran" name="dokumen_pendaftaran" accept=".pdf,.jpg,.jpeg,.png" required class="w-full rounded-xl border border-slate-300 dark:border-slate-600 p-1.5 text-xs text-slate-600 dark:text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 dark:file:bg-blue-900/40 dark:file:text-blue-300 bg-white dark:bg-slate-900">
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Format: PDF, JPG, JPEG, atau PNG (maksimal 5 MB).</p>
                </div>
            </div>

            <!-- Section 4: Penempatan Bidang & Durasi (Opsional) -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white pb-2 border-b border-slate-100 dark:border-slate-700 flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center font-bold">4</span>
                    Penempatan Bidang &amp; Durasi Magang (Opsional)
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-3">
                    <div class="sm:col-span-3">
                        <label for="bidang_id" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Bidang Penempatan</label>
                        <select id="bidang_id" name="bidang_id" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                            <option value="">Belum ditetapkan (menyusul)</option>
                            @foreach ($bidangs as $b)
                                <option value="{{ $b->id }}" {{ old('bidang_id') == $b->id ? 'selected' : '' }}>
                                    {{ $b->nama_bidang }} (Tersedia: {{ $b->sisa_kuota }} Kuota)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="mentor_id" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Mentor Personal (Opsional — harus satu bidang)</label>
                        <select id="mentor_id" name="mentor_id" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                            <option value="">Belum ditetapkan</option>
                            @foreach ($mentors as $mt)
                                <option value="{{ $mt->id }}" {{ old('mentor_id') == $mt->id ? 'selected' : '' }}>
                                    {{ $mt->nama }} ({{ $mt->bidang->nama_bidang ?? 'Tanpa Bidang' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-1">
                        <label for="tanggal_mulai" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Tanggal Mulai</label>
                        <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="tanggal_selesai" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Tanggal Selesai</label>
                        <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-3">
                <a href="{{ route('admin.mahasiswa.index') }}" class="px-5 py-2.5 rounded-xl font-bold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-600/20 transition-all">
                    Simpan Mahasiswa
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
