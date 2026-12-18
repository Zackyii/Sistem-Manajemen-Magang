@extends('layouts.admin')

@section('page-title', 'Detail Mahasiswa: ' . $mahasiswa->nama)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.mahasiswa.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            Kembali ke Daftar Mahasiswa
        </a>
        <div class="flex items-center gap-2">
            <x-badge :status="$mahasiswa->status_verifikasi" class="text-xs px-3 py-1" />
            @if ($mahasiswa->user?->isInactive())
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-200 text-slate-800 dark:bg-slate-700 dark:text-slate-200">Akun Nonaktif</span>
            @elseif ($mahasiswa->user?->isActive())
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Akun Aktif</span>
            @endif
        </div>
    </div>

    <!-- Main Dossier Card -->
    <div class="rounded-3xl bg-white dark:bg-slate-800 p-6 sm:p-8 shadow-sm border border-slate-200/80 dark:border-slate-700 space-y-6">
        <!-- Header Info -->
        <div class="flex items-start justify-between pb-6 border-b border-slate-100 dark:border-slate-700">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-blue-50 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 flex items-center justify-center font-extrabold text-2xl border border-blue-100 dark:border-blue-800">
                    {{ substr($mahasiswa->nama, 0, 2) }}
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-white font-heading">{{ $mahasiswa->nama }}</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $mahasiswa->program_studi }} &bull; {{ $mahasiswa->asal_universitas }}</p>
                    <p class="text-[11px] font-mono text-blue-600 dark:text-blue-400 mt-1">
                        Username: {{ $mahasiswa->user->username ?? '-' }} | Email: {{ $mahasiswa->user->email ?? '-' }} | NIM: {{ $mahasiswa->nim ?? '-' }}
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Sumber Pendaftaran:
                        @if ($mahasiswa->addedBy)
                            <span class="font-semibold text-slate-700 dark:text-slate-300">Ditambahkan oleh {{ $mahasiswa->addedBy->username }} ({{ ucfirst($mahasiswa->addedBy->role) }})</span>
                        @else
                            <span class="font-semibold text-slate-700 dark:text-slate-300">Registrasi Mandiri</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <!-- Detail Data Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-700 border border-slate-100 dark:border-slate-600 space-y-1">
                <span class="font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block text-[10px]">Bidang &amp; Mentor Personal</span>
                <span class="font-bold text-slate-900 dark:text-white text-sm block">{{ $mahasiswa->bidang->nama_bidang ?? 'Belum ditetapkan' }}</span>
                <span class="text-slate-600 dark:text-slate-300 text-[11px] block">Mentor Personal: <strong>{{ $mahasiswa->mentor->nama ?? 'Belum ditetapkan' }}</strong></span>
                <span class="text-slate-500 dark:text-slate-400 text-[11px]">Sisa Kuota Bidang: {{ $mahasiswa->bidang?->sisa_kuota ?? '-' }}</span>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-700 border border-slate-100 dark:border-slate-600 space-y-1">
                <span class="font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block text-[10px]">Durasi Waktu Magang</span>
                <span class="font-bold text-slate-900 dark:text-white text-sm block">
                    @if ($mahasiswa->tanggal_mulai && $mahasiswa->tanggal_selesai)
                        {{ $mahasiswa->tanggal_mulai->translatedFormat('d M Y') }} s.d. {{ $mahasiswa->tanggal_selesai->translatedFormat('d M Y') }}
                    @else
                        Belum ditentukan
                    @endif
                </span>
                <span class="text-slate-500 dark:text-slate-400 text-[11px]">No. HP: {{ $mahasiswa->no_telepon ?? '-' }}</span>
            </div>
        </div>

        <!-- Surat Balasan Kominfo -->
        <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200/80 dark:border-slate-600 flex items-center justify-between gap-4 text-xs">
            <div>
                <span class="font-bold text-slate-400 dark:text-slate-400 uppercase tracking-wider block text-[10px]">Dokumen Administrasi</span>
                <span class="font-bold text-slate-900 dark:text-white text-sm block mt-0.5">Surat Balasan Persetujuan Magang Kominfo</span>
            </div>
            @if ($mahasiswa->dokumen_pendaftaran)
                <a href="{{ route('files.pendaftaran', $mahasiswa) }}" target="_blank" class="px-4 py-2 rounded-xl font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition-colors whitespace-nowrap">
                    Lihat Dokumen
                </a>
            @else
                <span class="text-slate-400 italic">Tidak ada dokumen</span>
            @endif
        </div>

        @if ($mahasiswa->catatan_verifikasi)
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 text-xs text-rose-900 dark:text-rose-300 space-y-1">
                <span class="font-bold block">Catatan Verifikasi / Alasan Penolakan:</span>
                <p>{{ $mahasiswa->catatan_verifikasi }}</p>
            </div>
        @endif

        @if ($mahasiswa->user?->isInactive())
            <div class="p-4 rounded-2xl bg-slate-100 dark:bg-slate-900/60 border border-slate-300 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300 space-y-1">
                <span class="font-bold block">Informasi Penonaktifan ({{ ucfirst($mahasiswa->deactivation_type ?? 'manual') }}):</span>
                <p>Alasan: {{ $mahasiswa->deactivation_reason ?? '-' }}</p>
                <p class="text-[11px] text-slate-500">Waktu: {{ $mahasiswa->deactivated_at?->translatedFormat('d M Y H:i') ?? '-' }} &bull; Oleh: {{ $mahasiswa->deactivatedBy?->username ?? 'Sistem Otomatis' }}</p>
            </div>
        @endif

        @if ($mahasiswa->status_verifikasi === 'pending')
            <!-- Action Box: Approve / Reject -->
            <div class="pt-6 border-t border-slate-100 dark:border-slate-700 grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Approval Form -->
                <div class="p-5 rounded-2xl bg-blue-50/50 dark:bg-blue-950/30 border border-blue-100 dark:border-blue-900 space-y-3">
                    <h3 class="font-bold text-xs text-blue-900 dark:text-blue-300 uppercase tracking-wider">Setujui Akun Mahasiswa</h3>
                    <form action="{{ route('admin.mahasiswa.approve', $mahasiswa) }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label for="approve_bidang_id" class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Bidang Penempatan (Opsional):</label>
                            <select id="approve_bidang_id" name="bidang_id" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs focus:border-blue-600 focus:outline-none bg-white dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Belum ditetapkan (menyusul)</option>
                                @foreach ($bidangs as $bidang)
                                    <option value="{{ $bidang->id }}" {{ $mahasiswa->bidang_id == $bidang->id ? 'selected' : '' }}>
                                        {{ $bidang->nama_bidang }} (Sisa: {{ $bidang->sisa_kuota }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="approve_mentor_id" class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Mentor Personal (Opsional):</label>
                            <select id="approve_mentor_id" name="mentor_id" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs focus:border-blue-600 focus:outline-none bg-white dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Belum ditetapkan</option>
                                @foreach ($mentors as $mt)
                                    <option value="{{ $mt->id }}">{{ $mt->nama }} ({{ $mt->bidang->nama_bidang ?? 'Tanpa Bidang' }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $mahasiswa->tanggal_mulai?->toDateString()) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $mahasiswa->tanggal_selesai?->toDateString()) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition-all flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            Setujui &amp; Aktifkan Akun
                        </button>
                    </form>
                </div>

                <!-- Rejection Form -->
                <div class="p-5 rounded-2xl bg-rose-50/50 dark:bg-rose-950/30 border border-rose-100 dark:border-rose-900 space-y-3">
                    <h3 class="font-bold text-xs text-rose-900 dark:text-rose-300 uppercase tracking-wider">Tolak Pendaftaran Mahasiswa</h3>
                    <form action="{{ route('admin.mahasiswa.reject', $mahasiswa) }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label for="catatan_verifikasi" class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Alasan Penolakan:</label>
                            <textarea id="catatan_verifikasi" name="catatan_verifikasi" rows="2" required placeholder="Contoh: Surat persetujuan Kominfo tidak valid atau data tidak sesuai..." class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs focus:border-rose-600 focus:outline-none bg-white dark:bg-slate-900 dark:text-slate-200 dark:placeholder-slate-500"></textarea>
                        </div>
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-md shadow-rose-600/20 transition-all flex items-center justify-center gap-2" onclick="return confirm('Apakah Anda yakin ingin menolak mahasiswa ini?')">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            Tolak Pendaftaran
                        </button>
                    </form>
                </div>
            </div>
        @elseif ($mahasiswa->status_verifikasi === 'disetujui')
            <!-- Placement & Lifecycle Controls -->
            <div class="pt-6 border-t border-slate-100 dark:border-slate-700 grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Placement Form -->
                <div class="p-5 rounded-2xl bg-blue-50/50 dark:bg-blue-950/30 border border-blue-100 dark:border-blue-900 space-y-3">
                    <h3 class="font-bold text-xs text-blue-900 dark:text-blue-300 uppercase tracking-wider">Penempatan Bidang, Mentor &amp; Periode</h3>
                    <form action="{{ route('admin.mahasiswa.placement', $mahasiswa) }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Bidang Penempatan:</label>
                            <select name="bidang_id" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Belum ditetapkan</option>
                                @foreach ($bidangs as $bidang)
                                    <option value="{{ $bidang->id }}" {{ old('bidang_id', $mahasiswa->bidang_id) == $bidang->id ? 'selected' : '' }}>
                                        {{ $bidang->nama_bidang }} (Sisa: {{ $bidang->sisa_kuota }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Mentor Personal (satu bidang):</label>
                            <select name="mentor_id" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Belum ditetapkan</option>
                                @foreach ($mentors as $mt)
                                    <option value="{{ $mt->id }}" {{ old('mentor_id', $mahasiswa->mentor_id) == $mt->id ? 'selected' : '' }}>
                                        {{ $mt->nama }} ({{ $mt->bidang->nama_bidang ?? 'Tanpa Bidang' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $mahasiswa->tanggal_mulai?->toDateString()) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $mahasiswa->tanggal_selesai?->toDateString()) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition-all">
                            Simpan Penempatan &amp; Periode
                        </button>
                    </form>
                </div>

                <!-- Deactivate / Reactivate Form -->
                @if ($mahasiswa->user?->isActive())
                    <div class="p-5 rounded-2xl bg-rose-50/50 dark:bg-rose-950/30 border border-rose-100 dark:border-rose-900 space-y-3">
                        <h3 class="font-bold text-xs text-rose-900 dark:text-rose-300 uppercase tracking-wider">Nonaktifkan Akun Mahasiswa</h3>
                        <p class="text-[11px] text-slate-600 dark:text-slate-400">Menonaktifkan akun akan mencabut seluruh sesi login tanpa menghapus riwayat presensi atau logbook.</p>
                        <form action="{{ route('admin.mahasiswa.deactivate', $mahasiswa) }}" method="POST" class="space-y-3 text-xs">
                            @csrf
                            <div>
                                <label for="deactivation_reason" class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Alasan Penonaktifan <span class="text-rose-500">*</span></label>
                                <textarea id="deactivation_reason" name="deactivation_reason" rows="3" required placeholder="Contoh: Masa magang selesai lebih awal / mengundurkan diri..." class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200"></textarea>
                            </div>
                            <button type="submit" onclick="return confirm('Nonaktifkan akun mahasiswa ini dan cabut sesi loginnya?')" class="w-full py-2.5 px-4 rounded-xl font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-sm transition-all">
                                Nonaktifkan Akun
                            </button>
                        </form>
                    </div>
                @elseif ($mahasiswa->user?->isInactive())
                    <div class="p-5 rounded-2xl bg-emerald-50/50 dark:bg-emerald-950/30 border border-emerald-100 dark:border-emerald-900 space-y-3">
                        <h3 class="font-bold text-xs text-emerald-900 dark:text-emerald-300 uppercase tracking-wider">Aktifkan Kembali Akun</h3>
                        <form action="{{ route('admin.mahasiswa.reactivate', $mahasiswa) }}" method="POST" class="space-y-3 text-xs">
                            @csrf
                            <div>
                                <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Selesai Baru (wajib jika masa magang sudah lewat)</label>
                                <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $mahasiswa->tanggal_selesai?->toDateString()) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Reaktivasi (Opsional)</label>
                                <input type="text" name="reason" placeholder="Contoh: Perpanjangan masa magang disetujui" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                            </div>
                            <button type="submit" class="w-full py-2.5 px-4 rounded-xl font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition-all">
                                Aktifkan Kembali Akun
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @endif

        <!-- Status & Placement History -->
        @if ($mahasiswa->statusHistories->isNotEmpty())
            <div class="pt-6 border-t border-slate-100 dark:border-slate-700 space-y-3">
                <h3 class="font-bold text-xs text-slate-900 dark:text-white uppercase tracking-wider">Riwayat Perubahan Status &amp; Penempatan</h3>
                <div class="space-y-2 text-xs">
                    @foreach ($mahasiswa->statusHistories as $hist)
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/70 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span class="font-bold text-slate-800 dark:text-slate-200">{{ strtoupper(str_replace('_', ' ', $hist->action)) }}</span>
                                @if ($hist->old_status !== $hist->new_status)
                                    <span class="text-slate-500"> ({{ $hist->old_status ?? '-' }} &rarr; {{ $hist->new_status ?? '-' }})</span>
                                @endif
                                @if ($hist->old_bidang_id !== $hist->new_bidang_id)
                                    <span class="block text-[11px] text-slate-500">Bidang: {{ $hist->oldBidang?->nama_bidang ?? '-' }} &rarr; {{ $hist->newBidang?->nama_bidang ?? '-' }}</span>
                                @endif
                                @if ($hist->old_mentor_id !== $hist->new_mentor_id)
                                    <span class="block text-[11px] text-slate-500">Mentor: {{ $hist->oldMentor?->nama ?? '-' }} &rarr; {{ $hist->newMentor?->nama ?? '-' }}</span>
                                @endif
                                @if ($hist->reason)
                                    <span class="block text-[11px] text-slate-600 dark:text-slate-400">Alasan: {{ $hist->reason }}</span>
                                @endif
                            </div>
                            <span class="text-[11px] text-slate-400 whitespace-nowrap">
                                {{ $hist->created_at->translatedFormat('d M Y H:i') }} &bull; {{ $hist->changedBy?->username ?? 'Sistem' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
