@extends('layouts.app')

@section('content')
<div class="space-y-5">
    <section class="rounded-2xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 p-5 text-white shadow-md sm:p-6">
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Aktivitas lapangan</p>
        <h1 class="mt-1 text-xl font-extrabold tracking-tight">Riwayat Laporan</h1>
        <p class="mt-1 text-xs leading-5 text-emerald-100/75">Catatan dan bukti dari tugas pakan yang telah diselesaikan.</p>
    </section>

    @if($filterError)
        <div role="alert" class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium leading-5 text-amber-900">
            {{ $filterError }}
        </div>
    @endif

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <form action="{{ route('petugas.riwayat') }}" method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto] lg:items-end">
            <div class="min-w-0">
                <label for="filter-bulan" class="mb-1.5 block text-xs font-semibold text-slate-700">Bulan</label>
                <input
                    id="filter-bulan"
                    name="filter_bulan"
                    type="month"
                    value="{{ $filterBulan }}"
                    required
                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                >
            </div>
            <div class="min-w-0">
                <label for="filter-tanggal" class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal / hari <span class="font-medium text-slate-400">(opsional)</span></label>
                <input
                    id="filter-tanggal"
                    name="filter_tanggal"
                    type="date"
                    value="{{ $filterTanggal }}"
                    min="{{ $awalBulan->toDateString() }}"
                    max="{{ $akhirBulan->toDateString() }}"
                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                >
                <p class="mt-1 text-[10px] leading-4 text-slate-500">Kosongkan tanggal untuk melihat semua laporan {{ $filterBulanLabel }}.</p>
            </div>
            <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-1">
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">
                    Tampilkan
                </button>
                <a href="{{ route('petugas.riwayat') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                    Reset filter
                </a>
            </div>
        </form>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-2 px-1">
        <h2 class="text-base font-bold text-slate-900">
            @if($filterTanggal)
                Laporan {{ \Illuminate\Support\Carbon::parse($filterTanggal)->locale('id')->translatedFormat('l, d F Y') }}
            @else
                Laporan {{ $filterBulanLabel }}
            @endif
        </h2>
        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold tabular-nums text-emerald-800">
            {{ $riwayatTugas->total() }} laporan
        </span>
    </div>

    <div class="space-y-3">
        @forelse($riwayatTugas as $laporan)
            <article class="space-y-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="break-words text-sm font-black text-slate-800">🐾 {{ $laporan->satwa?->nama_satwa ?? 'Satwa' }}</h3>
                        @if($laporan->satwa?->asal_usul_satwa)
                            <p class="mt-1 text-[10px] leading-4 text-slate-500">Asal-usul: {{ $laporan->satwa->asal_usul_satwa }}</p>
                        @endif
                    </div>
                    <x-status-badge status="Selesai" />
                </div>

                <div class="grid min-w-0 gap-2 sm:grid-cols-2">
                    <div class="min-w-0 rounded-xl bg-slate-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Tanggal tugas</p>
                        <p class="mt-1 break-words text-xs font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($laporan->tanggal_tugas)->locale('id')->translatedFormat('l, d F Y') }}</p>
                    </div>
                    <div class="min-w-0 rounded-xl bg-slate-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Petugas</p>
                        <p class="mt-1 break-words text-xs font-semibold text-slate-800">{{ $laporan->petugas ?: '-' }}</p>
                    </div>
                    <div class="min-w-0 rounded-xl bg-slate-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Dilaporkan</p>
                        <time datetime="{{ ($laporan->reported_at_wita ?? $laporan->updated_at)?->toIso8601String() }}" class="mt-1 block text-xs font-semibold tabular-nums text-slate-800">
                            {{ $laporan->reported_at_wita?->format('d M Y, H:i') ?? $laporan->updated_at?->format('d M Y, H:i') ?? '-' }} WITA
                        </time>
                    </div>
                    @if($laporan->pakan || $laporan->jumlah_pakan !== null)
                        <div class="min-w-0 rounded-xl bg-slate-50 p-3">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Pakan / porsi</p>
                            <p class="mt-1 break-words text-xs font-semibold tabular-nums text-slate-800">
                                {{ $laporan->pakan?->nama_pakan ?? 'Pakan' }}
                                @if($laporan->jumlah_pakan !== null)
                                    · {{ \App\Models\Pakan::formatQuantityForUnit($laporan->jumlah_pakan, $laporan->pakan?->satuan ?? '') }}
                                @endif
                                @if($laporan->berat_satwa_kg !== null)
                                    <div class="min-w-0 rounded-xl bg-slate-50 p-3">
                                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Berat saat perhitungan</p>
                                        <p class="mt-1 text-xs font-semibold tabular-nums text-slate-800">{{ \App\Models\Pakan::formatQuantityForUnit($laporan->berat_satwa_kg, 'kg') }} per ekor</p>
                                        @if($laporan->porsi_rekomendasi !== null && $laporan->pakan)
                                            <p class="mt-1 text-[10px] text-slate-600">Porsi rekomendasi: {{ \App\Models\Pakan::formatQuantityForUnit($laporan->porsi_rekomendasi, $laporan->pakan->satuan) }}</p>
                                        @endif
                                    </div>
                                @endif
                            </p>
                        </div>
                    @endif
                </div>

                <div class="space-y-3 border-t border-slate-100 pt-3">
                    <section class="min-w-0 rounded-xl bg-slate-50 p-3">
                        <h3 class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Catatan Petugas</h3>
                        <p class="mt-1 whitespace-pre-line break-words text-xs leading-5 text-slate-700">{{ $laporan->catatan_petugas ?: 'Tidak ada catatan.' }}</p>
                    </section>
                    <x-feeding-report-photos :photos="$laporan->foto_laporan" :animal-name="$laporan->satwa?->nama_satwa ?? 'Satwa'" />
                    <x-feeding-report-document :path="$laporan->bukti_dokumen" />
                </div>
            </article>
        @empty
            <div class="bg-white p-8 rounded-2xl text-center text-slate-400 text-xs font-medium border border-slate-100 shadow-sm">
                @if($filterTanggal)
                    Belum ada laporan pakan yang selesai pada tanggal {{ \Illuminate\Support\Carbon::parse($filterTanggal)->locale('id')->translatedFormat('d F Y') }}.
                @else
                    Belum ada laporan pakan yang selesai untuk {{ $filterBulanLabel }}.
                @endif
            </div>
        @endforelse
    </div>

    @if($riwayatTugas->hasPages())
        <div class="px-1">
            {{ $riwayatTugas->links() }}
        </div>
    @endif
</div>
<x-report-photo-lightbox />
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const monthInput = document.getElementById('filter-bulan');
        const dateInput = document.getElementById('filter-tanggal');

        if (!monthInput || !dateInput) return;

        monthInput.addEventListener('change', () => {
            const [year, month] = monthInput.value.split('-').map(Number);
            if (!year || !month) return;

            const firstDay = `${monthInput.value}-01`;
            const lastDay = new Date(year, month, 0).getDate();
            const lastDate = `${monthInput.value}-${String(lastDay).padStart(2, '0')}`;

            dateInput.min = firstDay;
            dateInput.max = lastDate;
            if (dateInput.value && (dateInput.value < firstDay || dateInput.value > lastDate)) {
                dateInput.value = '';
            }
        });
    });
</script>
@endsection
