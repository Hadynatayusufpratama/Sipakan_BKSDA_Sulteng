@extends('layouts.app')

@section('content')
<div class="space-y-5">
    <section class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 p-5 text-white shadow-md sm:p-6">
        <div class="pointer-events-none absolute -right-10 -top-14 h-44 w-44 rounded-full border border-white/10"></div>
        <div class="relative flex items-center gap-3.5">
            <img src="{{ asset('images/bksda-sulteng-logo.jpg') }}" alt="Logo BKSDA Sulawesi Tengah" class="h-12 w-12 shrink-0 rounded-2xl bg-white object-contain p-1 shadow-lg">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-300">{{ $activeTab === 'home' ? 'Jadwal Petugas' : 'Pelaksanaan Lapangan' }}</p>
                <h1 class="mt-1 truncate text-lg font-extrabold tracking-tight">{{ auth()->user()->name }}</h1>
                <p class="mt-0.5 text-xs text-emerald-100/75">{{ $activeTab === 'home' ? 'Jadwal pemberian pakan Anda' : 'Tugas, laporan, dan referensi pakan' }}</p>
            </div>
        </div>
        <div class="relative mt-4 flex items-center justify-between gap-3 rounded-2xl border border-white/15 bg-white/10 px-3.5 py-3 backdrop-blur-sm">
            <span class="text-xs font-semibold text-emerald-100">Sesi WITA</span>
            <span class="text-right text-xs font-bold tabular-nums text-white" data-session-countdown aria-live="off">Memuat sesi...</span>
        </div>
    </section>

    @if($showDailyTaskNotice && $pendingTasksToday->isNotEmpty())
        <section aria-labelledby="daily-task-notice" class="space-y-3 rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-4 shadow-sm">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-800">Pengingat tugas hari ini</p>
                <h2 id="daily-task-notice" class="mt-1 text-sm font-bold text-slate-900">Halo {{ auth()->user()->name }}, Anda memiliki tugas memberi makan satwa hari ini.</h2>
                <p class="mt-1 text-xs leading-5 text-slate-600">Pindai QR Satwa pada tugas untuk membuka formulir laporan.</p>
            </div>
            <ul class="space-y-2">
                @foreach($pendingTasksToday as $pendingTask)
                    <li class="flex items-center justify-between gap-3 rounded-xl border border-amber-100 bg-white px-3 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-800">{{ $pendingTask->satwa?->nama_satwa ?? 'Satwa' }}</p>
                        </div>
                        <a href="#task-{{ $pendingTask->id }}" class="shrink-0 rounded-lg bg-amber-600 px-3 py-2 text-[10px] font-bold text-white transition hover:bg-amber-700">
                            Scan QR
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @elseif($showDailyTaskNotice && $allTasksCompletedToday)
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-sm">
            ✓ Semua tugas hari ini sudah selesai.
        </div>
    @elseif($showDailyTaskNotice && $totalTugas > 0)
        <div role="status" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800 shadow-sm">
            Deadline sesi untuk tugas yang belum dilaporkan telah lewat.
        </div>
    @elseif($showDailyTaskNotice)
        <div role="status" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs font-medium text-slate-600 shadow-sm">
            Belum ada penugasan hari ini.
        </div>
    @endif

    @if(session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-sm">
            ✨ {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 shadow-sm">
            <p class="font-bold">Laporan belum dapat dikirim:</p>
            <ul class="list-disc pl-4 mt-1 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($activeTab === 'tugas')
    <section aria-labelledby="feed-stock-heading" class="space-y-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Persediaan pakan</p>
            <h2 id="feed-stock-heading" class="mt-1 text-base font-bold text-slate-900">Stok tersedia</h2>
        </div>
        @forelse($pakans as $pakan)
            <div class="flex items-center justify-between gap-3 rounded-xl border {{ $pakan->stockStatus() === 'kritis' ? 'border-rose-200 bg-rose-50' : ($pakan->isLowStock() ? 'border-amber-200 bg-amber-50' : 'border-slate-100 bg-slate-50') }} px-3 py-2.5">
                <div class="min-w-0">
                    <p class="truncate text-xs font-bold text-slate-800">{{ $pakan->nama_pakan }}</p>
                    <p class="mt-0.5 text-[10px] text-slate-500">Batas minimum {{ $pakan->formatQuantity($pakan->batas_minimum) }}</p>
                </div>
                <div class="shrink-0 text-right">
                    <p class="text-sm font-black tabular-nums {{ $pakan->stockStatus() === 'kritis' ? 'text-rose-800' : ($pakan->isLowStock() ? 'text-amber-800' : 'text-emerald-800') }}">{{ $pakan->formatQuantity($pakan->jumlah_stok) }}</p>
          --          <span class="text-[9px] font-bold {{ $pakan->stockStatus() === 'kritis' ? 'text-rose-800' : ($pakan->isLowStock() ? 'text-amber-800' : 'text-emerald-800') }}">
                        {{ $pakan->stockStatus() === 'kritis' ? 'Stok kritis · restock segera' : ($pakan->isLowStock() ? 'Stok menipis · perlu pengadaan' : 'Stok aman') }}
                    </span>
                </div>
            </div>
        @empty
            <p class="rounded-xl bg-slate-50 px-3 py-2.5 text-xs text-slate-600">Belum ada data stok pakan. Hubungi Admin.</p>
        @endforelse
    </section>
    @endif

    @if($activeTab === 'home')
    <section aria-label="Ringkasan lapangan" class="grid grid-cols-1 gap-3.5 sm:gap-4">
        <article class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <p class="whitespace-nowrap text-[11px] font-bold uppercase tracking-wider text-slate-500 sm:text-xs">SATWA</p>
                    <p class="mt-2 text-2xl font-extrabold leading-none tabular-nums text-slate-900 sm:text-3xl">{{ $totalSatwa }}</p>
                    <p class="mt-2 text-xs leading-snug text-slate-500 sm:text-sm">{{ $totalEkor }} ekor terdata aktif</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-lg sm:h-10 sm:w-10" aria-hidden="true">🐾</span>
            </div>
        </article>

        <article class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <p class="whitespace-nowrap text-[11px] font-bold uppercase tracking-wider text-slate-500 sm:text-xs">Pakan tersedia</p>
                    <p class="mt-2 text-2xl font-extrabold leading-none text-slate-900 sm:text-3xl">{{ $pakans->count() }} <span class="text-sm font-bold sm:text-base">jenis</span></p>
                    <p class="mt-2 inline-flex w-fit max-w-full shrink-0 items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium {{ $pakanKritisCount > 0 ? 'bg-rose-50 text-rose-800' : ($pakanMenipisCount > 0 ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700') }}">
                        @if($pakanKritisCount > 0)
                            {{ $pakanKritisCount }} kritis · {{ max($pakanMenipisCount - $pakanKritisCount, 0) }} menipis
                        @elseif($pakanMenipisCount > 0)
                            {{ $pakanMenipisCount }} stok menipis
                        @else
                            Semua stok aman
                        @endif
                    </p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-lg sm:h-10 sm:w-10" aria-hidden="true">🌿</span>
            </div>
            @if($pakans->isNotEmpty())
                <ul class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                    @foreach($homePakans as $pakan)
                        <li class="flex min-w-0 items-center justify-between gap-2 text-xs sm:text-sm">
                            <span class="min-w-0 break-words font-medium text-slate-600">{{ $pakan->nama_pakan }}</span>
                            <span class="shrink-0 font-bold {{ $pakan->stockStatus() === 'kritis' ? 'text-rose-800' : ($pakan->isLowStock() ? 'text-amber-800' : 'text-slate-800') }}">{{ $pakan->formatQuantity($pakan->jumlah_stok) }}</span>
                        </li>
                    @endforeach
                    @if($pakans->count() > $homePakans->count())
                        <li>
                            <a href="{{ route('petugas.dashboard', ['tab' => 'tugas']) }}" class="text-xs font-bold text-emerald-800 hover:text-emerald-950">
                                Lihat semua stok di Tugas
                            </a>
                        </li>
                    @endif
                </ul>
            @else
                <p class="mt-3 border-t border-slate-100 pt-3 text-xs leading-snug text-slate-500">Belum ada data persediaan pakan.</p>
            @endif
        </article>

        <article class="min-w-0 rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <p class="whitespace-nowrap text-[11px] font-bold uppercase tracking-wider text-slate-500 sm:text-xs">PETUGAS</p>
                    <p class="mt-2 text-2xl font-extrabold leading-none tabular-nums text-slate-900 sm:text-3xl">{{ $totalPetugas }}</p>
                    <p class="mt-2 text-xs leading-snug text-slate-500 sm:text-sm">Petugas aktif dan disetujui</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-lg sm:h-10 sm:w-10" aria-hidden="true">👥</span>
            </div>
        </article>
    </section>

    <section aria-labelledby="today-schedule-heading" class="space-y-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">{{ $todayLabel }}</p>
                <h2 id="today-schedule-heading" class="mt-1 text-base font-bold text-slate-900">Jadwal Hari Ini</h2>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-[10px] font-semibold text-slate-700">{{ $jadwalHariIni->count() }} tugas</span>
        </div>
        @if($jadwalHariIni->isEmpty())
            <p class="rounded-xl bg-slate-50 px-3 py-4 text-center text-xs text-slate-600">Tidak ada jadwal pemberian pakan untuk hari ini.</p>
        @else
            <div class="space-y-4">
                @foreach([\App\Models\JadwalPakan::SESSION_PAGI, \App\Models\JadwalPakan::SESSION_SORE] as $sesi)
                    @php
                        $jadwalSesi = $sesi === \App\Models\JadwalPakan::SESSION_PAGI
                            ? $jadwalPagi
                            : $jadwalSore;
                        $detailSesi = \App\Models\JadwalPakan::SESSIONS[$sesi];
                        $sesiWaktu = $sesi.' · Mulai '.$detailSesi['start'].' – Deadline '.$detailSesi['deadline'].' WITA';
                    @endphp
                    <section aria-label="Jadwal {{ $sesi }}" class="min-w-0 space-y-2 rounded-xl border {{ $sesi === 'Pagi' ? 'border-emerald-200 bg-emerald-50/50' : 'border-amber-200 bg-amber-50/60' }} p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-xs font-black {{ $sesi === 'Pagi' ? 'text-emerald-900' : 'text-amber-950' }}">Jadwal {{ $sesi }}</h3>
                            <x-session-badge :session="$sesi">{{ $sesiWaktu }}</x-session-badge>
                        </div>
                        @forelse($jadwalSesi as $jadwalHariIniItem)
                                @php
                                    $todayStatus = $jadwalHariIniItem->display_status;
                                @endphp
                                <article class="min-w-0 rounded-xl border border-white bg-white p-3 shadow-sm">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h4 class="break-words text-xs font-bold text-slate-900">{{ $jadwalHariIniItem->satwa?->nama_satwa ?? 'Satwa tidak tersedia' }}</h4>
                                            <p class="mt-1 text-[10px] leading-4 text-slate-500">
                                                {{ $jadwalHariIniItem->satwa?->kategori ?? 'Satwa' }} · {{ $jadwalHariIniItem->satwa?->jumlah_ekor ?? '-' }} ekor
                                            </p>
                                        </div>
                                        <x-status-badge :status="$todayStatus" />
                                    </div>
                                    @if($jadwalHariIniItem->sesi === \App\Models\JadwalPakan::SESSION_SORE)
                                        @php
                                            $morningStatus = $morningStatusBySatwa[$jadwalHariIniItem->satwa_id] ?? null;
                                            $morningLabel = match ($morningStatus) {
                                                'Selesai' => 'Selesai',
                                                'Belum Diberi Makan' => 'Belum selesai',
                                                'Tidak Selesai' => 'Tidak Selesai',
                                                default => 'Belum ada jadwal',
                                            };
                                        @endphp
                                        <p class="mt-2 text-[10px] leading-4 {{ $morningStatus === 'Selesai' ? 'text-emerald-800' : 'text-amber-900' }}">
                                            Pagi · {{ $morningLabel }}
                                        </p>
                                    @endif
                                    <div class="mt-2 flex flex-wrap items-center justify-end gap-2">
                                        @if($jadwalHariIniItem->getAttribute('is_virtual_session'))
                                            <p class="w-full text-[10px] leading-4 text-slate-600">
                                                @if($todayStatus === 'Tidak Selesai')
                                                    Waktu pemberian pakan Sore (15:00–17:00 WITA) telah berakhir. Tidak ada laporan Sore yang tersimpan.
                                                @else
                                                    Tugas Sore belum tersimpan terpisah, jadi pemindaian QR dan pelaporan belum tersedia.
                                                @endif
                                            </p>
                                            <a href="{{ route('petugas.dashboard', ['tab' => 'tugas', 'filter_status' => 'all']) }}#jadwal-bulanan"
                                               class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-2 text-[10px] font-bold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-600/20">
                                                {{ $todayStatus === 'Tidak Selesai' ? 'Lihat detail' : 'Buka jadwal bulanan' }}
                                            </a>
                                        @else
                                            <a href="{{ route('petugas.dashboard', ['tab' => 'tugas', 'filter_status' => 'all']) }}{{ $jadwalHariIniItem->sesi === $activeSession ? '#task-'.$jadwalHariIniItem->id : '#jadwal-bulanan' }}"
                                               class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-800 px-3 py-2 text-[10px] font-bold text-white transition hover:bg-emerald-900 focus:outline-none focus:ring-4 focus:ring-emerald-600/20">
                                                {{ $todayStatus === 'Selesai' ? 'Lihat laporan' : ($todayStatus === 'Tidak Selesai' ? 'Lihat detail tugas' : 'Buka tugas · Scan QR') }}
                                            </a>
                                        @endif
                                    </div>
                                </article>
                        @empty
                            <p class="rounded-lg bg-white/80 px-3 py-2 text-[10px] leading-4 text-slate-600">Tidak ada tugas sesi {{ $sesi }} yang ditetapkan untuk Anda hari ini.</p>
                        @endforelse
                    </section>
                @endforeach
            </div>
        @endif
    </section>
    @endif

    @if($activeTab === 'tugas')
    <section id="jadwal-bulanan" class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <form action="{{ route('petugas.dashboard') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <input type="hidden" name="filter_status" value="{{ $filterStatus }}">
            <input type="hidden" name="tab" value="tugas">
            <div class="min-w-0 flex-1">
                <label for="filter-bulan" class="mb-1.5 block text-xs font-semibold text-slate-700">Jadwal tugas per bulan</label>
                <input id="filter-bulan" type="month" name="filter_bulan" value="{{ $filterBulan }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
            </div>
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-800 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-900 focus:outline-none focus:ring-4 focus:ring-emerald-600/20">Tampilkan Jadwal</button>
        </form>

        <div class="flex flex-wrap items-end justify-between gap-2 border-t border-slate-100 pt-4">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Jadwal bulanan</p>
                <h2 class="mt-1 text-sm font-bold text-slate-900">{{ $filterBulanLabel }}</h2>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-[10px] font-semibold text-slate-700">{{ $totalTugasBulanan }} tugas</span>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            <div class="min-w-0 rounded-xl border border-amber-200 bg-amber-50 p-3">
                <p class="text-[10px] font-semibold leading-4 text-amber-900">Belum Diberi Makan</p>
                <p class="mt-1 text-lg font-black leading-none tabular-nums text-amber-950">{{ $totalBelumDiberiMakanBulanan }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                <p class="text-[10px] font-semibold leading-4 text-emerald-900">Selesai</p>
                <p class="mt-1 text-lg font-black leading-none tabular-nums text-emerald-950">{{ $tugasSelesaiBulanan }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-rose-200 bg-rose-50 p-3">
                <p class="text-[10px] font-semibold leading-4 text-rose-900">Tidak Selesai</p>
                <p class="mt-1 text-lg font-black leading-none tabular-nums text-rose-950">{{ $totalTidakSelesaiBulanan }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-3">
                <p class="text-[10px] font-semibold leading-4 text-slate-700">Total jadwal</p>
                <p class="mt-1 text-lg font-black leading-none tabular-nums text-slate-900">{{ $totalTugasBulanan }}</p>
            </div>
        </div>

        <nav aria-label="Filter status jadwal bulanan" class="grid grid-cols-2 gap-2">
            @php
                $monthlyStatusTabs = [
                    'all' => ['Semua Jadwal', $totalTugasBulanan, 'border-slate-300 bg-white text-slate-800', 'border-slate-900 bg-slate-900 text-white'],
                    'pending' => ['Belum Diberi Makan', $totalBelumDiberiMakanBulanan, 'border-amber-300 bg-amber-50 text-amber-950', 'border-amber-800 bg-amber-800 text-white'],
                    'completed' => ['Selesai', $tugasSelesaiBulanan, 'border-emerald-300 bg-emerald-50 text-emerald-950', 'border-emerald-800 bg-emerald-800 text-white'],
                    'missed' => ['Tidak Selesai', $totalTidakSelesaiBulanan, 'border-rose-300 bg-rose-50 text-rose-950', 'border-rose-800 bg-rose-800 text-white'],
                ];
            @endphp
            @foreach($monthlyStatusTabs as $key => [$label, $count, $idleClasses, $activeClasses])
                <a href="{{ route('petugas.dashboard', ['filter_bulan' => $filterBulan, 'filter_status' => $key, 'tab' => 'tugas']) }}#jadwal-bulanan"
                   @class([
                       'flex min-h-11 min-w-0 items-center justify-between gap-2 rounded-full border px-3 py-2 text-[10px] font-bold shadow-sm transition hover:shadow focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2',
                       $filterStatus === $key ? $activeClasses : $idleClasses,
                   ])
                   @if($filterStatus === $key) aria-current="page" @endif>
                    <span class="min-w-0">{{ $label }}</span>
                    <span class="shrink-0 rounded-full bg-white/80 px-2 py-0.5 text-[10px]">{{ $count }}</span>
                </a>
            @endforeach
        </nav>

        <div class="space-y-2.5">
            @forelse($jadwalBulanan->groupBy('tanggal_tugas') as $tanggal => $tugasHarian)
                <details data-schedule-day class="group overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 bg-slate-50 px-3 py-2.5 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600">
                        <h3 class="text-xs font-bold text-slate-800">{{ \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d F Y') }}</h3>
                        <span class="flex shrink-0 items-center gap-2">
                            <span class="rounded-full bg-white px-2 py-1 text-[10px] font-semibold text-slate-600">{{ $tugasHarian->count() }} tugas</span>
                            <span class="text-[10px] text-slate-500 transition-transform group-open:rotate-180" aria-hidden="true">⌄</span>
                        </span>
                    </summary>
                    <ul class="divide-y divide-slate-100">
                        @foreach($tugasHarian->groupBy('sesi') as $sesi => $tugasSesi)
                            <li class="list-none p-3">
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <h4 class="text-xs font-black {{ $sesi === 'Pagi' ? 'text-emerald-900' : 'text-amber-950' }}">Jadwal {{ $sesi }}</h4>
                                    <x-session-badge :session="$sesi">{{ $tugasSesi->first()->sesi_waktu }}</x-session-badge>
                                </div>
                                <ul class="space-y-2">
                        @foreach($tugasSesi as $tugas)
                            @php
                                $status = $tugas->display_status;
                                $statusBorder = match ($status) {
                                    'Selesai' => 'border-l-emerald-500',
                                    'Tidak Selesai' => 'border-l-rose-500',
                                    default => 'border-l-amber-400',
                                };
                            @endphp
                            <li class="border-l-4 {{ $statusBorder }} px-3 py-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="break-words text-xs font-bold leading-4 text-slate-900">{{ $tugas->satwa?->nama_satwa ?? 'Satwa tidak tersedia' }}</p>
                                        @if($tugas->satwa)
                                            <p class="mt-0.5 text-[10px] text-slate-500">{{ $tugas->satwa->kategori }} · {{ $tugas->satwa->jumlah_ekor }} ekor</p>
                                            <p class="mt-1 text-[10px] text-slate-600">Berat per ekor: {{ $tugas->satwa->berat_kg ? \App\Models\Pakan::formatQuantityForUnit($tugas->satwa->berat_kg, 'kg') : 'Belum dicatat' }}</p>
                                        @endif
                                    </div>
                                    <x-status-badge :status="$status" />
                                </div>

                                @if($tugas->status === 'Selesai')
                                    <p class="mt-1 text-[10px] font-medium text-emerald-800">Dilaporkan {{ $tugas->reported_at_wita?->format('d M Y, H:i') ?? $tugas->updated_at?->format('d M Y, H:i') ?? '-' }} WITA</p>
                                    <details class="mt-2 rounded-xl border border-slate-100 bg-slate-50 p-2.5">
                                        <summary class="cursor-pointer text-[10px] font-bold text-emerald-800">
                                            Lihat laporan{{ count($tugas->foto_laporan) ? ' · '.count($tugas->foto_laporan).' foto' : '' }}
                                        </summary>
                                        <div class="mt-2 space-y-2 text-[10px] leading-4 text-slate-600">
                                            <p class="whitespace-pre-line"><span class="font-semibold">Catatan:</span> {{ $tugas->catatan_petugas ?: 'Tidak ada catatan.' }}</p>
                                            @if($tugas->pakan_id && $tugas->jumlah_pakan !== null)
                                                <p><span class="font-semibold">Pakan digunakan:</span> {{ $tugas->pakan?->nama_pakan ?? 'Pakan dihapus' }} · {{ \App\Models\Pakan::formatQuantityForUnit($tugas->jumlah_pakan, $tugas->pakan?->satuan ?? '') }}</p>
                                            @endif
                                            @if($tugas->berat_satwa_kg !== null)
                                                <p><span class="font-semibold">Berat saat laporan:</span> {{ \App\Models\Pakan::formatQuantityForUnit($tugas->berat_satwa_kg, 'kg') }} per ekor
                                                    @if($tugas->porsi_rekomendasi !== null && $tugas->pakan)
                                                        · rekomendasi {{ \App\Models\Pakan::formatQuantityForUnit($tugas->porsi_rekomendasi, $tugas->pakan->satuan) }}
                                                    @endif
                                                </p>
                                            @endif
                                            <x-feeding-report-photos :photos="$tugas->foto_laporan" :animal-name="$tugas->satwa?->nama_satwa ?? 'Satwa'" />
                                            <x-feeding-report-document :path="$tugas->bukti_dokumen" />
                                        </div>
                                    </details>
                                @elseif($status === 'Berhalangan')
                                    <p class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[10px] leading-4 text-amber-900">
                                        Izin {{ $tugas->izinPetugas?->status }} · {{ $tugas->izinPetugas?->jenis_izin }}: {{ $tugas->izinPetugas?->alasan }}
                                    </p>
                                @elseif($status === 'Tidak Selesai')
                                    <p class="mt-2 text-[10px] leading-4 text-rose-800">Tanggal tugas telah lewat. Formulir laporan tidak tersedia untuk jadwal ini.</p>
                                @elseif($tanggal === $today)
                                    <a href="#task-{{ $tugas->id }}" class="mt-2 inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-800 px-3 py-2 text-[10px] font-bold text-white transition hover:bg-emerald-900 focus:outline-none focus:ring-4 focus:ring-emerald-600/20">
                                        Buka formulir laporan
                                    </a>
                                @endif
                                @if($tugas->status === 'Pending' && ! $tugas->izinPetugas)
                                    <details class="mt-2 rounded-xl border border-amber-100 bg-amber-50/50 p-2.5">
                                        <summary class="min-h-9 cursor-pointer py-1 text-[10px] font-bold text-amber-900">Ajukan izin untuk jadwal ini</summary>
                                        <form action="{{ route('petugas.izin.store') }}" method="POST" enctype="multipart/form-data" class="mt-2 space-y-2">
                                            @csrf
                                            <input type="hidden" name="jadwal_pakan_id" value="{{ $tugas->id }}">
                                            <label for="jenis-izin-{{ $tugas->id }}" class="sr-only">Jenis izin</label>
                                            <select id="jenis-izin-{{ $tugas->id }}" name="jenis_izin" required class="min-h-10 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-[10px]">
                                                <option value="">Pilih jenis izin</option>
                                                <option value="sakit">Sakit</option>
                                                <option value="dinas_luar">Dinas luar</option>
                                                <option value="cuti">Cuti</option>
                                                <option value="izin_lainnya">Izin lainnya</option>
                                            </select>
                                            <label for="alasan-izin-{{ $tugas->id }}" class="sr-only">Alasan izin</label>
                                            <textarea id="alasan-izin-{{ $tugas->id }}" name="alasan" rows="2" maxlength="2000" required placeholder="Alasan / keterangan" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-[10px]"></textarea>
                                            <label for="bukti-izin-{{ $tugas->id }}" class="block text-[10px] font-semibold text-slate-600">Bukti opsional (PDF/JPG/PNG/WEBP, maks. 5 MB)</label>
                                            <input id="bukti-izin-{{ $tugas->id }}" type="file" name="bukti_dokumen" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" class="block w-full text-[10px]">
                                            <button type="submit" class="min-h-10 w-full rounded-lg bg-amber-800 px-3 py-2 text-[10px] font-bold text-white">Kirim pengajuan izin</button>
                                        </form>
                                    </details>
                                @elseif($tugas->izinPetugas && $tugas->izinPetugas->status !== 'disetujui')
                                    <p class="mt-2 text-[10px] font-semibold text-amber-800">Pengajuan izin {{ $tugas->izinPetugas->status }} · {{ $tugas->izinPetugas->jenis_izin }}</p>
                                @endif
                            </li>
                        @endforeach
                                </ul>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @empty
                <p class="rounded-xl bg-slate-50 px-3 py-4 text-center text-xs text-slate-600">Tidak ada jadwal pada tab ini untuk {{ $filterBulanLabel }}.</p>
            @endforelse
        </div>
    </section>

    <div id="tugas" class="space-y-3 scroll-mt-20">
        <div class="flex items-end justify-between gap-2">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Eksekusi lapangan</p>
                <h2 class="mt-1 text-base font-bold text-slate-900">Penugasan Hari Ini</h2>
            </div>
            <a href="{{ route('petugas.satwa') }}" class="shrink-0 rounded-xl border border-emerald-100 bg-white px-3 py-2 text-[10px] font-semibold text-emerald-800 shadow-sm transition hover:bg-emerald-50">Lihat satwa</a>
        </div>

        @forelse($jadwalTugas->groupBy('sesi') as $sesi => $tugasSesi)
        <section aria-label="Penugasan sesi {{ $sesi }}" class="min-w-0 space-y-3 rounded-2xl border {{ $sesi === 'Pagi' ? 'border-emerald-200 bg-emerald-50/50' : 'border-amber-200 bg-amber-50/60' }} p-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-black {{ $sesi === 'Pagi' ? 'text-emerald-900' : 'text-amber-950' }}">Jadwal {{ $sesi }}</h3>
                <x-session-badge :session="$sesi">{{ $tugasSesi->first()->sesi_waktu }}</x-session-badge>
            </div>
            @foreach($tugasSesi as $tugas)
            @php
                $tugasStatus = $tugas->display_status;
            @endphp
            <article id="task-{{ $tugas->id }}" class="scroll-mt-24 space-y-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h4 class="break-words text-base font-bold text-slate-900">{{ $tugas->satwa?->nama_satwa ?? 'Satwa' }}</h4>
                        <p class="mt-1 text-[11px] leading-4 text-slate-500">
                            {{ $tugas->satwa?->kategori ?? 'Satwa' }} · {{ $tugas->satwa?->jumlah_ekor ?? '-' }} ekor
                            <span aria-hidden="true">·</span>
                            <span class="tabular-nums">{{ \Illuminate\Support\Carbon::parse($tugas->tanggal_tugas)->locale('id')->translatedFormat('d M Y') }}</span>
                        </p>
                        @if($tugas->satwa)
                            <p class="mt-1 text-[10px] text-slate-600">
                                Berat per ekor:
                                {{ $tugas->satwa->berat_kg ? \App\Models\Pakan::formatQuantityForUnit($tugas->satwa->berat_kg, 'kg') : 'Belum dicatat' }}
                            </p>
                        @endif
                    </div>
                    <x-status-badge :status="$tugasStatus" class="min-h-7 px-3 font-semibold" />
                </div>
                @if($tugas->sesi === \App\Models\JadwalPakan::SESSION_SORE)
                    @php
                        $morningStatus = $morningStatusBySatwa[$tugas->satwa_id] ?? null;
                        $morningLabel = match ($morningStatus) {
                            'Selesai' => 'Selesai',
                            'Belum Diberi Makan' => 'Belum selesai',
                            'Tidak Selesai' => 'Tidak Selesai',
                            default => 'Belum ada jadwal',
                        };
                    @endphp
                    <p class="rounded-xl border {{ $morningStatus === 'Selesai' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-900' }} px-3 py-2 text-[10px] leading-4">
                        Status Pagi · {{ $morningLabel }}
                    </p>
                @endif

                @if($tugasStatus === 'Belum Diberi Makan')
                    @php
                        $checkpointAt = $checkpointScans[$tugas->id] ?? null;
                    @endphp
                    <details id="task-details-{{ $tugas->id }}" data-task-details class="group overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-3 py-2.5 text-xs font-bold text-emerald-900 transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600">
                            <span class="min-w-0">{{ $checkpointAt ? 'Checkpoint tercatat · Buka formulir laporan' : 'Pindai QR · Buka formulir laporan' }}</span>
                            <span class="shrink-0 text-slate-500 transition-transform group-open:rotate-180" aria-hidden="true">⌄</span>
                        </summary>
                        <div class="space-y-3 px-3 pb-3">
                    @if(!$checkpointAt)
                        <section class="space-y-3 border-t border-slate-100 pt-3">
                            <div>
                                <p class="text-xs font-bold text-slate-800">Scan QR Satwa</p>
                                <p class="mt-1 text-[10px] leading-4 text-slate-500">Pindai kode QR Satwa untuk mencatat waktu kedatangan dan membuka formulir laporan.</p>
                            </div>
                            <button
                                type="button"
                                data-checkpoint-scan
                                data-task-id="{{ $tugas->id }}"
                                data-reader-id="qr-reader-{{ $tugas->id }}"
                                data-status-id="qr-status-{{ $tugas->id }}"
                                class="inline-flex w-full items-center justify-center rounded-xl bg-emerald-800 px-4 py-3 text-xs font-bold text-white transition hover:bg-emerald-900 focus:outline-none focus:ring-4 focus:ring-emerald-600/20"
                            >
                                Mulai Scan QR
                            </button>
                            <label for="qr-upload-{{ $tugas->id }}" class="flex w-full cursor-pointer items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800 transition hover:border-emerald-300 hover:bg-emerald-100 focus-within:outline-none focus-within:ring-4 focus-within:ring-emerald-600/20">
                                Atau Unggah Foto QR dari Galeri
                                <input
                                    id="qr-upload-{{ $tugas->id }}"
                                    type="file"
                                    accept="image/jpeg,image/png,.jpg,.jpeg,.png"
                                    data-checkpoint-upload
                                    class="sr-only"
                                >
                            </label>
                            <div id="qr-reader-{{ $tugas->id }}" class="hidden overflow-hidden rounded-xl"></div>
                            <p id="qr-status-{{ $tugas->id }}" role="status" class="text-[10px] leading-4 text-slate-500">Gunakan kamera atau unggah foto QR. Kamera memerlukan izin browser dan koneksi HTTPS atau localhost.</p>
                        </section>
                    @else
                        <div class="flex items-start gap-2 rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2.5 text-xs text-emerald-800">
                            <span aria-hidden="true">✓</span>
                            <p>Checkpoint tercatat: <time datetime="{{ $checkpointAt->toIso8601String() }}" class="font-bold">{{ $checkpointAt->format('d/m/Y H:i:s') }}</time></p>
                        </div>
                    <form action="{{ route('petugas.laporan', $tugas->id) }}" method="POST" enctype="multipart/form-data" data-report-form class="pt-3 border-t border-slate-100 space-y-3">
                        @csrf
                        <input type="hidden" name="latitude" value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" value="{{ old('longitude') }}">
                        <p data-location-status role="status" aria-live="polite" class="text-[10px] leading-4 text-slate-500">Koordinat GPS bersifat opsional dan dicatat jika izin lokasi diberikan.</p>
                        @if($pakans->isNotEmpty())
                            <div>
                                <label for="pakan-{{ $tugas->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700">Pakan yang diberikan</label>
                                <select id="pakan-{{ $tugas->id }}" name="pakan_id" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-xs focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
                                    <option value="">Pilih jenis pakan</option>
                                    @foreach($pakans as $pakan)
                                        @php
                                            $portionRule = $tugas->satwa?->porsiStandar?->first(
                                                fn ($portion) => (int) $portion->pakan_id === $pakan->id && $portion->sesi === $tugas->sesi
                                            );
                                            $recommended = $portionRule && $tugas->satwa?->berat_kg
                                                ? (float) $portionRule->jumlah * (float) $tugas->satwa->berat_kg * (int) $tugas->satwa->jumlah_ekor
                                                : null;
                                        @endphp
                                        <option value="{{ $pakan->id }}" data-recommended-quantity="{{ $recommended !== null ? number_format($recommended, 2, '.', '') : '' }}" data-unit="{{ $pakan->satuan }}" @selected(old('pakan_id') == $pakan->id)>{{ $pakan->nama_pakan }} — sisa {{ $pakan->formatQuantity($pakan->jumlah_stok) }}{{ $pakan->stockStatus() === 'kritis' ? ' · KRITIS' : ($pakan->isLowStock() ? ' · MENIPIS' : '') }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="jumlah-pakan-{{ $tugas->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700">Jumlah pakan digunakan</label>
                                <div class="flex items-center gap-2">
                                    <input id="jumlah-pakan-{{ $tugas->id }}" type="number" name="jumlah_pakan" min="0.01" step="0.01" value="{{ old('jumlah_pakan') }}" required class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-xs focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
                                    <span class="text-xs text-slate-500">sesuai satuan pakan</span>
                                </div>
                                <p data-portion-recommendation class="mt-1 text-[10px] leading-4 text-emerald-800" role="status">
                                    Porsi dihitung dari berat per ekor × jumlah ekor × porsi standar per kg dan sesi.
                                </p>
                            </div>
                        @else
                            <p class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-[10px] leading-4 text-amber-900">Data stok belum tersedia. Catat kondisi pakan pada kolom catatan dan informasikan kebutuhan kepada Admin.</p>
                        @endif
                        <div>
                            <label for="catatan-{{ $tugas->id }}" class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan kondisi pakan/satwa</label>
                            <textarea id="catatan-{{ $tugas->id }}" name="catatan_petugas" rows="3" maxlength="2000" required placeholder="Tuliskan kondisi pakan atau satwa..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-xs leading-5 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">{{ old('catatan_petugas') }}</textarea>
                        </div>
                        <div>
                            <label for="bukti-foto-{{ $tugas->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700">Bukti foto kegiatan (opsional)</label>
                            <div class="rounded-2xl border-2 border-dashed border-emerald-200 bg-emerald-50/50 p-3 transition hover:border-emerald-400">
                                <div class="flex items-center gap-2 text-[10px] font-medium text-slate-500">
                                    <svg class="h-5 w-5 shrink-0 text-emerald-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h2l1.2-2h3.6L15 7h2a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2Z"/><circle cx="12" cy="13" r="3"/></svg>
                                    <span>Foto bukti opsional, maksimal 5 foto (JPG/PNG/WEBP, maks. 5 MB per foto).</span>
                                </div>
                                <input id="bukti-foto-{{ $tugas->id }}" type="file" name="bukti_fotos[]" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" multiple data-report-photo-input class="mt-2 block w-full cursor-pointer text-[10px] text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-800 file:px-3 file:py-2 file:text-[10px] file:font-semibold file:text-white hover:file:bg-emerald-900">
                                <div class="mt-3 flex items-center justify-between gap-3">
                                    <p data-report-photo-count role="status" aria-live="polite" class="text-[10px] font-bold text-emerald-900">0 / 5 foto</p>
                                    <p data-report-photo-error role="alert" class="text-right text-[10px] font-semibold text-rose-700"></p>
                                </div>
                                <div data-report-photo-preview class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-3"></div>
                            </div>
                        </div>
                        <div>
                            <label for="bukti-dokumen-{{ $tugas->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700">Dokumen pendukung (opsional)</label>
                            <input id="bukti-dokumen-{{ $tugas->id }}" type="file" name="bukti_dokumen" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-[10px]">
                            <p class="mt-1 text-[10px] text-slate-500">PDF/JPG/PNG/WEBP, maks. 5 MB.</p>
                        </div>
                        <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-emerald-800 to-emerald-700 px-4 py-3 text-xs font-bold text-white shadow-lg shadow-emerald-900/15 transition hover:-translate-y-0.5 hover:from-emerald-900 hover:to-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20">
                            Kirim Laporan & Tandai Selesai
                        </button>
                    </form>
                    @endif
                    </div>
                    </details>
                @elseif($tugasStatus === 'Tidak Selesai')
                    <div class="flex items-start gap-2 rounded-xl border border-rose-100 bg-rose-50 px-3 py-2.5 text-[10px] leading-4 text-rose-900">
                    <span class="font-black" aria-hidden="true">!</span>
                    <p>Deadline sesi telah lewat. Pemindaian QR dan formulir laporan tidak lagi tersedia.</p>
                    </div>
                @elseif($tugasStatus === 'Berhalangan')
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-[10px] leading-4 text-amber-900">
                        Izin {{ $tugas->izinPetugas?->status }} · {{ $tugas->izinPetugas?->jenis_izin }}: {{ $tugas->izinPetugas?->alasan }}
                    </div>
                @else
                    <div class="flex flex-col gap-3 border-t border-slate-100 pt-3 min-[390px]:flex-row min-[390px]:items-start">
                        <div class="min-w-0 flex-1 space-y-2 text-xs text-slate-600">
                            <p class="whitespace-pre-line"><span class="font-semibold">Catatan:</span> {{ $tugas->catatan_petugas ?: 'Tidak ada catatan.' }}</p>
                            @if($tugas->pakan_id && $tugas->jumlah_pakan !== null)
                                <p><span class="font-semibold">Pakan digunakan:</span> {{ $tugas->pakan?->nama_pakan ?? 'Pakan dihapus' }} · {{ \App\Models\Pakan::formatQuantityForUnit($tugas->jumlah_pakan, $tugas->pakan?->satuan ?? '') }}</p>
                            @endif
                            @if($tugas->berat_satwa_kg !== null)
                                <p><span class="font-semibold">Berat saat perhitungan:</span> {{ \App\Models\Pakan::formatQuantityForUnit($tugas->berat_satwa_kg, 'kg') }} per ekor
                                    @if($tugas->porsi_rekomendasi !== null && $tugas->pakan)
                                        · rekomendasi {{ \App\Models\Pakan::formatQuantityForUnit($tugas->porsi_rekomendasi, $tugas->pakan->satuan) }}
                                    @endif
                                </p>
                            @endif
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-800">✓ Selesai Dilaporkan</span>
                        </div>
                        <x-feeding-report-photos :photos="$tugas->foto_laporan" :animal-name="$tugas->satwa?->nama_satwa ?? 'Satwa'" />
                        <x-feeding-report-document :path="$tugas->bukti_dokumen" />
                    </div>
                @endif
            </article>
            @endforeach
        </section>
        @empty
            <div class="rounded-2xl border border-slate-200/80 bg-white p-8 text-center shadow-sm">
                <span class="text-3xl" aria-hidden="true">📅</span>
                @if($filterStatus === 'pending')
                    <p class="mt-3 text-sm font-semibold text-slate-700">Tidak ada tugas berstatus Belum Diberi Makan untuk hari ini.</p>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Periksa jadwal mendatang pada agenda bulanan di atas, atau gunakan filter Tidak Selesai atau Semua Jadwal untuk meninjau tugas yang telah melewati deadline.</p>
                @else
                    <p class="mt-3 text-sm font-semibold text-slate-700">Tidak ada penugasan hari ini yang cocok dengan filter.</p>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Jadwal untuk status atau periode yang dipilih ditampilkan pada bagian jadwal bulanan.</p>
                @endif
                <a href="{{ route('petugas.satwa') }}" class="mt-4 inline-flex rounded-xl bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100">Lihat daftar satwa</a>
            </div>
        @endforelse
    </div>

    @endif
</div>

<script>
    const sessionCountdown = document.querySelector('[data-session-countdown]');
    if (sessionCountdown) {
        const witaFormatter = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Makassar',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23',
        });

        const witaParts = (date) => Object.fromEntries(
            witaFormatter.formatToParts(date)
                .filter((part) => part.type !== 'literal')
                .map((part) => [part.type, Number(part.value)])
        );

        const witaTarget = (parts, hour, dayOffset) => Date.UTC(
            parts.year,
            parts.month - 1,
            parts.day + dayOffset,
            hour - 8
        );

        const formatCountdown = (target, now) => {
            const remaining = Math.max(0, Math.floor((target - now.getTime()) / 1000));
            const hours = String(Math.floor(remaining / 3600)).padStart(2, '0');
            const minutes = String(Math.floor((remaining % 3600) / 60)).padStart(2, '0');
            const seconds = String(remaining % 60).padStart(2, '0');

            return `${hours}:${minutes}:${seconds}`;
        };

        const updateSessionCountdown = () => {
            const now = new Date();
            const parts = witaParts(now);
            const minutes = parts.hour * 60 + parts.minute;

            if (minutes >= 7 * 60 && minutes < 11 * 60) {
                sessionCountdown.textContent = `Sesi Pagi berakhir 11:00 WITA · ${formatCountdown(witaTarget(parts, 11, 0), now)}`;
            } else if (minutes >= 15 * 60 && minutes < 17 * 60) {
                sessionCountdown.textContent = `Sesi Sore berakhir 17:00 WITA · ${formatCountdown(witaTarget(parts, 17, 0), now)}`;
            } else if (minutes < 7 * 60) {
                sessionCountdown.textContent = 'Sesi Pagi (07:00 WITA)';
            } else if (minutes < 15 * 60) {
                sessionCountdown.textContent = 'Sesi Sore (15:00 WITA)';
            } else {
                sessionCountdown.textContent = 'Sesi Pagi Besok (07:00 WITA)';
            }
        };

        updateSessionCountdown();
        window.setInterval(updateSessionCountdown, 1000);
    }
</script>

@if($activeTab === 'tugas')
<x-report-photo-lightbox />

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    const checkpointEndpoint = @json(route('petugas.checkpoint'));
    const checkpointCsrfToken = @json(csrf_token());
    const taskPanels = Array.from(document.querySelectorAll('[data-task-details]'));

    taskPanels.forEach((panel) => {
        panel.addEventListener('toggle', () => {
            if (!panel.open) {
                return;
            }

            taskPanels.forEach((otherPanel) => {
                if (otherPanel !== panel) {
                    otherPanel.open = false;
                }
            });
        });
    });

    const openTaskFromHash = () => {
        const taskMatch = window.location.hash.match(/^#task-(\d+)$/);
        const taskPanel = taskMatch && document.getElementById(`task-details-${taskMatch[1]}`);

        if (taskPanel) {
            taskPanel.open = true;
        }
    };

    window.addEventListener('hashchange', openTaskFromHash);
    openTaskFromHash();

    document.querySelectorAll('[data-report-form]').forEach((form) => {
        const latitudeInput = form.querySelector('[name="latitude"]');
        const longitudeInput = form.querySelector('[name="longitude"]');
        const locationStatus = form.querySelector('[data-location-status]');
        const submitButton = form.querySelector('button[type="submit"]');
        let submitting = false;

        form.addEventListener('submit', (event) => {
            if (form.dataset.locationReady === 'true') {
                return;
            }

            event.preventDefault();

            if (submitting) {
                return;
            }

            submitting = true;
            submitButton.disabled = true;
            locationStatus.textContent = 'Mengambil koordinat GPS...';

            const submitReport = (message) => {
                locationStatus.textContent = message;
                form.dataset.locationReady = 'true';
                form.submit();
            };

            if (!navigator.geolocation) {
                submitReport('Browser tidak mendukung GPS. Laporan akan dikirim tanpa koordinat.');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    latitudeInput.value = position.coords.latitude.toFixed(7);
                    longitudeInput.value = position.coords.longitude.toFixed(7);
                    submitReport('Koordinat GPS berhasil dicatat.');
                },
                () => submitReport('Lokasi tidak dapat diakses. Laporan akan dikirim tanpa koordinat.'),
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        });
    });

    document.querySelectorAll('[data-report-photo-input]').forEach((input) => {
        const form = input.closest('[data-report-form]');
        const preview = form.querySelector('[data-report-photo-preview]');
        const count = form.querySelector('[data-report-photo-count]');
        const error = form.querySelector('[data-report-photo-error]');
        let selectedPhotos = [];
        let previewUrls = [];

        const renderPhotoPreviews = () => {
            previewUrls.forEach((url) => URL.revokeObjectURL(url));
            previewUrls = [];
            preview.replaceChildren();
            count.textContent = `${selectedPhotos.length} / 5 foto`;

            selectedPhotos.forEach((photo, index) => {
                const url = URL.createObjectURL(photo);
                previewUrls.push(url);

                const item = document.createElement('div');
                item.className = 'relative aspect-square overflow-hidden rounded-xl border border-emerald-200 bg-white';

                const image = document.createElement('img');
                image.src = url;
                image.alt = `Pratinjau foto ${index + 1}`;
                image.className = 'h-full w-full object-cover';

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'absolute right-1.5 top-1.5 rounded-full bg-slate-950/75 px-2 py-1 text-[10px] font-bold text-white focus:outline-none focus:ring-2 focus:ring-white';
                removeButton.textContent = 'Hapus';
                removeButton.setAttribute('aria-label', `Hapus foto ${index + 1}`);
                removeButton.addEventListener('click', () => {
                    selectedPhotos = selectedPhotos.filter((_, photoIndex) => photoIndex !== index);
                    const transfer = new DataTransfer();
                    selectedPhotos.forEach((selectedPhoto) => transfer.items.add(selectedPhoto));
                    input.files = transfer.files;
                    error.textContent = '';
                    renderPhotoPreviews();
                });

                item.append(image, removeButton);
                preview.append(item);
            });
        };

        input.addEventListener('change', () => {
            const photos = Array.from(input.files || []);
            if (photos.length > 5) {
                input.value = '';
                selectedPhotos = [];
                error.textContent = 'Pilih maksimal 5 foto.';
                renderPhotoPreviews();
                return;
            }

            selectedPhotos = photos;
            error.textContent = '';
            renderPhotoPreviews();
        });
    });

    document.querySelectorAll('[data-checkpoint-scan]').forEach((button) => {
        const reader = document.getElementById(button.dataset.readerId);
        const status = document.getElementById(button.dataset.statusId);
        const uploadInput = document.getElementById(`qr-upload-${button.dataset.taskId}`);
        const taskPanel = button.closest('[data-task-details]');
        let scanner = null;
        let scanning = false;
        let processing = false;

        const closeScanner = async () => {
            if (!scanner) {
                window.sipakanPreventAutoRefresh = false;
            } else {
                if (scanning) {
                    await scanner.stop();
                }

                await scanner.clear();
                scanner = null;
            }

            scanning = false;
            window.sipakanPreventAutoRefresh = false;
            document.querySelectorAll('[data-checkpoint-scan]').forEach((otherButton) => {
                otherButton.disabled = false;
            });
            document.querySelectorAll('[data-checkpoint-upload]').forEach((input) => {
                input.disabled = false;
            });
            reader.classList.add('hidden');
        };

        taskPanel.addEventListener('toggle', async () => {
            if (!taskPanel.open && scanning) {
                await closeScanner();
                status.textContent = 'Pemindai dihentikan karena panel tugas ditutup.';
                button.textContent = 'Mulai Scan QR';
            }
        });

        const verifyCheckpoint = async (qrPayload) => {
            if (processing) {
                return;
            }

            processing = true;
            status.textContent = 'QR terbaca. Memverifikasi checkpoint...';

            try {
                const response = await fetch(checkpointEndpoint, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': checkpointCsrfToken,
                    },
                    body: JSON.stringify({
                        task_id: button.dataset.taskId,
                        qr_payload: qrPayload,
                    }),
                });
                const result = await response.json();

                if (!response.ok) {
                    throw new Error(result.message || 'QR tidak cocok dengan tugas hari ini.');
                }

                await closeScanner();
                status.textContent = `Checkpoint tercatat pada ${result.scanned_at_display}. Membuka formulir laporan...`;
                button.disabled = true;
                button.textContent = 'Checkpoint Tercatat';
                window.location.hash = `task-${button.dataset.taskId}`;
                window.setTimeout(() => window.location.reload(), 700);
            } catch (error) {
                await closeScanner();
                status.textContent = error.message || 'Checkpoint gagal diverifikasi.';
                button.disabled = false;
                button.textContent = 'Scan Ulang QR';
                processing = false;
            }
        };

        button.addEventListener('click', async () => {
            if (scanning) {
                await closeScanner();
                status.textContent = 'Pemindai ditutup.';
                button.textContent = 'Mulai Scan QR';
                return;
            }

            if (typeof Html5Qrcode === 'undefined') {
                status.textContent = 'Library pemindai tidak dapat dimuat. Periksa koneksi internet lalu coba lagi.';
                return;
            }

            reader.classList.remove('hidden');
            status.textContent = 'Mengaktifkan kamera...';
            button.disabled = true;
            window.sipakanPreventAutoRefresh = true;
            document.querySelectorAll('[data-checkpoint-scan]').forEach((otherButton) => {
                if (otherButton !== button) {
                    otherButton.disabled = true;
                }
            });
            document.querySelectorAll('[data-checkpoint-upload]').forEach((input) => {
                input.disabled = true;
            });

            try {
                scanner = new Html5Qrcode(reader.id);
                await scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    verifyCheckpoint,
                    () => {}
                );

                scanning = true;
                if (!taskPanel.open) {
                    await closeScanner();
                    status.textContent = 'Pemindai dihentikan karena panel tugas ditutup.';
                    button.textContent = 'Mulai Scan QR';
                    return;
                }
                button.disabled = false;
                button.textContent = 'Tutup Pemindai';
                status.textContent = 'Arahkan kamera ke QR Satwa.';
            } catch (error) {
                if (scanner) {
                    if (scanner.isScanning) {
                        await scanner.stop();
                    }
                    await scanner.clear();
                    scanner = null;
                    scanning = false;
                }

                window.sipakanPreventAutoRefresh = false;
                document.querySelectorAll('[data-checkpoint-scan]').forEach((otherButton) => {
                    otherButton.disabled = false;
                });
                document.querySelectorAll('[data-checkpoint-upload]').forEach((input) => {
                    input.disabled = false;
                });
                reader.classList.add('hidden');
                status.textContent = `Kamera tidak dapat dibuka: ${error.message}`;
                button.disabled = false;
                button.textContent = 'Coba Scan Lagi';
            }
        });

        uploadInput.addEventListener('change', async () => {
            const file = uploadInput.files[0];

            if (!file) {
                return;
            }

            uploadInput.value = '';

            const isSupportedImage = ['image/jpeg', 'image/png'].includes(file.type)
                || (!file.type && /\.(jpe?g|png)$/i.test(file.name));

            if (!isSupportedImage) {
                status.textContent = 'Pilih foto QR berformat JPG atau PNG.';
                return;
            }

            if (scanning || processing) {
                status.textContent = 'Tunggu proses pemindaian yang sedang berlangsung selesai.';
                return;
            }

            if (typeof Html5Qrcode === 'undefined') {
                status.textContent = 'Library pemindai tidak dapat dimuat. Periksa koneksi internet lalu coba lagi.';
                return;
            }

            processing = true;
            window.sipakanPreventAutoRefresh = true;
            document.querySelectorAll('[data-checkpoint-scan]').forEach((otherButton) => {
                otherButton.disabled = true;
            });
            document.querySelectorAll('[data-checkpoint-upload]').forEach((input) => {
                input.disabled = true;
            });
            status.textContent = 'Membaca QR dari foto...';

            try {
                scanner = new Html5Qrcode(reader.id);
                const qrPayload = await scanner.scanFile(file, false);
                processing = false;
                await verifyCheckpoint(qrPayload);
            } catch (error) {
                await closeScanner();
                status.textContent = `Foto QR tidak dapat dibaca: ${error.message}`;
                button.disabled = false;
                processing = false;
            }
        });
    });
</script>
<script>
    document.querySelectorAll('[data-report-form]').forEach((form) => {
        const feedSelect = form.querySelector('select[name="pakan_id"]');
        const amountInput = form.querySelector('input[name="jumlah_pakan"]');
        const recommendationText = form.querySelector('[data-portion-recommendation]');
        if (!feedSelect || !amountInput || !recommendationText) return;

        feedSelect.addEventListener('change', () => {
            const option = feedSelect.selectedOptions[0];
            const quantity = option?.dataset.recommendedQuantity;
            if (!quantity) {
                recommendationText.textContent = 'Porsi rekomendasi belum tersedia. Isi jumlah aktual sesuai pakan yang diberikan.';
                return;
            }

            amountInput.value = quantity;
            recommendationText.textContent = `Rekomendasi berdasarkan berat: ${quantity} ${option.dataset.unit} untuk jumlah satwa dan sesi ini. Jumlah aktual tetap dapat disesuaikan.`;
        });
        if (feedSelect.value && !amountInput.value) {
            feedSelect.dispatchEvent(new Event('change'));
        }
    });
</script>
@endif
@endsection