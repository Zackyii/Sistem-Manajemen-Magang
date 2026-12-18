@extends('layouts.mentor')

@section('page-title', 'Persetujuan Check-Out Terlambat')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-white font-heading">Persetujuan Check-Out Terlambat</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Kelola dan verifikasi pengajuan check-out di atas pukul 17.00 WIB untuk peserta magang bidang Anda</p>
        </div>
        <a href="{{ route('mentor.presensi.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all">
            &larr; Kembali ke Pemantauan
        </a>
    </div>

    {{-- Sub Navigation Tabs --}}
    <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-700 pb-3">
        <a href="{{ route('mentor.presensi.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-all">
            Pemantauan Presensi
        </a>
        <a href="{{ route('mentor.presensi.persetujuan') }}"
           class="px-4 py-2 rounded-xl text-xs font-bold bg-blue-600 text-white shadow-sm flex items-center gap-2 transition-all">
            <span>Persetujuan Check-Out</span>
            @if($pendingCheckoutCount > 0)
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-400 text-slate-900">
                    {{ $pendingCheckoutCount }}
                </span>
            @endif
        </a>
    </div>

    {{-- Main List --}}
    <div class="rounded-2xl bg-white dark:bg-slate-800 shadow-sm border border-slate-200/80 dark:border-slate-700 overflow-hidden">
        @if ($pendingCheckouts->isEmpty())
            <div class="p-12 text-center space-y-3">
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mx-auto">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Semua Pengajuan Selesai</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto">
                    Saat ini tidak ada pengajuan check-out terlambat yang menunggu persetujuan dari mahasiswa bidang Anda.
                </p>
            </div>
        @else
            <div class="divide-y divide-slate-100 dark:divide-slate-700">
                @foreach ($pendingCheckouts as $item)
                    <div class="p-5 sm:p-6 space-y-4 hover:bg-slate-50/50 dark:hover:bg-slate-900/20 transition-colors">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                        {{ $item->mahasiswa->nama ?? 'Mahasiswa' }}
                                    </h3>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300">
                                        Menunggu Persetujuan
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ $item->mahasiswa->asal_universitas ?? '-' }} • NIM: {{ $item->mahasiswa->nim ?? '-' }}
                                </p>
                            </div>

                            <div class="text-left sm:text-right text-xs text-slate-600 dark:text-slate-300 space-y-0.5 shrink-0">
                                <p class="font-bold text-slate-800 dark:text-slate-200">
                                    {{ \Carbon\Carbon::parse($item->tanggal)->translatedFormat('l, d F Y') }}
                                </p>
                                <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                    Masuk: {{ $item->waktu_masuk ? \Carbon\Carbon::parse($item->waktu_masuk)->format('H:i') : '-' }} WIB •
                                    Pengajuan Keluar: <strong class="text-rose-600 dark:text-rose-400">{{ $item->waktu_keluar ? \Carbon\Carbon::parse($item->waktu_keluar)->format('H:i:s') : '-' }} WIB</strong>
                                </p>
                            </div>
                        </div>

                        {{-- Reason and Photo Box --}}
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-slate-50 dark:bg-slate-900/50 rounded-xl p-4 border border-slate-200/70 dark:border-slate-700">
                            {{-- Reason --}}
                            <div class="md:col-span-2 space-y-1.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Alasan Keterlambatan Check-out:
                                </p>
                                <blockquote class="text-xs text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 p-3 rounded-lg border border-slate-200/80 dark:border-slate-700 italic">
                                    &ldquo;{{ $item->alasan_checkout_terlambat ?: 'Tidak ada keterangan alasan.' }}&rdquo;
                                </blockquote>
                                @if($item->nama_lokasi_checkout)
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1 mt-1">
                                        <span>📍 Lokasi:</span>
                                        <span class="truncate">{{ $item->nama_lokasi_checkout }}</span>
                                    </p>
                                @endif
                            </div>

                            {{-- Photo Thumbnail --}}
                            <div class="space-y-1.5 flex flex-col items-start md:items-end">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Foto Selfie Kamera:
                                </p>
                                @if ($item->foto_checkout)
                                    <a href="{{ route('files.presensi', [$item, 'checkout']) }}" target="_blank"
                                       class="relative block group overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700 w-32 h-24 bg-slate-900">
                                        <img src="{{ route('files.presensi', [$item, 'checkout']) }}" alt="Selfie Check-out"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-[10px] text-white font-bold">
                                            Perbesar ↗
                                        </div>
                                    </a>
                                @else
                                    <div class="w-32 h-24 rounded-xl border border-dashed border-slate-300 dark:border-slate-600 flex items-center justify-center text-slate-400 text-xs">
                                        Tanpa Foto
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Action Controls --}}
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-2">
                            {{-- Button Open Reject Modal --}}
                            <button type="button" onclick="openRejectModal({{ $item->id }}, '{{ addslashes($item->mahasiswa->nama ?? 'Mahasiswa') }}')"
                                    class="px-4 py-2.5 rounded-xl text-xs font-bold text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-900/30 hover:bg-rose-100 dark:hover:bg-rose-900/50 border border-rose-200 dark:border-rose-800 transition-all flex items-center justify-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                Tolak Pengajuan
                            </button>

                            {{-- Form Approve Directly or with optional note --}}
                            <form action="{{ route('mentor.presensi.setujui', $item) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Apakah Anda yakin ingin menyetujui pengajuan check-out terlambat ini?');">
                                @csrf
                                <button type="submit"
                                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition-all flex items-center justify-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Setujui Check-Out
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($pendingCheckouts->hasPages())
                <div class="p-4 border-t border-slate-100 dark:border-slate-700">
                    {{ $pendingCheckouts->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

{{-- Reject Modal (Penolakan Final) --}}
<div id="reject-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 text-rose-600 dark:text-rose-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                Tolak Pengajuan Check-Out Terlambat
            </h3>
            <button type="button" onclick="closeRejectModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg">&times;</button>
        </div>

        <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800 text-xs text-rose-800 dark:text-rose-300">
            <p class="font-bold">Perhatian: Keputusan ini bersifat FINAL.</p>
            <p class="mt-0.5 text-[11px]">
                Mahasiswa tidak diperbolehkan mengajukan ulang pada tanggal presensi yang sama. Catatan alasan penolakan wajib diisi secara jelas.
            </p>
        </div>

        <form id="form-reject-checkout" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                    Alasan Penolakan <span class="text-rose-500">*</span>
                </label>
                <textarea name="catatan_mentor_checkout" id="catatan_mentor_checkout" rows="3" required minlength="3" maxlength="500"
                          placeholder="Tuliskan alasan penolakan pengajuan check-out ini..."
                          class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 py-2 text-slate-800 dark:text-slate-200 focus:border-rose-500 focus:outline-none resize-none"></textarea>
                <p class="text-[11px] text-slate-400 mt-1">Catatan ini akan ditampilkan pada portal mahasiswa terkait.</p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeRejectModal()"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-md shadow-rose-600/20">
                    Tolak Pengajuan (Final)
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function openRejectModal(id, nama) {
    const modal = document.getElementById('reject-modal');
    const form = document.getElementById('form-reject-checkout');
    form.action = `/mentor/presensi/${id}/tolak`;
    document.getElementById('catatan_mentor_checkout').value = '';
    modal.classList.remove('hidden');
}

function closeRejectModal() {
    const modal = document.getElementById('reject-modal');
    modal.classList.add('hidden');
}
</script>
@endpush
@endsection

