@extends('layouts.app')

@section('content')
<div class="space-y-7">
    <section class="relative isolate overflow-hidden rounded-3xl border border-emerald-800/50 bg-gradient-to-br from-emerald-950 via-emerald-900 to-green-950 p-6 text-white shadow-xl shadow-emerald-950/10">
        <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full border border-white/10"></div>
        <div class="pointer-events-none absolute -bottom-24 right-24 h-52 w-52 rounded-full bg-emerald-300/10 blur-3xl"></div>
        <div class="relative flex flex-col gap-4">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/bksda-sulteng-logo.jpg') }}" alt="Logo BKSDA Sulawesi Tengah" class="h-14 w-14 rounded-2xl bg-white object-contain p-1 shadow-xl">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-300">Panel Administrasi</p>
                    <h1 class="mt-1 text-xl font-black tracking-tight">Ringkasan Operasional</h1>
                    <p class="mt-1 text-xs text-emerald-100/75">Pantau satwa, penugasan, dan laporan lapangan.</p>
                </div>
            </div>
            <div class="inline-flex w-fit items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3 py-2 text-xs font-medium text-emerald-50 backdrop-blur">
                <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
                Tanggal <span class="tabular-nums">{{ now()->format('d/m/Y') }}</span>
            </div>
        </div>
    </section>

    <section aria-labelledby="operational-summary">
        <div class="mb-4 flex flex-col gap-2.5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 id="operational-summary" class="text-base font-bold text-slate-900">Ikhtisar Bulan Ini</h2>
                <p class="mt-1 text-xs text-slate-500">Ringkasan populasi, penugasan, laporan, dan kebutuhan pakan.</p>
            </div>
            <span class="w-fit shrink-0 whitespace-nowrap rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-[10px] font-bold text-emerald-900 shadow-sm">{{ $bulanIniLabel }}</span>
        </div>

        <div class="space-y-3">
            <article class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-white to-emerald-50/40 p-4 shadow-md shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-slate-600">Total Satwa</p>
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl border border-emerald-100 bg-emerald-50 text-lg shadow-sm" aria-hidden="true">🐾</span>
                </div>
                <p class="mt-4 text-3xl font-black tracking-tight tabular-nums text-emerald-950">{{ $totalSatwa ?? 0 }}</p>
                <p class="mt-1 text-[11px] text-slate-500">Terdaftar di sistem</p>
            </article>
            <article class="rounded-2xl border border-amber-100 bg-gradient-to-br from-white to-amber-50/40 p-4 shadow-md shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:border-amber-200 hover:shadow-lg">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-slate-600">Jadwal Bulan Ini</p>
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl border border-amber-100 bg-amber-50 text-lg shadow-sm" aria-hidden="true">📅</span>
                </div>
                <p class="mt-4 text-3xl font-black tracking-tight tabular-nums text-amber-950">{{ $totalJadwalBulanIni }}</p>
                <p class="mt-1 text-[11px] text-slate-600">Tugas terjadwal dalam periode</p>
            </article>
            <article class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-white to-emerald-50/40 p-4 shadow-md shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-slate-600">Laporan Selesai</p>
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl border border-emerald-100 bg-emerald-50 text-lg shadow-sm" aria-hidden="true">✅</span>
                </div>
                <p class="mt-4 text-3xl font-black tracking-tight tabular-nums text-emerald-950">
                    {{ $totalLaporanSelesaiBulanIni }}<span class="ml-1 text-base font-semibold text-slate-400">/ {{ $totalJadwalBulanIni }}</span>
                </p>
                <p class="mt-1 text-[11px] text-slate-500">{{ $persentaseSelesaiBulanIni }}% dari jadwal bulanan</p>
            </article>
            <article class="rounded-2xl border border-amber-100 bg-gradient-to-br from-white to-amber-50/30 p-4 shadow-md shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:border-amber-200 hover:shadow-lg">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-slate-600">Perlu Tindak Lanjut</p>
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl border border-amber-100 bg-amber-50 text-lg shadow-sm" aria-hidden="true">⚠️</span>
                </div>
                <div class="mt-4 space-y-2.5">
                    <div class="flex min-w-0 items-center justify-between gap-3 rounded-xl border border-amber-200/80 bg-white/70 px-3 py-2.5">
                        <p class="min-w-0 text-xs font-semibold text-amber-800">Belum Diberi Makan</p>
                        <p class="shrink-0 text-2xl font-black leading-none tabular-nums text-amber-950">{{ $totalBelumDiberiMakanBulanIni }}</p>
                    </div>
                    <div class="flex min-w-0 items-center justify-between gap-3 rounded-xl border border-rose-200/80 bg-white/70 px-3 py-2.5">
                        <p class="min-w-0 text-xs font-semibold text-rose-800">Tidak Selesai</p>
                        <p class="shrink-0 text-2xl font-black leading-none tabular-nums text-rose-950">{{ $totalTidakSelesaiBulanIni }}</p>
                    </div>
                </div>
            </article>
            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-md shadow-slate-950/5">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-900">Persediaan Pakan</p>
                        <p class="mt-1 text-[11px] text-slate-500">Stok tersedia dan batas minimum tiap jenis pakan.</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $totalPakanKritis > 0 ? 'bg-rose-100 text-rose-900' : ($totalPakanMenipis > 0 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800') }}">
                        @if($totalPakanKritis > 0)
                            {{ $totalPakanKritis }} kritis · {{ max($totalPakanMenipis - $totalPakanKritis, 0) }} menipis
                        @else
                            {{ $totalPakanMenipis > 0 ? $totalPakanMenipis.' menipis' : 'Stok aman' }}
                        @endif
                    </span>
                </div>
                <div class="space-y-2">
                    @forelse($pakans as $pakan)
                        @php($stokMenipis = $pakan->isLowStock())
                        <div class="flex items-center justify-between gap-3 rounded-xl border px-3 py-2.5 {{ $pakan->stockStatus() === 'kritis' ? 'border-rose-200 bg-rose-50/80' : ($stokMenipis ? 'border-amber-200 bg-amber-50/80' : 'border-slate-200 bg-slate-50/70') }}">
                            <div class="min-w-0">
                                <p class="break-words text-xs font-bold text-slate-900">{{ \Illuminate\Support\Str::ucfirst($pakan->nama_pakan) }}</p>
                                <p class="mt-1 text-[10px] text-slate-500">Batas minimum: {{ $pakan->formatQuantity($pakan->batas_minimum) }}</p>
                                <p class="mt-1 text-[10px] font-semibold {{ $pakan->stockStatus() === 'kritis' ? 'text-rose-800' : ($stokMenipis || ($pakan->rata_rata > 0 && $pakan->stok_sisa_hari <= 3) ? 'text-amber-800' : 'text-slate-600') }}">
                                    @if($pakan->stockStatus() === 'kritis')
                                        Stok kritis · restock segera
                                    @elseif($stokMenipis || ($pakan->rata_rata > 0 && $pakan->stok_sisa_hari <= 3))
                                        Segera Restock
                                    @elseif($pakan->rata_rata > 0)
                                        Stok cukup ±{{ number_format($pakan->stok_sisa_hari, 1, ',', '.') }} hari lagi
                                    @else
                                        Belum ada konsumsi
                                    @endif
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-sm font-black tracking-tight tabular-nums text-slate-900">{{ $pakan->formatQuantity($pakan->jumlah_stok) }}</p>
                                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[9px] font-bold {{ $pakan->stockStatus() === 'kritis' ? 'bg-rose-100 text-rose-900' : ($stokMenipis ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ $pakan->stockStatus() === 'kritis' ? 'Stok kritis' : ($stokMenipis ? 'Stok menipis' : 'Stok aman') }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 px-3 py-4 text-center text-xs text-slate-500">Belum ada data pakan.</p>
                    @endforelse
                </div>
            </article>
        </div>
    </section>

    <section aria-labelledby="quick-access">
        <div class="mb-4">
            <h2 id="quick-access" class="text-base font-bold text-slate-900">Akses cepat</h2>
            <p class="mt-1 text-xs text-slate-500">Kelola data dan tindak lanjuti aktivitas lapangan.</p>
        </div>
        <div class="space-y-3">
            <a href="{{ route('satwa.index') }}" class="group flex w-full min-w-0 items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg focus:outline-none focus:ring-4 focus:ring-emerald-600/15">
                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xl" aria-hidden="true">🐾</span>
                <span class="min-w-0 flex-1">
                    <span class="block break-words text-sm font-bold leading-snug text-slate-800 group-hover:text-emerald-900">Data Satwa</span>
                    <span class="mt-1 block break-words text-[11px] leading-snug text-slate-500">Kelola data dan jadwal satwa</span>
                </span>
            </a>
            <a href="{{ route('jadwal.index') }}" class="group flex w-full min-w-0 items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg focus:outline-none focus:ring-4 focus:ring-emerald-600/15">
                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xl" aria-hidden="true">📋</span>
                <span class="min-w-0 flex-1">
                    <span class="block break-words text-sm font-bold leading-snug text-slate-800 group-hover:text-emerald-900">Jadwal & Laporan</span>
                    <span class="mt-1 block break-words text-[11px] leading-snug text-slate-500">Acak tugas dan tinjau</span>
                </span>
            </a>
            <a href="{{ route('dwh.index') }}" class="group flex w-full min-w-0 items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg focus:outline-none focus:ring-4 focus:ring-emerald-600/15">
                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xl" aria-hidden="true">📊</span>
                <span class="min-w-0 flex-1">
                    <span class="block break-words text-sm font-bold leading-snug text-slate-800 group-hover:text-emerald-900">Analitik & DWH</span>
                    <span class="mt-1 block break-words text-[11px] leading-snug text-slate-500">Pantau capaian tugas</span>
                </span>
            </a>
            <a href="{{ route('admin.petugas.index') }}" class="group flex w-full min-w-0 items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg focus:outline-none focus:ring-4 focus:ring-emerald-600/15">
                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-xl" aria-hidden="true">👥</span>
                <span class="min-w-0 flex-1">
                    <span class="block break-words text-sm font-bold leading-snug text-slate-800 group-hover:text-emerald-900">Manajemen Petugas</span>
                    <span class="mt-1 block break-words text-[11px] leading-snug text-slate-500">Verifikasi akun lapangan</span>
                </span>
            </a>
            <a href="{{ route('admin.porsi-standar.index') }}" class="group flex w-full min-w-0 items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg focus:outline-none focus:ring-4 focus:ring-emerald-600/15">
                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xl" aria-hidden="true">🥬</span>
                <span class="min-w-0 flex-1">
                    <span class="block break-words text-sm font-bold leading-snug text-slate-800 group-hover:text-emerald-900">Porsi Standar</span>
                    <span class="mt-1 block break-words text-[11px] leading-snug text-slate-500">Atur porsi &amp; bandingkan realisasi</span>
                </span>
            </a>
            <a href="{{ route('admin.izin.index') }}" class="group flex w-full min-w-0 items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-amber-200 hover:shadow-lg focus:outline-none focus:ring-4 focus:ring-emerald-600/15">
                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-xl" aria-hidden="true">📝</span>
                <span class="min-w-0 flex-1">
                    <span class="block break-words text-sm font-bold leading-snug text-slate-800 group-hover:text-emerald-900">Perizinan Pegawai</span>
                    <span class="mt-1 block break-words text-[11px] leading-snug text-slate-500">Tinjau pegawai berhalangan</span>
                </span>
            </a>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Jadwal pakan hari ini</h2>
                <p class="mt-1 text-xs text-slate-500">Status penugasan dan presensi petugas lapangan.</p>
            </div>
            <a href="{{ route('jadwal.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-800 transition hover:text-emerald-950">Lihat seluruh jadwal <span aria-hidden="true">→</span></a>
        </div>

        @if(isset($jadwalHariIni) && $jadwalHariIni->count() > 0)
            <div class="divide-y divide-slate-100">
                @foreach($jadwalHariIni as $j)
                    <div class="flex items-center justify-between gap-4 px-5 py-4 transition hover:bg-slate-50/80">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-lg" aria-hidden="true">🐾</span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $j->satwa->nama_satwa ?? 'Satwa' }}</p>
                                <p class="mt-1 truncate text-xs text-slate-500">Petugas: {{ $j->user?->name ?? $j->petugas }}</p>
                                <x-session-badge :session="$j->sesi" class="mt-2">{{ $j->sesi }} · {{ $j->sesi_waktu }}</x-session-badge>
                            </div>
                        </div>
                        <x-status-badge :status="$j->display_status" />
                    </div>
                @endforeach
            </div>
        @else
            <div class="px-5 py-12 text-center">
                <span class="text-3xl" aria-hidden="true">📅</span>
                <p class="mt-3 text-sm font-semibold text-slate-700">Belum ada jadwal untuk hari ini</p>
                <p class="mt-1 text-xs text-slate-500">Buka Jadwal &amp; Laporan untuk mendistribusikan tugas aktif.</p>
                <a href="{{ route('jadwal.index') }}" class="mt-4 inline-flex rounded-xl bg-emerald-800 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-900">Buka jadwal</a>
            </div>
        @endif
    </section>
</div>
@endsection
