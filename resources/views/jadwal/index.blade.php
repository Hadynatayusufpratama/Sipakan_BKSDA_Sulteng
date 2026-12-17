@extends('layouts.app')

@section('content')
<style>
    @media print {
        @page {
            margin: 14mm;
        }

        body > .admin-app-canvas {
            display: block !important;
            min-height: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        body .admin-app-frame {
            display: block !important;
            width: 100% !important;
            max-width: none !important;
            height: auto !important;
            min-height: 0 !important;
            overflow: visible !important;
            box-shadow: none !important;
        }

        .admin-app-frame > main {
            display: block !important;
            width: 100% !important;
            padding: 0 !important;
        }

        body * {
            visibility: hidden !important;
        }

        #monthly-report-print,
        #monthly-report-print * {
            visibility: visible !important;
        }

        #monthly-report-print {
            display: block !important;
            position: static !important;
            width: 100%;
            padding: 0;
        }

        #monthly-report-print .print-report-table {
            width: 100%;
            border-collapse: collapse;
        }

        #monthly-report-print th,
        #monthly-report-print td {
            border: 1px solid #94a3b8;
            padding: 6px;
            text-align: left;
            vertical-align: top;
        }

        #monthly-report-print a::after {
            content: " (" attr(href) ")";
            overflow-wrap: anywhere;
            font-size: 8pt;
        }
    }
</style>

<div class="space-y-7">

    <!-- Notifikasi -->
    @if(session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-sm">
            ✨ {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div role="alert" class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl text-xs font-semibold shadow-sm">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 shadow-sm">
            <p class="font-bold">Jadwal belum dapat diproses:</p>
            <ul class="mt-1 list-disc space-y-1 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('waDistributionLinks'))
        <section role="status" aria-label="Tautan pengingat WhatsApp" class="space-y-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm print:hidden">
            <div>
                <h2 class="text-sm font-bold text-emerald-950">Jadwal berhasil dibagikan</h2>
                <p class="mt-1 text-xs text-emerald-800">Pilih tautan untuk membuka WhatsApp dengan pesan pengingat yang sudah disiapkan.</p>
            </div>
            @forelse(session('waDistributionLinks') as $waTask)
                <div class="flex flex-col justify-between gap-2 rounded-xl border border-emerald-100 bg-white p-3">
                    <p class="min-w-0 text-xs text-slate-700">
                        <span class="font-semibold">{{ $waTask['petugas'] }}</span>
                        <span aria-hidden="true">·</span>
                        {{ $waTask['satwa'] }}
                    </p>
                    @if($waTask['url'])
                        <a href="{{ $waTask['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-emerald-700 px-3 py-2 text-[10px] font-bold text-white hover:bg-emerald-800">
                            Kirim WA ke Petugas
                        </a>
                    @else
                        <a href="{{ route('admin.petugas.index') }}" class="text-[10px] font-semibold text-amber-800 underline">
                            Tambahkan nomor HP Petugas
                        </a>
                    @endif
                </div>
            @empty
                <p class="rounded-xl bg-white p-3 text-xs text-slate-600">Tidak ada tugas baru yang perlu dikirimkan.</p>
            @endforelse
        </section>
    @endif

    <section class="rounded-3xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-green-950 p-5 text-white shadow-lg">
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Monitoring lapangan</p>
        <h1 class="mt-1 text-xl font-extrabold tracking-tight">Jadwal &amp; Laporan Petugas</h1>
        <p class="mt-1 text-xs text-emerald-100/75">{{ $jadwalPeriodeLabel }}</p>
    </section>

    <nav aria-label="Bagian jadwal dan laporan" class="flex gap-2 overflow-x-auto pb-1 print:hidden">
        @php
            $statusTabs = [
                'all' => ['Semua Jadwal', $totalTugas, 'border-slate-300 bg-white text-slate-800', 'border-slate-900 bg-slate-900 text-white'],
                'pending' => ['Belum Diberi Makan', $totalPending, 'border-amber-300 bg-amber-50 text-amber-950', 'border-amber-800 bg-amber-800 text-white'],
                'completed' => ['Selesai', $totalSelesai, 'border-emerald-300 bg-emerald-50 text-emerald-950', 'border-emerald-800 bg-emerald-800 text-white'],
                'missed' => ['Tidak Selesai', $totalTidakSelesai, 'border-rose-300 bg-rose-50 text-rose-950', 'border-rose-800 bg-rose-800 text-white'],
            ];
        @endphp
        @foreach($statusTabs as $key => [$label, $count, $idleClasses, $activeClasses])
            <a href="{{ request()->fullUrlWithQuery(['tab' => $key, 'filter_status' => null, 'page' => null]) }}"
               @class([
                   'inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-2 text-[10px] font-semibold shadow-sm transition hover:shadow focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-400',
                   $activeTab === $key ? $activeClasses : $idleClasses,
               ])
               @if($activeTab === $key) aria-current="page" @endif>
                {{ $label }} <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $activeTab === $key ? 'bg-white/15' : 'bg-white shadow-sm' }}">{{ $count }}</span>
            </a>
        @endforeach
        <a href="{{ request()->fullUrlWithQuery(['tab' => 'generation', 'filter_status' => null, 'page' => null]) }}"
           @class([
               'inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-2 text-[10px] font-semibold shadow-sm transition hover:shadow focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500',
               $activeTab === 'generation' ? 'border-emerald-800 bg-emerald-800 text-white' : 'border-emerald-300 bg-emerald-50 text-emerald-950',
           ])
           @if($activeTab === 'generation') aria-current="page" @endif>
            Pengacakan Jadwal
        </a>
    </nav>

    @if($activeTab !== 'generation')
    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:hidden sm:p-5">
        <form action="{{ route('jadwal.index') }}" method="GET" class="grid gap-3">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div>
                <label for="filter-bulan" class="mb-1.5 block text-xs font-semibold text-slate-700">Filter laporan per bulan</label>
                <input
                    id="filter-bulan"
                    type="month"
                    name="filter_bulan"
                    value="{{ $filterBulan }}"
                    required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10"
                >
            </div>
            <div>
                <label for="filter-dari" class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal dari</label>
                <input id="filter-dari" type="date" name="filter_dari" value="{{ $validated['filter_dari'] ?? '' }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
            </div>
            <div>
                <label for="filter-sampai" class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal sampai</label>
                <input id="filter-sampai" type="date" name="filter_sampai" value="{{ $validated['filter_sampai'] ?? '' }}" min="{{ $validated['filter_dari'] ?? '' }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
            </div>
            <div>
                <label for="filter-petugas" class="mb-1.5 block text-xs font-semibold text-slate-700">Petugas</label>
                <select id="filter-petugas" name="filter_petugas_id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
                    <option value="">Semua Petugas</option>
                    @foreach($petugasList as $petugas)
                        <option value="{{ $petugas->id }}" @selected(($validated['filter_petugas_id'] ?? '') == $petugas->id)>{{ $petugas->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-satwa" class="mb-1.5 block text-xs font-semibold text-slate-700">Satwa</label>
                <select id="filter-satwa" name="filter_satwa_id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
                    <option value="">Semua Satwa</option>
                    @foreach($satwaList as $satwa)
                        <option value="{{ $satwa->id }}" @selected(($validated['filter_satwa_id'] ?? '') == $satwa->id)>{{ $satwa->nama_satwa }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-800 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-emerald-900">Tampilkan Jadwal</button>
                <a href="{{ route('jadwal.index', ['tab' => $activeTab]) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">Reset filter</a>
                <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-emerald-800 px-4 py-2.5 text-xs font-semibold text-emerald-900 transition hover:bg-emerald-50">Cetak Laporan Bulanan</button>
            </div>
        </form>
        <form action="{{ route('admin.reports.pdf') }}" method="GET" class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4">
            <input type="hidden" name="filter_bulan" value="{{ $filterBulan }}">
            <div class="min-w-0 flex-1">
                <label for="pdf-report-status" class="mb-1.5 block text-xs font-semibold text-slate-700">Data yang dimasukkan ke laporan PDF</label>
                <select id="pdf-report-status" name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
                    <option value="all">Semua status</option>
                    <option value="completed">Hanya laporan selesai</option>
                </select>
            </div>
            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-800 px-5 py-3 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-900 focus:outline-none focus:ring-4 focus:ring-emerald-600/20 sm:w-auto">
                Unduh Laporan PDF
            </button>
        </form>
    </section>
    @endif

    @if($activeTab === 'generation')
    <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-green-950 p-5 text-white shadow-lg">
        <header class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-white/10 text-xl" aria-hidden="true">🎲</span>
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-300">Penjadwalan bulanan</p>
                <h2 class="mt-1 text-base font-bold sm:text-lg">Distribusi tugas yang merata</h2>
                <p class="mt-1 text-xs leading-5 text-emerald-100/80">Pilih sesi yang akan dibuat. Jadwal untuk setiap satwa aktif ditugaskan kepada Petugas yang sama pada hari tersebut. Distribusi dibagi seimbang; laporan dan checkpoint yang sudah tercatat tetap dipertahankan.</p>
            </div>
        </header>
        <form id="monthly-schedule-form" action="{{ route('jadwal.acak') }}" data-preview-url="{{ route('jadwal.preview') }}" method="POST">
            @csrf
            <div class="mt-4 max-w-sm">
                <label for="generation-month" class="mb-1.5 block text-xs font-semibold text-emerald-50">Periode jadwal</label>
                <input id="generation-month" type="month" name="filter_bulan" value="{{ $filterBulan }}" required class="w-full rounded-xl border border-white/20 bg-emerald-950/60 px-3 py-2.5 text-sm text-white focus:border-emerald-300 focus:outline-none focus:ring-4 focus:ring-emerald-300/20">
            </div>
            <fieldset class="mt-4 rounded-2xl border border-white/15 bg-emerald-950/30 p-3 sm:p-4">
                <legend class="text-xs font-bold text-white">Sesi jadwal</legend>
                <p class="mt-1 text-[10px] leading-4 text-emerald-100/75">Pilih Pagi, Sore, atau keduanya untuk setiap satwa aktif.</p>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    @foreach(\App\Models\JadwalPakan::SESSIONS as $sessionName => $times)
                        <label for="generation-session-{{ strtolower($sessionName) }}" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-white/10 bg-white/[0.04] px-3 py-2 text-xs font-semibold text-emerald-50 transition hover:border-emerald-300/50 hover:bg-white/[0.08]">
                            <input id="generation-session-{{ strtolower($sessionName) }}" type="checkbox" name="sessions[]" value="{{ $sessionName }}" checked class="h-4 w-4 shrink-0 accent-emerald-400 focus:ring-2 focus:ring-emerald-300/70">
                            <span>{{ $sessionName }} <span class="text-[10px] font-medium text-emerald-200">· {{ $times['start'] }} WITA</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            @php
                $satwaAktif = $satwaList->where('is_active', true);
                $petugasAktif = $petugasList->filter(fn ($petugas) => $petugas->is_active && $petugas->approved_at);
                $satwaDefaultIds = $satwaAktif->modelKeys();
                $petugasDefaultIds = $petugasAktif->modelKeys();
                $selectedSatwaIds = array_map('strval', (array) old('satwa_ids', $satwaDefaultIds));
                $selectedPetugasIds = array_map('strval', (array) old('petugas_ids', $petugasDefaultIds));
            @endphp
            <div class="mt-4 grid gap-3">
                <fieldset class="min-w-0 rounded-2xl border border-white/15 bg-emerald-950/30 p-3 sm:p-4">
                    <legend class="text-xs font-bold text-white">Satwa aktif</legend>
                    <div class="mt-2 flex flex-wrap items-center justify-end gap-1.5">
                        <button type="button" data-selection-action="all" data-selection-target="generation-satwa-list" class="rounded-lg border border-white/20 px-2.5 py-1.5 text-[10px] font-semibold text-emerald-50 transition hover:border-emerald-300/60 hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-emerald-300/60">Pilih Semua</button>
                        <button type="button" data-selection-action="reset" data-selection-target="generation-satwa-list" class="rounded-lg px-2 py-1.5 text-[10px] font-semibold text-emerald-200 underline decoration-emerald-200/50 underline-offset-2 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-emerald-300/60">Reset</button>
                    </div>
                    <p id="generation-satwa-help" class="mt-1 text-[10px] leading-4 text-emerald-100/75">Semua satwa aktif dipilih secara awal. Hapus centang untuk memilih sebagian; Reset mengembalikan pilihan awal.</p>
                    <div id="generation-satwa-list" role="group" aria-describedby="generation-satwa-help" class="mt-3 rounded-xl border border-white/10 bg-black/10 p-2">
                        <div class="grid gap-2">
                            @forelse($satwaAktif as $satwa)
                                <label for="generation-satwa-{{ $satwa->id }}" class="flex min-w-0 cursor-pointer items-start gap-2.5 rounded-xl border border-white/10 bg-white/[0.04] p-2.5 transition hover:border-emerald-300/50 hover:bg-white/[0.08]">
                                    <input
                                        id="generation-satwa-{{ $satwa->id }}"
                                        type="checkbox"
                                        name="satwa_ids[]"
                                        value="{{ $satwa->id }}"
                                        data-default-selected="true"
                                        @checked(in_array((string) $satwa->id, $selectedSatwaIds, true))
                                        class="mt-0.5 h-4 w-4 shrink-0 accent-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-300/70"
                                    >
                                    <span class="min-w-0 break-words text-[11px] leading-4 text-emerald-50">
                                        <span class="block font-semibold">{{ $satwa->nama_satwa }}</span>
                                    </span>
                                </label>
                            @empty
                                <p class="col-span-full rounded-lg px-2 py-3 text-[11px] text-emerald-100/70">Belum ada satwa aktif.</p>
                            @endforelse
                        </div>
                    </div>
                    <p data-selection-error class="mt-2 hidden text-[10px] font-semibold text-rose-200" role="alert">Pilih setidaknya satu satwa.</p>
                </fieldset>

                <fieldset class="min-w-0 rounded-2xl border border-white/15 bg-emerald-950/30 p-3 sm:p-4">
                    <legend class="text-xs font-bold text-white">Petugas aktif &amp; terverifikasi</legend>
                    <div class="mt-2 flex flex-wrap items-center justify-end gap-1.5">
                        <button type="button" data-selection-action="all" data-selection-target="generation-petugas-list" class="rounded-lg border border-white/20 px-2.5 py-1.5 text-[10px] font-semibold text-emerald-50 transition hover:border-emerald-300/60 hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-emerald-300/60">Pilih Semua</button>
                        <button type="button" data-selection-action="reset" data-selection-target="generation-petugas-list" class="rounded-lg px-2 py-1.5 text-[10px] font-semibold text-emerald-200 underline decoration-emerald-200/50 underline-offset-2 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-emerald-300/60">Reset</button>
                    </div>
                    <p id="generation-petugas-help" class="mt-1 text-[10px] leading-4 text-emerald-100/75">Semua Petugas aktif dipilih secara awal. Hapus centang untuk memilih penerima tertentu; Reset mengembalikan pilihan awal.</p>
                    <div id="generation-petugas-list" role="group" aria-describedby="generation-petugas-help" class="mt-3 rounded-xl border border-white/10 bg-black/10 p-2">
                        <div class="grid gap-2">
                            @forelse($petugasAktif as $petugas)
                                <label for="generation-petugas-{{ $petugas->id }}" class="flex min-w-0 cursor-pointer items-start gap-2.5 rounded-xl border border-white/10 bg-white/[0.04] p-2.5 transition hover:border-emerald-300/50 hover:bg-white/[0.08]">
                                    <input
                                        id="generation-petugas-{{ $petugas->id }}"
                                        type="checkbox"
                                        name="petugas_ids[]"
                                        value="{{ $petugas->id }}"
                                        data-default-selected="true"
                                        @checked(in_array((string) $petugas->id, $selectedPetugasIds, true))
                                        class="mt-0.5 h-4 w-4 shrink-0 accent-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-300/70"
                                    >
                                    <span class="min-w-0 break-words text-[11px] font-semibold leading-4 text-emerald-50">{{ $petugas->name }}</span>
                                </label>
                            @empty
                                <p class="col-span-full rounded-lg px-2 py-3 text-[11px] text-emerald-100/70">Belum ada Petugas aktif dan terverifikasi.</p>
                            @endforelse
                        </div>
                    </div>
                    <p data-selection-error class="mt-2 hidden text-[10px] font-semibold text-rose-200" role="alert">Pilih setidaknya satu Petugas.</p>
                </fieldset>
            </div>
            <div id="schedule-preview" class="mt-4 hidden rounded-2xl border border-emerald-300/30 bg-black/15 p-3.5" role="status" aria-live="polite">
                <p class="text-xs font-bold text-white">Pratinjau sebelum jadwal disimpan</p>
                <p data-preview-summary class="mt-1 text-[11px] leading-5 text-emerald-50"></p>
                <p data-preview-existing class="mt-1 text-[10px] leading-4 text-emerald-100/75"></p>
            </div>
            <button type="button" data-schedule-preview class="mt-4 flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-emerald-300/50 bg-white/10 px-5 py-3 text-xs font-bold text-white transition hover:bg-white/15 focus:outline-none focus:ring-4 focus:ring-emerald-200/30">
                Tinjau jumlah jadwal
            </button>
            <button type="submit" data-schedule-generate disabled class="mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-400 px-5 py-3.5 text-sm font-bold text-emerald-950 shadow-lg shadow-black/10 transition hover:-translate-y-0.5 hover:bg-emerald-300 focus:outline-none focus:ring-4 focus:ring-emerald-200/40 active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-50">
                Acak Jadwal 1 Bulan · {{ $filterBulanLabel }}
            </button>
        </form>
    </section>
    @endif

    @if($activeTab !== 'generation')
    <section class="space-y-4">
        @if($activeTab === 'all')
        <div class="space-y-2.5">
            <div class="flex min-h-24 flex-col justify-between rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm">
                <p class="min-h-7 text-[10px] font-semibold leading-4 text-slate-600">Total jadwal</p>
                <p class="text-xl font-bold leading-none tabular-nums text-slate-900">{{ $totalTugas }}</p>
            </div>
            <div class="flex min-h-24 flex-col justify-between rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5 shadow-sm">
                <p class="min-h-7 text-[10px] font-semibold leading-4 text-emerald-900">Selesai</p>
                <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-1">
                    <span class="text-xl font-bold leading-none tabular-nums text-emerald-950">{{ $totalSelesai }}</span>
                    <span class="text-[10px] font-semibold tabular-nums text-emerald-800">{{ $persentaseSelesai }}% dari total</span>
                </div>
            </div>
            <div class="flex min-h-24 flex-col justify-between rounded-2xl border border-amber-200 bg-amber-50 p-3.5 shadow-sm">
                <p class="min-h-7 text-[10px] font-semibold leading-4 text-amber-900">Belum diberi makan</p>
                <p class="text-xl font-bold leading-none tabular-nums text-amber-950">{{ $totalPending }}</p>
            </div>
            <div class="flex min-h-24 flex-col justify-between rounded-2xl border border-rose-200 bg-rose-50 p-3.5 shadow-sm">
                <p class="min-h-7 text-[10px] font-semibold leading-4 text-rose-900">Tidak selesai</p>
                <p class="text-xl font-bold leading-none tabular-nums text-rose-950">{{ $totalTidakSelesai }}</p>
            </div>
        </div>
        <section aria-label="Ringkasan pembagian tugas per Petugas" class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <h3 class="text-xs font-bold text-slate-900">Pembagian tugas per Petugas</h3>
                <p class="text-[10px] text-slate-500">Ringkasan bulanan: {{ $filterBulanLabel }} · termasuk tugas selesai</p>
            </div>
            <div class="mt-3 space-y-2">
                @forelse($workload as $officerLoad)
                    <div class="min-w-0 rounded-xl bg-slate-50 px-3 py-2">
                        <p class="break-words text-[11px] font-semibold leading-4 text-slate-700">{{ $officerLoad['name'] }}</p>
                        <p class="mt-1 text-[10px] font-bold {{ $officerLoad['is_active'] ? 'text-emerald-800' : 'text-slate-500' }}">
                            {{ $officerLoad['total'] }} tugas{{ $officerLoad['is_active'] ? '' : ' · nonaktif' }}
                        </p>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada data Petugas.</p>
                @endforelse
            </div>
        </section>
        @endif

        <div class="space-y-2">
            @forelse($jadwal as $tanggal => $tugasHarian)
                <details class="group overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" @if($activeTab === 'completed' && $loop->first) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 bg-slate-50 px-3 py-2.5 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600">
                        <h3 class="text-xs font-bold tabular-nums text-slate-800">{{ \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d F Y') }}</h3>
                        <span class="flex shrink-0 items-center gap-2">
                            <span class="rounded-full bg-white px-2 py-1 text-[10px] font-semibold tabular-nums text-slate-600">{{ $tugasHarian->count() }} tugas</span>
                            <span class="text-[10px] text-slate-500 transition-transform group-open:rotate-180" aria-hidden="true">⌄</span>
                        </span>
                    </summary>
                    <div class="divide-y divide-slate-100">
                        @foreach($tugasHarian as $item)
                            @php
                                $status = $item->display_status;
                                $statusBorder = match ($status) {
                                    'Selesai' => 'border-l-emerald-500',
                                    'Tidak Selesai' => 'border-l-rose-500',
                                    default => 'border-l-amber-400',
                                };
                            @endphp
                            <article class="border-l-4 {{ $statusBorder }} px-3 py-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h4 class="break-words text-xs font-bold leading-4 text-slate-900">{{ $item->satwa?->nama_satwa ?? 'Tidak diketahui' }}</h4>
                                        <p class="mt-0.5 break-words text-[10px] leading-4 text-slate-500">
                                            {{ $item->user?->name ?? $item->petugas }}
                                        </p>
                                        <x-session-badge :session="$item->sesi" class="mt-2">{{ $item->sesi }} · {{ $item->sesi_waktu }}</x-session-badge>
                                        @if($item->status === 'Selesai' && $item->updated_at)
                                            <p class="mt-1 text-[10px] font-medium tabular-nums text-emerald-800">Dilaporkan {{ $item->reported_at_wita?->format('d M Y, H:i') ?? $item->updated_at->format('d M Y, H:i') }} WITA</p>
                                        @endif
                                    </div>
                                    <x-status-badge :status="$status" class="gap-1 px-2 text-[9px]" />
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <details class="min-w-0" @if($activeTab === 'completed' && $item->status === 'Selesai') open @endif>
                                        <summary class="min-h-10 cursor-pointer rounded-xl border border-slate-200 px-3 py-2 text-[10px] font-semibold text-slate-600 hover:bg-slate-50">Detail</summary>
                                        <div class="mt-2 space-y-1 rounded-lg bg-slate-50 p-2.5 text-[10px] leading-4 text-slate-600">
                                            <p><span class="font-semibold">Catatan:</span> {{ $item->catatan_petugas ?: 'Tidak ada catatan.' }}</p>
                                            @if($item->satwa)
                                                <p><span class="font-semibold">Asal-usul satwa:</span> {{ $item->satwa->asal_usul_satwa ?: 'Belum dicatat' }}</p>
                                            @endif
                                            @if($item->berat_satwa_kg !== null)
                                                <p><span class="font-semibold">Berat saat laporan:</span> {{ \App\Models\Pakan::formatQuantityForUnit($item->berat_satwa_kg, 'kg') }} per ekor</p>
                                            @endif
                                            @if($item->porsi_rekomendasi !== null && $item->pakan)
                                                <p><span class="font-semibold">Porsi rekomendasi:</span> {{ \App\Models\Pakan::formatQuantityForUnit($item->porsi_rekomendasi, $item->pakan->satuan) }}</p>
                                            @endif
                                            @if($item->izinPetugas)
                                                <p class="font-semibold text-amber-800">Izin {{ $item->izinPetugas->status }} · {{ $item->izinPetugas->jenis_izin }}: {{ $item->izinPetugas->alasan }}</p>
                                            @endif
                                            @if($item->pakan_id && $item->jumlah_pakan !== null)
                                                <p class="tabular-nums"><span class="font-semibold">Pakan:</span> {{ $item->pakan?->nama_pakan ?? 'Pakan dihapus' }} · {{ \App\Models\Pakan::formatQuantityForUnit($item->jumlah_pakan, $item->pakan?->satuan ?? '') }}</p>
                                            @endif
                                            @if($item->status === 'Selesai' && $item->updated_at)
                                                <p class="tabular-nums"><span class="font-semibold">Dilaporkan:</span> {{ $item->reported_at_wita?->format('d M Y, H:i') ?? $item->updated_at->format('d M Y, H:i') }} WITA</p>
                                            @endif
                                            @if($item->latitude !== null && $item->longitude !== null)
                                                <a href="https://maps.google.com/?q={{ $item->latitude }},{{ $item->longitude }}" target="_blank" rel="noopener noreferrer" class="inline-flex text-emerald-800 underline">
                                                    Koordinat GPS: {{ number_format((float) $item->latitude, 6, '.', '') }}, {{ number_format((float) $item->longitude, 6, '.', '') }}
                                                </a>
                                            @endif
                                            <x-feeding-report-photos :photos="$item->foto_laporan" :animal-name="$item->satwa?->nama_satwa ?? 'Satwa'" />
                                            <x-feeding-report-document :path="$item->bukti_dokumen" />
                                        </div>
                                    </details>
                                    @if($item->status === 'Pending' && ! $item->hasApprovedLeave())
                                        @if($whatsappLinks[$item->id] ?? false)
                                            <a href="{{ $whatsappLinks[$item->id] }}" target="_blank" rel="noopener noreferrer" class="inline-flex whitespace-nowrap items-center rounded-lg bg-emerald-700 px-2.5 py-1.5 text-[10px] font-bold text-white hover:bg-emerald-800">Kirim WA ke Petugas</a>
                                        @else
                                            <a href="{{ route('admin.petugas.index') }}" class="text-[10px] font-semibold text-amber-800 underline">Atur nomor WA</a>
                                        @endif
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </details>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-xs font-medium text-slate-500 shadow-sm">
                    Tidak ada jadwal yang cocok dengan filter.
                </div>
            @endforelse
        </div>

    </section>
    @endif

    <script>
        const selectionListIds = ['generation-satwa-list', 'generation-petugas-list'];

        function updateSelectionError(list) {
            const error = list.parentElement.querySelector('[data-selection-error]');
            if (error && list.querySelector('input[type="checkbox"]:checked')) {
                error.classList.add('hidden');
            }
        }

        document.addEventListener('click', function (event) {
            const button = event.target.closest('[data-selection-action]');
            if (!button) {
                return;
            }

            const list = document.getElementById(button.dataset.selectionTarget);
            if (!list) {
                return;
            }

            list.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                checkbox.checked = button.dataset.selectionAction === 'all'
                    || (button.dataset.selectionAction === 'reset' && checkbox.dataset.defaultSelected === 'true');
            });
            updateSelectionError(list);
        });

        document.addEventListener('change', function (event) {
            const list = event.target.closest('#generation-satwa-list, #generation-petugas-list');
            if (list) {
                updateSelectionError(list);
            }
        });

        const scheduleForm = document.getElementById('monthly-schedule-form');
        const previewButton = scheduleForm?.querySelector('[data-schedule-preview]');
        const generateButton = scheduleForm?.querySelector('[data-schedule-generate]');
        const previewPanel = document.getElementById('schedule-preview');
        let previewKey = null;
        let previewWillReplace = 0;

        function selectedFormKey() {
            return new URLSearchParams(new FormData(scheduleForm)).toString();
        }

        function clearSchedulePreview() {
            previewKey = null;
            previewWillReplace = 0;
            generateButton.disabled = true;
            generateButton.textContent = 'Tinjau jadwal sebelum menyimpan';
            previewPanel.classList.add('hidden');
        }

        scheduleForm?.addEventListener('change', function () {
            clearSchedulePreview();
        });

        previewButton?.addEventListener('click', async function () {
            for (const listId of selectionListIds) {
                const list = document.getElementById(listId);
                const error = list.parentElement.querySelector('[data-selection-error]');
                if (!list.querySelector('input[type="checkbox"]:checked')) {
                    error.classList.remove('hidden');
                    list.querySelector('input[type="checkbox"]')?.focus();
                    return;
                }
            }

            const selectedSessions = Array.from(scheduleForm.querySelectorAll('input[name="sessions[]"]:checked'))
                .map((input) => input.value);
            if (selectedSessions.length === 0) {
                previewPanel.classList.remove('hidden');
                previewPanel.querySelector('[data-preview-summary]').textContent = 'Pilih setidaknya satu sesi Pagi atau Sore.';
                previewPanel.querySelector('[data-preview-existing]').textContent = '';
                clearSchedulePreview();
                previewPanel.classList.remove('hidden');
                return;
            }

            previewButton.disabled = true;
            previewButton.textContent = 'Menghitung pratinjau…';
            clearSchedulePreview();
            try {
                const response = await fetch(scheduleForm.dataset.previewUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(scheduleForm),
                });
                const result = await response.json();
                if (!response.ok) {
                    const validationMessage = result.message
                        || Object.values(result.errors || {}).flat()[0]
                        || 'Pratinjau jadwal tidak dapat dihitung.';
                    throw new Error(validationMessage);
                }

                const sessionLabel = selectedSessions.join(' & ');
                previewPanel.querySelector('[data-preview-summary]').textContent =
                    `${result.planned} tugas rencana (${result.animals} satwa × ${result.days} hari × sesi ${sessionLabel}). ${result.new_tasks} tugas baru akan ditambahkan.`;
                previewPanel.querySelector('[data-preview-existing]').textContent =
                    `${result.existing} jadwal sudah ada; ${result.matching_existing} berada di sesi terpilih. ${result.replaced} draft bersih akan diganti. ${result.officer_mismatches} pasangan sesi berbeda petugas; ${result.officer_pairs_repairable} dapat disinkronkan, ${result.officer_pairs_protected} perlu pemeriksaan manual karena memiliki laporan/progres aktif.`;
                previewKey = selectedFormKey();
                previewWillReplace = result.replaced;
                generateButton.disabled = false;
                generateButton.textContent = `Konfirmasi & Acak ${result.new_tasks} Jadwal`;
                previewPanel.classList.remove('hidden');
            } catch (error) {
                previewPanel.querySelector('[data-preview-summary]').textContent = error.message;
                previewPanel.querySelector('[data-preview-existing]').textContent = '';
                previewPanel.classList.remove('hidden');
            } finally {
                previewButton.disabled = false;
                previewButton.textContent = 'Perbarui pratinjau';
            }
        });

        scheduleForm?.addEventListener('submit', function (event) {
            if (previewKey === null || previewKey !== selectedFormKey()) {
                event.preventDefault();
                clearSchedulePreview();
                previewPanel.classList.remove('hidden');
                previewPanel.querySelector('[data-preview-summary]').textContent = 'Pratinjau ulang pilihan sebelum menyimpan jadwal.';
                return;
            }

            const confirmation = previewWillReplace > 0
                ? 'Jadwal draft bersih yang berpasangan akan diganti. Laporan dan checkpoint yang sudah tercatat tetap dipertahankan. Lanjutkan?'
                : 'Jadwal sesi terpilih yang sudah ada akan dipertahankan dan tidak dibuat duplikat. Lanjutkan?';
            if (!window.confirm(confirmation)) {
                event.preventDefault();
            }
        });
    </script>

</div>

<x-report-photo-lightbox />

<section id="monthly-report-print" class="hidden">
    <header class="mb-6 border-b-2 border-emerald-800 pb-4">
        <p class="text-sm font-bold uppercase tracking-widest text-emerald-900">BKSDA Sulteng</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Laporan Jadwal Pakan Bulanan</h1>
        <p class="mt-1 text-sm text-slate-600">Periode: {{ $filterBulanLabel }}</p>
        <p class="mt-1 text-sm text-slate-600">
            Total {{ $totalTugas }} tugas · {{ $totalSelesai }} selesai · {{ $totalPending }} belum diberi makan · {{ $totalTidakSelesai }} tidak selesai
        </p>
    </header>

    <table class="print-report-table text-xs">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Satwa</th>
                <th>Petugas</th>
                <th>Status pakan</th>
                <th>Catatan</th>
                <th>Bukti foto</th>
            </tr>
        </thead>
        <tbody>
            @forelse($jadwalCetak as $item)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($item->tanggal_tugas)->format('d/m/Y') }}</td>
                    <td>{{ $item->satwa?->nama_satwa ?? 'Tidak diketahui' }}</td>
                    <td>{{ $item->user?->name ?? $item->petugas }}</td>
                    <td>{{ $item->display_status }}@if($item->display_status === 'Selesai') (Sudah Diberi Makan)@endif</td>
                    <td>{{ $item->catatan_petugas ?: '-' }}</td>
                    <td>
                        @if($item->bukti_foto)
                            <a href="{{ asset('storage/' . $item->bukti_foto) }}">{{ basename($item->bukti_foto) }}</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Tidak ada jadwal pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection