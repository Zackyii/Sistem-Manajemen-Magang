@extends('layouts.mentor')

@section('page-title', 'Permintaan Penambahan Kuota')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900 dark:text-white font-heading">Kuota &amp; Permintaan Penambahan</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pantau kapasitas bidang Anda dan ajukan penambahan kuota ke Superadmin apabila diperlukan</p>
    </div>

    @if (! $bidang)
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-300">
            Anda belum ditempatkan di bidang manapun sehingga tidak dapat mengajukan penambahan kuota.
        </div>
    @else
        <!-- Quota Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card title="Kuota Bidang Saat Ini" :value="$bidang->kuota" trend="{{ $bidang->nama_bidang }}" />
            <x-stat-card title="Mahasiswa Aktif Terisi" :value="$bidang->terisi" trend="Status disetujui & akun aktif" />
            <x-stat-card title="Sisa Kuota Tersedia" :value="$bidang->sisa_kuota" trend="Kapasitas tersisa" />
        </div>

        <!-- Request Form -->
        <div class="rounded-3xl bg-white dark:bg-slate-800 p-6 shadow-sm border border-slate-200/80 dark:border-slate-700">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white font-heading mb-4">Ajukan Penambahan Kuota</h2>
            <form action="{{ route('mentor.kuota-requests.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="requested_addition" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Jumlah Tambahan <span class="text-rose-500">*</span></label>
                        <input type="number" id="requested_addition" name="requested_addition" min="1" max="50" required value="{{ old('requested_addition', 2) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="reason" class="block font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Alasan Pengajuan <span class="text-rose-500">*</span></label>
                        <input type="text" id="reason" name="reason" required value="{{ old('reason') }}" placeholder="Contoh: Kebutuhan tambahan mahasiswa untuk proyek integrasi data..." class="w-full rounded-xl border border-slate-300 dark:border-slate-600 px-3.5 py-2.5 text-xs focus:border-blue-600 focus:outline-none bg-white dark:bg-slate-900 dark:text-slate-200">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-600/20 transition-all">
                        Kirim Permintaan ke Superadmin
                    </button>
                </div>
            </form>
        </div>

        <!-- History Table -->
        <div class="rounded-3xl bg-white dark:bg-slate-800 p-6 shadow-sm border border-slate-200/80 dark:border-slate-700 space-y-4">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white font-heading">Riwayat Permintaan Bidang {{ $bidang->nama_bidang }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/50 text-slate-600 dark:text-slate-400 font-semibold uppercase tracking-wider">
                            <th class="p-3">Tanggal</th>
                            <th class="p-3">Pengaju</th>
                            <th class="p-3">Diminta</th>
                            <th class="p-3">Disetujui</th>
                            <th class="p-3">Alasan &amp; Catatan</th>
                            <th class="p-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse ($requests as $req)
                            <tr>
                                <td class="p-3 text-slate-600 dark:text-slate-400 whitespace-nowrap">{{ $req->created_at->translatedFormat('d M Y H:i') }}</td>
                                <td class="p-3 font-medium text-slate-800 dark:text-slate-200">{{ $req->mentor->nama ?? '-' }}</td>
                                <td class="p-3 font-bold text-blue-600 dark:text-blue-400">+{{ $req->requested_addition }}</td>
                                <td class="p-3 font-bold text-emerald-600 dark:text-emerald-400">{{ $req->approved_addition ? '+'.$req->approved_addition : '-' }}</td>
                                <td class="p-3">
                                    <p class="text-slate-700 dark:text-slate-300">{{ $req->reason }}</p>
                                    @if ($req->decision_note)
                                        <p class="text-[11px] text-slate-400 mt-0.5">Catatan Admin: {{ $req->decision_note }}</p>
                                    @endif
                                </td>
                                <td class="p-3 text-center">
                                    @if ($req->status === 'pending')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">Pending</span>
                                    @elseif ($req->status === 'approved')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">Ditolak</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6 text-center text-slate-400">Belum ada permintaan penambahan kuota untuk bidang Anda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

