@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <section class="flex flex-col gap-4 rounded-2xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 p-5 text-white shadow-md sm:p-6">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-300">Audit operasional</p>
            <h1 class="mt-1 text-xl font-extrabold tracking-tight">Log aktivitas sistem</h1>
            <p class="mt-2 text-xs leading-5 text-emerald-100/75">Riwayat laporan pakan yang telah diselesaikan petugas lapangan.</p>
        </div>
        <span class="w-fit rounded-xl border border-white/15 bg-white/10 px-3 py-2 text-xs font-semibold tabular-nums text-emerald-50">{{ $riwayat->count() }} laporan</span>
    </section>

    <div class="grid gap-4">
        @forelse($riwayat as $item)
            <article class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-emerald-100 hover:shadow-md sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Pemberian pakan</p>
                        <h2 class="mt-1 break-words text-sm font-bold text-slate-900">{{ $item->satwa?->nama_satwa ?? 'Satwa dihapus' }}</h2>
                        @if($item->satwa?->asal_usul_satwa)
                            <p class="mt-1 text-[10px] leading-4 text-slate-500">Asal-usul: {{ $item->satwa->asal_usul_satwa }}</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-600">Petugas: <span class="font-semibold text-slate-800">{{ $item->petugas ?: $item->user?->name ?? '-' }}</span></p>
                        <p class="mt-1 text-[10px] font-medium tabular-nums text-slate-500">Dilaporkan {{ $item->reported_at_wita?->format('d M Y, H:i') ?? $item->updated_at?->format('d M Y, H:i') ?? '-' }} WITA</p>
                    </div>
                    <x-status-badge status="Selesai" />
                </div>

                <div class="grid gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pakan digunakan</p>
                        @if($item->pakan_id && $item->jumlah_pakan !== null)
                            <p class="mt-1 text-xs font-semibold tabular-nums text-slate-800">{{ $item->pakan?->nama_pakan ?? 'Pakan dihapus' }} · {{ \App\Models\Pakan::formatQuantityForUnit($item->jumlah_pakan, $item->pakan?->satuan ?? '') }}</p>
                        @else
                            <p class="mt-1 text-xs text-slate-600">Tidak dicatat.</p>
                        @endif
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Catatan observasi</p>
                        <p class="mt-1 whitespace-pre-line text-xs leading-5 text-slate-700">{{ $item->catatan_petugas ?: 'Tidak ada catatan.' }}</p>
                    </div>
                </div>
                @if($item->berat_satwa_kg !== null)
                    <p class="text-xs text-slate-600">
                        Berat saat laporan: {{ \App\Models\Pakan::formatQuantityForUnit($item->berat_satwa_kg, 'kg') }} per ekor
                        @if($item->porsi_rekomendasi !== null && $item->pakan)
                            · porsi rekomendasi {{ \App\Models\Pakan::formatQuantityForUnit($item->porsi_rekomendasi, $item->pakan->satuan) }}
                        @endif
                    </p>
                @endif
                <x-feeding-report-photos :photos="$item->foto_laporan" :animal-name="$item->satwa?->nama_satwa ?? 'Satwa'" />
                <x-feeding-report-document :path="$item->bukti_dokumen" />
            </article>
        @empty
            <div class="rounded-2xl border border-slate-200/80 bg-white px-6 py-14 text-center shadow-sm">
                <span class="text-3xl" aria-hidden="true">🕒</span>
                <p class="mt-3 text-sm font-semibold text-slate-700">Belum ada riwayat laporan</p>
                <p class="mt-1 text-xs text-slate-500">Laporan yang sudah selesai akan tercatat di sini.</p>
            </div>
        @endforelse
    </div>
</div>

<x-report-photo-lightbox />
@endsection
