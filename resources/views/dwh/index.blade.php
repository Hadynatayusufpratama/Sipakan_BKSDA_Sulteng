@extends('layouts.app')

@section('content')
<div class="space-y-7">
    <header class="space-y-4 rounded-3xl border border-emerald-950/10 bg-gradient-to-br from-slate-950 via-emerald-950 to-emerald-900 p-6 text-white shadow-lg">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Pelaporan &amp; analitik</p>
            <h1 class="mt-1 text-xl font-extrabold tracking-tight">Analitik Operasional SIPAKAN</h1>
            <p class="mt-1 text-xs leading-5 text-emerald-100/75">Ringkasan tugas, beban petugas, dan persediaan pakan dari data sistem.</p>
        </div>

        <form action="{{ route('dwh.index') }}" method="GET" class="flex items-end gap-2">
            <div class="min-w-0 flex-1">
                <label for="filter-bulan" class="mb-1 block text-[10px] font-semibold text-emerald-100">Periode laporan</label>
                <input id="filter-bulan" type="month" name="filter_bulan" value="{{ $filterBulan }}" class="min-h-11 w-full rounded-xl border border-white/20 bg-white px-3 py-2.5 text-xs font-semibold tabular-nums text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-300">
            </div>
            <button type="submit" class="min-h-11 shrink-0 rounded-xl bg-emerald-400 px-4 py-2.5 text-xs font-semibold text-emerald-950 transition hover:bg-emerald-300 focus:outline-none focus:ring-2 focus:ring-white">Tampilkan</button>
        </form>

        <p class="text-[10px] font-medium text-emerald-100/80">
            {{ $totalSatwa }} satwa <span class="px-1">·</span> {{ $activePetugas }} Petugas aktif dan terverifikasi
        </p>
    </header>

    <section aria-labelledby="feeding-summary-heading" class="space-y-3">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 id="feeding-summary-heading" class="text-sm font-bold text-slate-900">Ringkasan pemberian pakan</h2>
                <p class="mt-1 text-[10px] text-slate-500">{{ $filterBulanLabel }}</p>
            </div>
            <div class="shrink-0 text-right">
                <p class="text-lg font-black tabular-nums text-emerald-800">{{ $persentaseKepatuhan }}%</p>
                <p class="text-[9px] font-semibold text-slate-500">{{ $jadwalSelesai }} / {{ $totalJadwal }} tugas selesai</p>
            </div>
        </div>

        <div class="h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="Persentase tugas selesai" aria-valuenow="{{ $persentaseKepatuhan }}" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $persentaseKepatuhan }}%"></div>
        </div>

        <div class="space-y-3">
            <article class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm">
                <p class="text-[10px] font-semibold text-slate-500">Total jadwal</p>
                <p class="mt-1 text-2xl font-black tabular-nums text-slate-900">{{ $totalJadwal }}</p>
            </article>
            <article class="rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5 shadow-sm">
                <p class="text-[10px] font-semibold text-emerald-800">Selesai</p>
                <p class="mt-1 text-2xl font-black tabular-nums text-emerald-950">{{ $jadwalSelesai }}</p>
            </article>
            <article class="rounded-2xl border border-amber-200 bg-amber-50 p-3.5 shadow-sm">
                <p class="text-[10px] font-semibold text-amber-900">Belum Diberi Makan</p>
                <p class="mt-1 text-2xl font-black tabular-nums text-amber-950">{{ $jadwalPending }}</p>
            </article>
            <article class="rounded-2xl border border-rose-200 bg-rose-50 p-3.5 shadow-sm">
                <p class="text-[10px] font-semibold text-rose-900">Tidak Selesai</p>
                <p class="mt-1 text-2xl font-black tabular-nums text-rose-950">{{ $jadwalTidakSelesai }}</p>
            </article>
        </div>
    </section>

    <section aria-labelledby="officer-workload-heading" class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 id="officer-workload-heading" class="text-sm font-bold text-slate-900">Beban tugas per Petugas</h2>
                <p class="mt-1 text-[10px] text-slate-500">Tugas ditugaskan dan diselesaikan pada {{ $filterBulanLabel }}.</p>
            </div>
            <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-900">{{ $activePetugas }} aktif</span>
        </div>

        <div class="space-y-2">
            @forelse($workload as $petugas)
                <article class="rounded-xl border border-slate-100 bg-slate-50 px-3 py-2.5">
                    <div class="flex items-center justify-between gap-3">
                        <p class="min-w-0 break-words text-xs font-bold text-slate-800">{{ $petugas['name'] }}</p>
                        <span class="shrink-0 text-[10px] font-bold tabular-nums text-emerald-800">{{ $petugas['completion_rate'] }}%</span>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between gap-2 text-[10px] text-slate-500">
                        <span>{{ $petugas['completed'] }} selesai dari {{ $petugas['assigned'] }} tugas</span>
                        <span>{{ $petugas['assigned'] }} ditugaskan</span>
                    </div>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="Penyelesaian tugas {{ $petugas['name'] }}" aria-valuenow="{{ $petugas['completion_rate'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $petugas['completion_rate'] }}%"></div>
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 px-3 py-5 text-center text-xs text-slate-500">Belum ada Petugas aktif dan terverifikasi.</p>
            @endforelse
        </div>
    </section>

    <section aria-labelledby="officer-compliance-heading" class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <div>
            <h2 id="officer-compliance-heading" class="text-sm font-bold text-slate-900">Leaderboard &amp; Skor Kepatuhan Petugas</h2>
            <p class="mt-1 text-[10px] leading-4 text-slate-500">
                {{ $filterBulanLabel }} · Skor dan persentase sesi membandingkan tugas tepat waktu dengan tugas yang sudah jatuh tempo.
            </p>
        </div>

        <div class="space-y-2">
            @forelse($complianceLeaderboard as $index => $petugas)
                <article class="rounded-xl border {{ $index === 0 ? 'border-emerald-200 bg-emerald-50/60' : 'border-slate-100 bg-slate-50' }} p-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-2.5">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $index === 0 ? 'bg-emerald-800 text-white' : 'bg-white text-slate-600' }} text-[10px] font-black shadow-sm">
                                {{ $index + 1 }}
                            </span>
                            <div class="min-w-0">
                                <h3 class="break-words text-xs font-bold text-slate-900">{{ $petugas['name'] }}</h3>
                                <p class="mt-1 text-[10px] text-slate-500">{{ $petugas['completion_rate'] }}% penyelesaian · {{ $petugas['assigned'] }} ditugaskan · {{ $petugas['completed'] }} selesai · {{ $petugas['missed'] }} terlewat</p>
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-lg font-black leading-none tabular-nums text-emerald-900">{{ $petugas['compliance_score'] }}%</p>
                            <p class="mt-1 text-[9px] font-semibold uppercase tracking-wide text-emerald-800">Skor</p>
                        </div>
                    </div>

                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="Skor kepatuhan {{ $petugas['name'] }}" aria-valuenow="{{ $petugas['compliance_score'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $petugas['compliance_score'] }}%"></div>
                    </div>

                    <div class="mt-3 space-y-2">
                        @foreach($petugas['sessions'] as $sessionName => $sessionStats)
                            <div class="rounded-lg border border-white bg-white/80 px-2.5 py-2">
                                <div class="flex items-center justify-between gap-2">
                                    <x-session-badge :session="$sessionName">Sesi {{ $sessionName }} · ≤{{ \App\Models\JadwalPakan::SESSIONS[$sessionName]['deadline'] }} WITA</x-session-badge>
                                    <p class="text-xs font-black tabular-nums text-emerald-800">{{ $sessionStats['punctuality_rate'] === null ? '—' : $sessionStats['punctuality_rate'].'%' }}</p>
                                </div>
                                <p class="mt-1 text-[9px] leading-4 text-slate-500">
                                    {{ $sessionStats['assigned'] }} tugas · {{ $sessionStats['completed'] }} selesai · {{ $sessionStats['missed'] }} terlewat
                                </p>
                            </div>
                        @endforeach
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 px-3 py-5 text-center text-xs text-slate-500">Belum ada Petugas aktif dan terverifikasi.</p>
            @endforelse
        </div>
    </section>

    <section aria-labelledby="feed-analytics-heading" class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 id="feed-analytics-heading" class="text-sm font-bold text-slate-900">Pemakaian &amp; stok pakan</h2>
                <p class="mt-1 text-[10px] text-slate-500">Pemakaian pada {{ $filterBulanLabel }} · stok dibandingkan dengan batas minimum.</p>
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
                <article class="rounded-xl border px-3 py-2.5 {{ $pakan->stockStatus() === 'kritis' ? 'border-rose-200 bg-rose-50/80' : ($stokMenipis ? 'border-amber-200 bg-amber-50/80' : 'border-slate-200 bg-slate-50/70') }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="break-words text-xs font-bold text-slate-900">{{ \Illuminate\Support\Str::ucfirst($pakan->nama_pakan) }}</h3>
                            <p class="mt-1 text-[10px] tabular-nums text-slate-600">Stok {{ $pakan->formatQuantity($pakan->jumlah_stok) }} <span class="px-1">·</span> Minimum {{ $pakan->formatQuantity($pakan->batas_minimum) }}</p>
                            <p class="mt-0.5 text-[10px] text-slate-500">Terpakai bulan ini: {{ \App\Models\Pakan::formatQuantityForUnit($pemakaianPakan->get($pakan->id, 0), $pakan->satuan) }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-1 text-[9px] font-bold {{ $pakan->stockStatus() === 'kritis' ? 'bg-rose-100 text-rose-900' : ($stokMenipis ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800') }}">
                            {{ $pakan->stockStatus() === 'kritis' ? 'Stok Kritis' : ($stokMenipis ? 'Stok Menipis' : 'Stok Aman') }}
                        </span>
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 px-3 py-5 text-center text-xs text-slate-500">Belum ada data pakan.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
