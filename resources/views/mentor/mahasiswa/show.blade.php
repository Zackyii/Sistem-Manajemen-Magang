@extends('layouts.mentor')

@section('page-title', 'Detail Mahasiswa: ' . $mahasiswa->nama)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('mentor.mahasiswa.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            Kembali ke Daftar Mahasiswa
        </a>
        <x-badge :status="$mahasiswa->status_verifikasi" class="text-xs px-3 py-1" />
    </div>

    <div class="rounded-3xl bg-white dark:bg-slate-800 p-6 sm:p-8 shadow-sm border border-slate-200/80 dark:border-slate-700 space-y-6">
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
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-700 border border-slate-100 dark:border-slate-600 space-y-1">
                <span class="font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block text-[10px]">Bidang &amp; Mentor Personal</span>
                <span class="font-bold text-slate-900 dark:text-white text-sm block">{{ $mahasiswa->bidang->nama_bidang ?? 'Belum ditetapkan' }}</span>
                <span class="text-slate-600 dark:text-slate-300 text-[11px] block">Mentor Personal: <strong>{{ $mahasiswa->mentor->nama ?? 'Belum ditetapkan' }}</strong></span>
                <span class="text-slate-500 dark:text-slate-400 text-[11px] block">No. HP: {{ $mahasiswa->no_telepon ?? '-' }}</span>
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
                <span class="text-slate-500 dark:text-slate-400 text-[11px]">
                    Sumber: {{ $mahasiswa->addedBy ? $mahasiswa->addedBy->username : 'Registrasi Mandiri' }}
                </span>
            </div>
        </div>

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
    </div>
</div>
@endsection

