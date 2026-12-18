@extends('layouts.admin')

@section('page-title', 'Permintaan Penambahan Kuota')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-white font-heading">Permintaan Penambahan Kuota Bidang</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Tinjau, setujui, atau tolak pengajuan penambahan kuota dari pembimbing bidang</p>
        </div>
        <a href="{{ route('admin.bidang.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
            &larr; Kelola Bidang &amp; Kuota
        </a>
    </div>

    <!-- Filter -->
    <div class="rounded-2xl bg-white dark:bg-slate-800 p-4 shadow-sm border border-slate-200/80 dark:border-slate-700">
        <form method="GET" action="{{ route('admin.kuota-requests.index') }}" class="flex flex-wrap items-center gap-3">
            <select name="status" class="rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2 text-xs focus:border-blue-600 focus:outline-none bg-white dark:bg-slate-900 dark:text-slate-200">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-slate-800 dark:bg-slate-600 hover:bg-slate-900 transition-colors">
                Filter
            </button>
            @if (request()->filled('status'))
                <a href="{{ route('admin.kuota-requests.index') }}" class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-700">Reset</a>
            @endif
        </form>
    </div>

    <!-- List -->
    <div class="space-y-4">
        @forelse ($requests as $req)
            <div class="rounded-3xl bg-white dark:bg-slate-800 p-6 shadow-sm border border-slate-200/80 dark:border-slate-700 space-y-4 text-xs">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-700">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm text-slate-900 dark:text-white">{{ $req->bidang->nama_bidang }}</span>
                            @if ($req->status === 'pending')
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Pending</span>
                            @elseif ($req->status === 'approved')
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Disetujui (+{{ $req->approved_addition }})</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">Ditolak</span>
                            @endif
                        </div>
                        <p class="text-slate-500 dark:text-slate-400 mt-1">
                            Diajukan oleh <strong class="text-slate-700 dark:text-slate-200">{{ $req->mentor->nama ?? '-' }}</strong>
                            &bull; {{ $req->created_at->translatedFormat('d M Y H:i') }}
                        </p>
                    </div>
                    <div class="text-left sm:text-right">
                        <span class="block text-[11px] text-slate-400 uppercase font-bold">Tambahan Diminta</span>
                        <span class="text-base font-extrabold text-blue-600 dark:text-blue-400">+{{ $req->requested_addition }} Kuota</span>
                        <span class="block text-[11px] text-slate-500">Kuota saat ini: {{ $req->bidang->kuota }}</span>
                    </div>
                </div>

                <div>
                    <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px] block mb-1">Alasan Pengajuan:</span>
                    <p class="text-slate-700 dark:text-slate-300 leading-relaxed">{{ $req->reason }}</p>
                </div>

                @if ($req->isPending())
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-100 dark:border-slate-700">
                        <form action="{{ route('admin.kuota-requests.approve', $req) }}" method="POST" class="p-4 rounded-2xl bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200/70 dark:border-emerald-900 space-y-2.5">
                            @csrf
                            <p class="font-bold text-emerald-900 dark:text-emerald-300 uppercase tracking-wider text-[11px]">Setujui Penambahan</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-400 mb-1">Tambahan Disetujui</label>
                                    <input type="number" name="approved_addition" min="1" max="100" required value="{{ $req->requested_addition }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-400 mb-1">Catatan (Opsional)</label>
                                    <input type="text" name="decision_note" placeholder="Catatan persetujuan..." class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                                </div>
                            </div>
                            <button type="submit" class="w-full py-2 px-4 rounded-xl font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors">
                                Setujui &amp; Tambah Kuota
                            </button>
                        </form>

                        <form action="{{ route('admin.kuota-requests.reject', $req) }}" method="POST" class="p-4 rounded-2xl bg-rose-50/60 dark:bg-rose-950/20 border border-rose-200/70 dark:border-rose-900 space-y-2.5">
                            @csrf
                            <p class="font-bold text-rose-900 dark:text-rose-300 uppercase tracking-wider text-[11px]">Tolak Pengajuan</p>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-400 mb-1">Alasan Penolakan <span class="text-rose-500">*</span></label>
                                <input type="text" name="decision_note" required placeholder="Jelaskan alasan penolakan..." class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3 py-2 text-xs bg-white dark:bg-slate-900 dark:text-slate-200">
                            </div>
                            <button type="submit" class="w-full py-2 px-4 rounded-xl font-bold text-white bg-rose-600 hover:bg-rose-700 transition-colors">
                                Tolak Permintaan
                            </button>
                        </form>
                    </div>
                @else
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/70 dark:border-slate-700 text-[11px] text-slate-600 dark:text-slate-400 flex flex-wrap justify-between gap-2">
                        <span>Diputuskan oleh: <strong class="text-slate-800 dark:text-slate-200">{{ $req->decidedBy->username ?? '-' }}</strong> ({{ $req->decided_at?->translatedFormat('d M Y H:i') }})</span>
                        @if ($req->decision_note)
                            <span>Catatan: <em>{{ $req->decision_note }}</em></span>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-3xl bg-white dark:bg-slate-800 p-8 text-center text-xs text-slate-400 border border-slate-200/80 dark:border-slate-700">
                Belum ada permintaan penambahan kuota.
            </div>
        @endforelse
    </div>

    @if ($requests->hasPages())
        <div>{{ $requests->links() }}</div>
    @endif
</div>
@endsection

