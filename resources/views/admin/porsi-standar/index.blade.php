@extends('layouts.app')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-sm">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 shadow-sm">
            <p class="font-bold">Porsi standar belum dapat disimpan:</p>
            <ul class="mt-1 list-disc space-y-1 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <header class="rounded-3xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-green-950 p-5 text-white shadow-lg">
        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-300">Pengaturan pemberian pakan</p>
        <h1 class="mt-1 text-xl font-extrabold tracking-tight">Porsi Standar Satwa</h1>
        <p class="mt-1 text-xs leading-5 text-emerald-100/80">Atur jumlah pakan per kg berat per ekor untuk setiap satwa dan sesi. Rekomendasi dikalikan berat saat ini dan jumlah ekor.</p>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form action="{{ route('admin.porsi-standar.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Perbandingan periode</p>
                <h2 class="mt-1 text-sm font-bold text-slate-900">Rencana vs realisasi · {{ $filterBulanLabel }}</h2>
            </div>
            <div class="flex items-end gap-2">
                <div>
                    <label for="standard-month" class="mb-1 block text-[10px] font-semibold text-slate-600">Bulan</label>
                    <input id="standard-month" type="month" name="filter_bulan" value="{{ $filterBulan }}" required class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
                </div>
                <button type="submit" class="min-h-11 rounded-xl bg-emerald-800 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-900">Tampilkan</button>
            </div>
        </form>
    </section>

    <section aria-labelledby="portion-setup-heading" class="space-y-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Konfigurasi per satwa</p>
            <h2 id="portion-setup-heading" class="mt-1 text-base font-bold text-slate-900">Porsi Pagi &amp; Sore</h2>
        </div>
        @forelse($satwaList as $satwa)
            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-slate-900">{{ $satwa->nama_satwa }}</h3>
                        <p class="mt-0.5 text-[10px] text-slate-500">{{ $satwa->kategori }} · {{ $satwa->jumlah_ekor }} ekor · {{ $satwa->berat_kg ? \App\Models\Pakan::formatQuantityForUnit($satwa->berat_kg, 'kg').' per ekor' : 'berat belum dicatat' }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[9px] font-bold {{ $satwa->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                        {{ $satwa->is_active ? 'Aktif' : 'Tidak aktif' }}
                    </span>
                </div>
                @if($pakans->isNotEmpty())
                    <form action="{{ route('admin.porsi-standar.update', $satwa) }}" method="POST" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        @foreach($pakans as $pakan)
                            @php
                                $porsiPagi = $satwa->porsiStandar->first(fn ($porsi) => (int) $porsi->pakan_id === $pakan->id && $porsi->sesi === \App\Models\JadwalPakan::SESSION_PAGI);
                                $porsiSore = $satwa->porsiStandar->first(fn ($porsi) => (int) $porsi->pakan_id === $pakan->id && $porsi->sesi === \App\Models\JadwalPakan::SESSION_SORE);
                            @endphp
                            <fieldset class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <legend class="px-1 text-xs font-bold text-slate-800">{{ $pakan->nama_pakan }} <span class="font-medium text-slate-500">({{ $pakan->satuan }})</span></legend>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="portion-{{ $satwa->id }}-{{ $pakan->id }}-pagi" class="mb-1 block text-[10px] font-semibold text-slate-600">Pagi · per kg / ekor</label>
                                        <input id="portion-{{ $satwa->id }}-{{ $pakan->id }}-pagi" type="number" name="porsi[{{ $pakan->id }}][Pagi]" min="0.01" step="0.01" value="{{ $porsiPagi?->jumlah }}" placeholder="Belum diatur" class="min-h-11 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs tabular-nums text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">
                                    </div>
                                    <div>
                                        <label for="portion-{{ $satwa->id }}-{{ $pakan->id }}-sore" class="mb-1 block text-[10px] font-semibold text-slate-600">Sore · per kg / ekor</label>
                                        <input id="portion-{{ $satwa->id }}-{{ $pakan->id }}-sore" type="number" name="porsi[{{ $pakan->id }}][Sore]" min="0.01" step="0.01" value="{{ $porsiSore?->jumlah }}" placeholder="Belum diatur" class="min-h-11 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs tabular-nums text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">
                                    </div>
                                </div>
                            </fieldset>
                        @endforeach
                        <p class="text-[10px] leading-4 text-slate-500">Nilai adalah porsi per kg berat setiap ekor dan sesi. Kosongkan untuk menghapus aturan.</p>
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-emerald-800 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-900">Simpan porsi {{ $satwa->nama_satwa }}</button>
                    </form>
                @else
                    <p class="rounded-xl border border-dashed border-slate-300 px-3 py-4 text-center text-xs text-slate-500">Tambahkan jenis pakan sebelum mengatur porsi standar.</p>
                @endif
            </article>
        @empty
            <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-xs text-slate-500">Belum ada data satwa.</p>
        @endforelse
    </section>

    <section aria-labelledby="portion-comparison-heading" class="space-y-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Pemakaian pakan</p>
            <h2 id="portion-comparison-heading" class="mt-1 text-base font-bold text-slate-900">Rencana &amp; realisasi · {{ $filterBulanLabel }}</h2>
            <p class="mt-1 text-[10px] leading-4 text-slate-500">Rencana periode = porsi per kg × berat per ekor × jumlah ekor × jadwal sesi.</p>
        </div>
        @forelse($porsiStandar as $porsi)
            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-xs font-bold text-slate-900">{{ $porsi->satwa?->nama_satwa ?? 'Satwa dihapus' }} · {{ $porsi->pakan?->nama_pakan ?? 'Pakan dihapus' }}</h3>
                        <p class="mt-1 text-[10px] font-semibold text-emerald-800">{{ $porsi->sesi }} · {{ \App\Models\Pakan::formatQuantityForUnit($porsi->jumlah, $porsi->pakan?->satuan ?? '') }} per kg / ekor</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-slate-100 px-2 py-1 text-[9px] font-bold text-slate-700">{{ $porsi->jumlah_jadwal_periode }} jadwal</span>
                </div>
                <dl class="mt-3 grid grid-cols-2 gap-2">
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 px-3 py-2">
                        <dt class="text-[9px] font-semibold uppercase tracking-wide text-emerald-800">Rencana porsi</dt>
                        <dd class="mt-1 text-xs font-black tabular-nums text-emerald-950">
                            @if($porsi->rencana_periode !== null)
                                {{ \App\Models\Pakan::formatQuantityForUnit($porsi->rencana_periode, $porsi->pakan?->satuan ?? '') }}
                            @else
                                Berat satwa belum dicatat
                            @endif
                        </dd>
                    </div>
                    <div class="rounded-xl border border-amber-100 bg-amber-50/70 px-3 py-2">
                        <dt class="text-[9px] font-semibold uppercase tracking-wide text-amber-800">Realisasi pemakaian</dt>
                        <dd class="mt-1 text-xs font-black tabular-nums text-amber-950">{{ \App\Models\Pakan::formatQuantityForUnit($porsi->realisasi_periode, $porsi->pakan?->satuan ?? '') }}</dd>
                    </div>
                </dl>
            </article>
        @empty
            <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-5 text-center text-xs text-slate-500">Belum ada porsi standar yang diatur.</p>
        @endforelse
    </section>
</div>
@endsection
