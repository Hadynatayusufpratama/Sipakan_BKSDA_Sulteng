@extends('layouts.app')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-sm">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 shadow-sm">
            <p class="font-bold">Perubahan stok belum dapat disimpan:</p>
            <ul class="mt-1 list-disc space-y-1 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <header class="rounded-3xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-green-950 p-5 text-white shadow-lg">
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Pengelolaan persediaan</p>
        <h1 class="mt-1 text-xl font-extrabold tracking-tight">Pengelolaan Pakan</h1>
        <p class="mt-1 text-xs leading-5 text-emerald-100/80">Stok berkurang otomatis setelah Petugas mencatat jenis dan jumlah pakan pada laporan tugas.</p>
    </header>

    @php
        $pakanTabs = [
            'persediaan-baru' => 'Persediaan Baru',
            'daftar-persediaan' => 'Daftar Persediaan',
            'laporan-bulanan' => 'Laporan Bulanan',
            'aktivitas-persediaan' => 'Aktivitas Persediaan',
        ];
    @endphp
    <nav aria-label="Menu pengelolaan pakan" class="grid grid-cols-2 gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm">
        @foreach($pakanTabs as $tabKey => $tabLabel)
            <a href="{{ route('admin.pakan.index', ['tab' => $tabKey, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                @if($tab === $tabKey) aria-current="page" @endif
                class="inline-flex min-h-11 items-center justify-center rounded-xl px-3 py-2.5 text-center text-[10px] font-semibold transition focus:outline-none focus:ring-2 focus:ring-emerald-600/30 sm:text-xs {{ $tab === $tabKey ? 'bg-emerald-800 text-white shadow-sm' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900' }}">
                {{ $tabLabel }}
            </a>
        @endforeach
    </nav>

    @if($tab === 'daftar-persediaan')
    <section aria-labelledby="low-stock-heading" class="space-y-3 rounded-2xl border {{ $pakansKritis->isNotEmpty() ? 'border-rose-200 bg-rose-50' : ($pakansMenipis->isNotEmpty() ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50') }} p-4 shadow-sm">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] {{ $pakansKritis->isNotEmpty() ? 'text-rose-800' : ($pakansMenipis->isNotEmpty() ? 'text-amber-800' : 'text-emerald-800') }}">Peringatan pengadaan</p>
            <h2 id="low-stock-heading" class="mt-1 text-sm font-bold {{ $pakansKritis->isNotEmpty() ? 'text-rose-950' : ($pakansMenipis->isNotEmpty() ? 'text-amber-950' : 'text-emerald-950') }}">
                @if($pakansKritis->isNotEmpty())
                    {{ $pakansKritis->count() }} jenis pakan kritis · {{ $pakansMenipis->count() }} menipis
                @elseif($pakansMenipis->isNotEmpty())
                    {{ $pakansMenipis->count() }} jenis pakan perlu dibeli
                @else
                    Tidak ada stok pakan yang menipis
                @endif
            </h2>
        </div>
        @forelse($pakansKritis->concat($pakansMenipis) as $pakan)
            <div class="flex flex-col justify-between gap-2 rounded-xl border {{ $pakan->stockStatus() === 'kritis' ? 'border-rose-200' : 'border-amber-200' }} bg-white px-3 py-3">
                <p class="text-xs text-slate-700">
                    <span class="font-bold">{{ $pakan->nama_pakan }}</span>
                    · sisa <span class="tabular-nums">{{ $pakan->formatQuantity($pakan->jumlah_stok) }}</span>
                    · batas minimum <span class="tabular-nums">{{ $pakan->formatQuantity($pakan->batas_minimum) }}</span>
                </p>
                <span class="inline-flex w-fit rounded-full px-2.5 py-1 text-[10px] font-bold {{ $pakan->stockStatus() === 'kritis' ? 'bg-rose-100 text-rose-900' : 'bg-amber-100 text-amber-900' }}">
                    {{ $pakan->stockStatus() === 'kritis' ? 'Kritis · restock segera' : 'Menipis · Perlu dibeli / hubungi pengadaan' }}
                </span>
            </div>
        @empty
            <p class="text-xs text-emerald-800">Semua stok berada di atas batas minimum.</p>
        @endforelse
    </section>
    @endif

    @if($tab === 'persediaan-baru')
    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-3">
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Persediaan baru</p>
            <h2 class="mt-1 text-sm font-bold text-slate-900">Tambah jenis pakan</h2>
        </div>
        <form action="{{ route('admin.pakan.store') }}" method="POST" class="grid gap-3">
            @csrf
            <div>
                <label for="nama-pakan" class="mb-1 block text-xs font-semibold text-slate-700">Nama pakan</label>
                <input id="nama-pakan" name="nama_pakan" value="{{ old('nama_pakan') }}" required maxlength="255" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
            </div>
            <div>
                <label for="satuan-pakan" class="mb-1 block text-xs font-semibold text-slate-700">Satuan dasar</label>
                <input id="satuan-pakan" name="satuan" value="{{ old('satuan') }}" placeholder="kg, buah, ikat, tongkol" pattern="[A-Za-z]+" title="Masukkan satu satuan dasar, tanpa angka atau ukuran kemasan." required maxlength="50" aria-describedby="satuan-pakan-hint" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
                <p id="satuan-pakan-hint" class="mt-1 text-[10px] leading-4 text-slate-500">Contoh: kg, ikat, tongkol, buah, karung, atau butir. Pisang dicatat per buah; jika memasukkan stok pisang lama per sisir, sistem mengonversi 1 sisir menjadi 10 buah.</p>
            </div>
            <div>
                <label for="jumlah-stok" class="mb-1 block text-xs font-semibold text-slate-700">Stok awal</label>
                <input id="jumlah-stok" type="number" name="jumlah_stok" value="{{ old('jumlah_stok', '0') }}" min="0" step="0.01" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
            </div>
            <div>
                <label for="batas-minimum" class="mb-1 block text-xs font-semibold text-slate-700">Batas minimum</label>
                <input id="batas-minimum" type="number" name="batas_minimum" value="{{ old('batas_minimum', '1') }}" min="0" step="0.01" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
            </div>
            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-emerald-800 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-900 focus:outline-none focus:ring-4 focus:ring-emerald-600/20">Simpan jenis pakan</button>
        </form>
        <p class="mt-3 text-[10px] leading-4 text-slate-500">Gunakan satu satuan dasar saja; angka stok dan batas minimum akan mengikuti satuan tersebut.</p>
    </section>
    @endif

    @if($tab === 'daftar-persediaan')
    <section class="space-y-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Daftar persediaan</p>
            <h2 class="mt-1 text-sm font-bold text-slate-900">Stok pakan saat ini</h2>
        </div>
        @forelse($pakans as $pakan)
            <article class="space-y-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="truncate text-sm font-bold text-slate-900">{{ $pakan->nama_pakan }}</h3>
                        <p class="mt-1 text-xs text-slate-600">Sisa stok: <span class="font-bold tabular-nums">{{ $pakan->formatQuantity($pakan->jumlah_stok) }}</span></p>
                        <p class="mt-0.5 text-[10px] text-slate-500">Batas minimum: <span class="tabular-nums">{{ $pakan->formatQuantity($pakan->batas_minimum) }}</span></p>
                        <p class="mt-1 text-[10px] font-semibold tabular-nums {{ $pakan->stockStatus() === 'kritis' ? 'text-rose-800' : ($pakan->isLowStock() || ($pakan->rata_rata > 0 && $pakan->stok_sisa_hari <= 3) ? 'text-amber-800' : 'text-slate-600') }}">
                            @if($pakan->stockStatus() === 'kritis')
                                Stok kritis · restock segera
                            @elseif($pakan->isLowStock() || ($pakan->rata_rata > 0 && $pakan->stok_sisa_hari <= 3))
                                Segera Restock
                            @elseif($pakan->rata_rata > 0)
                                Stok cukup ±{{ number_format($pakan->stok_sisa_hari, 1, ',', '.') }} hari lagi
                            @else
                                Belum ada konsumsi
                            @endif
                        </p>
                    </div>
                    <span class="inline-flex min-h-7 shrink-0 items-center rounded-full px-3 py-1 text-[10px] font-semibold {{ $pakan->stockStatus() === 'kritis' ? 'bg-rose-100 text-rose-900' : ($pakan->stockStatus() === 'menipis' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800') }}">
                        {{ $pakan->stockStatus() === 'kritis' ? 'Stok kritis' : ($pakan->stockStatus() === 'menipis' ? 'Stok menipis' : 'Stok aman') }}
                    </span>
                </div>

                <form action="{{ route('admin.pakan.update', $pakan) }}" method="POST" class="grid gap-2 border-t border-slate-100 pt-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="nama-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-slate-600">Nama</label>
                        <input id="nama-{{ $pakan->id }}" name="nama_pakan" value="{{ $pakan->nama_pakan }}" required maxlength="255" class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10">
                    </div>
                    <div>
                        <label for="satuan-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-slate-600">Satuan dasar</label>
                        <input id="satuan-{{ $pakan->id }}" name="satuan" value="{{ $pakan->satuan }}" pattern="[A-Za-z]+" title="Masukkan satu satuan dasar, tanpa angka atau ukuran kemasan." required maxlength="50" class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10">
                        <p class="mt-1 text-[9px] leading-4 text-slate-500">Gunakan satuan dasar tanpa angka, misalnya kg atau buah. Stok pisang selalu disimpan per buah.</p>
                    </div>
                    <div>
                        <label for="minimum-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-slate-600">Batas minimum</label>
                        <input id="minimum-{{ $pakan->id }}" type="number" name="batas_minimum" value="{{ $pakan->batas_minimum }}" min="0" step="0.01" required class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10">
                    </div>
                    <button type="submit" class="min-h-11 w-full rounded-xl border border-emerald-800 px-3 py-2 text-[10px] font-semibold text-emerald-900 transition hover:bg-emerald-50">Simpan detail &amp; batas minimum</button>
                </form>

                <form action="{{ route('admin.pakan.restock', $pakan) }}" method="POST" class="flex flex-col gap-2 rounded-xl bg-slate-50 p-3">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <label for="restock-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-slate-700">Tambah stok setelah pembelian ({{ $pakan->satuan }})</label>
                        <input id="restock-{{ $pakan->id }}" type="number" name="jumlah_masuk" min="0.01" step="0.01" required class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10">
                    </div>
                    <div>
                        <label for="restock-source-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-slate-700">Sumber / pengadaan</label>
                        <input id="restock-source-{{ $pakan->id }}" name="sumber" maxlength="120" placeholder="Contoh: Pembelian, donasi" class="min-h-10 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800">
                    </div>
                    <div>
                        <label for="restock-note-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-slate-700">Catatan</label>
                        <input id="restock-note-{{ $pakan->id }}" name="catatan" maxlength="1000" class="min-h-10 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800">
                    </div>
                    <button type="submit" class="min-h-11 w-full rounded-xl bg-emerald-800 px-4 py-2.5 text-[10px] font-semibold text-white transition hover:bg-emerald-900">Catat restock</button>
                </form>

                <form action="{{ route('admin.pakan.keluar', $pakan) }}" method="POST" class="flex flex-col gap-2 rounded-xl border border-rose-100 bg-rose-50/60 p-3">
                    @csrf
                    <div>
                        <label for="stock-out-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-rose-900">Pengeluaran / penyesuaian ({{ $pakan->satuan }})</label>
                        <input id="stock-out-{{ $pakan->id }}" type="number" name="jumlah_keluar" min="0.01" step="0.01" required class="min-h-11 w-full rounded-xl border border-rose-200 bg-white px-3 py-2.5 text-xs text-slate-800 outline-none focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10">
                    </div>
                    <div>
                        <label for="stock-out-reason-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-rose-900">Alasan wajib</label>
                        <input id="stock-out-reason-{{ $pakan->id }}" name="alasan" maxlength="1000" required placeholder="Contoh: koreksi stok fisik" class="min-h-10 w-full rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs text-slate-800">
                    </div>
                    <button type="submit" class="min-h-11 w-full rounded-xl border border-rose-300 bg-white px-4 py-2.5 text-[10px] font-semibold text-rose-800 transition hover:bg-rose-100">Catat pengeluaran stok</button>
                </form>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-xs text-slate-500">Belum ada stok pakan. Tambahkan jenis pakan di atas.</div>
        @endforelse
    </section>
    @endif

    @if($tab === 'laporan-bulanan')
    <section id="monthly-feed-report" aria-labelledby="monthly-feed-report-heading" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-col justify-between gap-3">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Laporan bulanan</p>
                <h2 id="monthly-feed-report-heading" class="mt-1 text-sm font-bold text-slate-900">Laporan Penggunaan Pakan Bulanan</h2>
                <p class="mt-1 text-xs font-semibold text-slate-600">Rekap Penggunaan Pakan · {{ $periode->locale('id')->translatedFormat('F Y') }}</p>
            </div>
            <div class="no-print flex flex-wrap gap-2">
                <form action="{{ route('admin.pakan.index') }}" method="GET" class="flex flex-wrap items-end gap-2">
                    <input type="hidden" name="tab" value="laporan-bulanan">
                    <div>
                        <label for="filter-bulan" class="mb-1 block text-[10px] font-semibold text-slate-600">Bulan</label>
                        <select id="filter-bulan" name="bulan" class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800 outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10">
                            @foreach($namaBulan as $nomorBulan => $labelBulan)
                                <option value="{{ $nomorBulan }}" @selected($bulan === $nomorBulan)>{{ $labelBulan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filter-tahun" class="mb-1 block text-[10px] font-semibold text-slate-600">Tahun</label>
                        <select id="filter-tahun" name="tahun" class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800 outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10">
                            @foreach($tahunLaporan as $pilihanTahun)
                                <option value="{{ $pilihanTahun }}" @selected($tahun === $pilihanTahun)>{{ $pilihanTahun }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="min-h-10 rounded-xl bg-emerald-800 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">Tampilkan</button>
                </form>
                <a href="{{ route('admin.pakan.export.pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-700 px-3 py-2 text-xs font-bold text-white transition hover:bg-rose-800 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M5 2.5A1.5 1.5 0 0 1 6.5 1h5.879a1.5 1.5 0 0 1 1.06.44l2.121 2.12A1.5 1.5 0 0 1 16 4.622V17.5a1.5 1.5 0 0 1-1.5 1.5h-8A1.5 1.5 0 0 1 5 17.5v-15ZM12 2.5V5h2.5L12 2.5Zm-5 7a.75.75 0 0 0 0 1.5h1.25v.75H7a.75.75 0 0 0 0 1.5h1.25v1.5a.75.75 0 0 0 1.5 0v-1.5H11a.75.75 0 0 0 0-1.5H9.75V11H11a.75.75 0 0 0 0-1.5H9.75v-.75a.75.75 0 0 0-1.5 0v.75H7Z"/>
                    </svg>
                    Download PDF
                </a>
                <a href="{{ route('admin.pakan.export.excel', ['bulan' => $bulan, 'tahun' => $tahun]) }}" title="Mengunduh CSV yang kompatibel dengan Microsoft Excel" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-800 px-3 py-2 text-xs font-bold text-white transition hover:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M3 2.5A1.5 1.5 0 0 1 4.5 1h11A1.5 1.5 0 0 1 17 2.5v15a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 3 17.5v-15Zm2.75 4a.75.75 0 0 0-1.3.75l1.57 2.75-1.57 2.75a.75.75 0 0 0 1.3.75l1.13-1.98 1.13 1.98a.75.75 0 0 0 1.3-.75l-1.57-2.75 1.57-2.75a.75.75 0 1 0-1.3-.75L6.88 8.48 5.75 6.5Zm6.5.25a.75.75 0 0 0 0 1.5h2a.75.75 0 0 0 0-1.5h-2Zm0 3a.75.75 0 0 0 0 1.5h2a.75.75 0 0 0 0-1.5h-2Z"/>
                    </svg>
                    Download Excel <span class="font-medium opacity-80">(CSV)</span>
                </a>
            </div>
        </div>

        <p class="text-[10px] text-slate-500">Rata-rata dihitung dari {{ $labelRataRata }} pada periode terpilih.</p>

        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="min-w-[780px] w-full divide-y divide-slate-200 text-left text-xs tabular-nums">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="px-3 py-3">Nama Pakan</th>
                        <th scope="col" class="px-3 py-3">Total Penggunaan</th>
                        <th scope="col" class="px-3 py-3">Rata-rata / Hari</th>
                        <th scope="col" class="px-3 py-3">Stok Saat Ini &amp; Status</th>
                        <th scope="col" class="px-3 py-3">Penggunaan per Satwa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($laporanPenggunaanPakan as $baris)
                        <tr>
                            <th scope="row" class="px-3 py-3 align-top font-bold text-slate-900">{{ $baris['nama'] }}</th>
                            <td class="whitespace-nowrap px-3 py-3 align-top font-semibold">
                                {{ \App\Models\Pakan::formatQuantityForUnit($baris['jumlah'], $baris['satuan']) }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 align-top">
                                {{ \App\Models\Pakan::formatQuantityForUnit($baris['rata_rata'], $baris['satuan']) }} / hari
                            </td>
                            <td class="px-3 py-3 align-top">
                                @if($baris['terdaftar'])
                                    <p class="whitespace-nowrap font-semibold">Sisa {{ \App\Models\Pakan::formatQuantityForUnit($baris['stok'], $baris['satuan']) }}</p>
                                    <span class="mt-1 inline-flex rounded-full px-2 py-1 text-[9px] font-bold {{ $baris['status'] === 'Stok kritis' ? 'bg-rose-100 text-rose-900' : ($baris['status'] === 'Stok menipis' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800') }}">{{ $baris['status'] }}</span>
                                    <p class="mt-1 whitespace-nowrap text-[10px] font-semibold {{ $baris['status'] === 'Stok kritis' ? 'text-rose-800' : ($baris['status'] === 'Stok menipis' || ($baris['rata_rata'] > 0 && $baris['stok_sisa_hari'] <= 3) ? 'text-amber-800' : 'text-slate-600') }}">
                                        @if($baris['status'] === 'Stok kritis')
                                            Stok kritis · restock segera
                                        @elseif($baris['status'] === 'Stok menipis' || ($baris['rata_rata'] > 0 && $baris['stok_sisa_hari'] <= 3))
                                            Segera Restock
                                        @elseif($baris['rata_rata'] > 0)
                                            Stok cukup ±{{ number_format($baris['stok_sisa_hari'], 1, ',', '.') }} hari lagi
                                        @else
                                            Belum ada konsumsi
                                        @endif
                                    </p>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2 py-1 text-[9px] font-bold text-slate-600">{{ $baris['status'] }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 align-top">
                                <details>
                                    <summary class="w-fit cursor-pointer text-[10px] font-semibold text-emerald-800 underline decoration-emerald-300 underline-offset-2">
                                        Lihat rincian ({{ $baris['rincian']->count() }} satwa)
                                    </summary>
                                    <div class="print-details-content mt-2 space-y-1">
                                        @forelse($baris['rincian'] as $lokasi)
                                            <div class="flex min-w-[180px] items-start justify-between gap-3 rounded-lg bg-slate-50 px-2 py-1.5">
                                                <span class="min-w-0 break-words">{{ $lokasi['satwa'] }}</span>
                                                <span class="shrink-0 font-semibold">{{ \App\Models\Pakan::formatQuantityForUnit($lokasi['jumlah'], $baris['satuan']) }}</span>
                                            </div>
                                        @empty
                                            <p class="text-[10px] text-slate-500">Belum ada penggunaan pada periode ini.</p>
                                        @endforelse
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-8 text-center text-xs text-slate-500">Belum ada jenis pakan atau catatan penggunaan untuk ditampilkan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </section>
    @endif

    @if($tab === 'aktivitas-persediaan')
    <section aria-labelledby="stock-history-heading" class="space-y-3">
        <div class="flex flex-col justify-between gap-3">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Aktivitas persediaan</p>
                <h2 id="stock-history-heading" class="mt-1 text-sm font-bold text-slate-900">Riwayat Persediaan · {{ $periode->locale('id')->translatedFormat('F Y') }}</h2>
                <p class="mt-1 text-[10px] text-slate-500">Catatan pengurangan saat pemberian pakan dan penambahan saat restock.</p>
            </div>
            <form action="{{ route('admin.pakan.index') }}" method="GET" class="flex flex-wrap items-end gap-2 rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <input type="hidden" name="tab" value="aktivitas-persediaan">
                <div>
                    <label for="activity-month" class="mb-1 block text-[10px] font-semibold text-slate-600">Bulan</label>
                    <select id="activity-month" name="bulan" class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800 outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10">
                        @foreach($namaBulan as $nomorBulan => $labelBulan)
                            <option value="{{ $nomorBulan }}" @selected($bulan === $nomorBulan)>{{ $labelBulan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="activity-year" class="mb-1 block text-[10px] font-semibold text-slate-600">Tahun</label>
                    <select id="activity-year" name="tahun" class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800 outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10">
                        @foreach($tahunLaporan as $pilihanTahun)
                            <option value="{{ $pilihanTahun }}" @selected($tahun === $pilihanTahun)>{{ $pilihanTahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="activity-feed" class="mb-1 block text-[10px] font-semibold text-slate-600">Jenis pakan</label>
                    <select id="activity-feed" name="filter_pakan_id" class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800">
                        <option value="">Semua pakan</option>
                        @foreach($pakans as $pakan)
                            <option value="{{ $pakan->id }}" @selected((string) request('filter_pakan_id') === (string) $pakan->id)>{{ $pakan->nama_pakan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="activity-direction" class="mb-1 block text-[10px] font-semibold text-slate-600">Mutasi</label>
                    <select id="activity-direction" name="filter_mutasi" class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800">
                        <option value="">Masuk &amp; keluar</option>
                        <option value="masuk" @selected(request('filter_mutasi') === 'masuk')>Masuk</option>
                        <option value="keluar" @selected(request('filter_mutasi') === 'keluar')>Keluar</option>
                    </select>
                </div>
                <div>
                    <label for="activity-from" class="mb-1 block text-[10px] font-semibold text-slate-600">Dari tanggal</label>
                    <input id="activity-from" type="date" name="filter_dari" value="{{ request('filter_dari') }}" class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800">
                </div>
                <div>
                    <label for="activity-until" class="mb-1 block text-[10px] font-semibold text-slate-600">Sampai tanggal</label>
                    <input id="activity-until" type="date" name="filter_sampai" value="{{ request('filter_sampai') }}" class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-800">
                </div>
                <button type="submit" class="rounded-lg bg-emerald-800 px-3 py-2 text-xs font-bold text-white transition hover:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">Tampilkan</button>
            </form>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-[900px] w-full divide-y divide-slate-200 text-left text-xs tabular-nums">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="px-3 py-3">Tanggal &amp; Waktu</th>
                        <th scope="col" class="px-3 py-3">Jenis</th>
                        <th scope="col" class="px-3 py-3">Tugas</th>
                        <th scope="col" class="px-3 py-3">Nama Pakan</th>
                        <th scope="col" class="px-3 py-3">Perubahan Stok</th>
                        <th scope="col" class="px-3 py-3">Petugas</th>
                        <th scope="col" class="px-3 py-3">Satwa</th>
                        <th scope="col" class="px-3 py-3">Sumber / catatan</th>
                        <th scope="col" class="px-3 py-3">Sisa Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($pakanLogs as $log)
                        <tr>
                            <td class="whitespace-nowrap px-3 py-3">
                                <time datetime="{{ $log->created_at->toIso8601String() }}" class="tabular-nums">{{ $log->created_at->copy()->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</time>
                            </td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full px-2 py-1 text-[9px] font-bold {{ $log->jenis_transaksi === 'penambahan' ? 'bg-emerald-100 text-emerald-900' : ($log->jenis_transaksi === 'penyesuaian' ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-800') }}">
                                    {{ $log->jenis_transaksi === 'penambahan' ? 'Masuk · Penambahan' : ($log->jenis_transaksi === 'penyesuaian' ? 'Keluar · Penyesuaian' : 'Keluar · Pengurangan pakan') }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">
                                @if($log->jadwal_pakan_id)
                                    Tugas #{{ $log->jadwal_pakan_id }}@if($log->sesi ?? $log->jadwalPakan?->sesi) · {{ $log->sesi ?? $log->jadwalPakan?->sesi }}@endif
                                @elseif($log->jenis_transaksi === 'penambahan')
                                    Restock
                                @elseif($log->jenis_transaksi === 'penyesuaian')
                                    Penyesuaian stok
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-3 py-3 font-semibold">{{ $log->nama_pakan }}</td>
                            <td class="whitespace-nowrap px-3 py-3 font-semibold {{ $log->jenis_transaksi === 'penambahan' ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $log->jenis_transaksi === 'penambahan' ? '+' : '-' }}{{ \App\Models\Pakan::formatQuantityForUnit($log->jenis_transaksi === 'penambahan' ? $log->jumlah_masuk : $log->jumlah_berkurang, $log->satuan) }}
                            </td>
                            <td class="px-3 py-3">{{ $log->nama_petugas }}</td>
                            <td class="px-3 py-3">
                                @if($log->jenis_transaksi === 'penambahan')
                                    -
                                @else
                                    <span class="font-medium">{{ $log->nama_satwa ?: '-' }}</span>
                                @endif
                            </td>
                            <td class="max-w-56 px-3 py-3">
                                <span class="font-semibold">{{ $log->sumber ?: '-' }}</span>
                                @if($log->verified_at)
                                    <span class="mt-1 block text-[9px] font-semibold text-emerald-800">Terverifikasi</span>
                                @endif
                                @if($log->catatan)
                                    <p class="mt-1 whitespace-normal text-[10px] leading-4 text-slate-500">{{ $log->catatan }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 font-semibold">{{ \App\Models\Pakan::formatQuantityForUnit($log->sisa_stok_setelah, $log->satuan) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-3 py-8 text-center text-xs text-slate-500">Belum ada aktivitas persediaan untuk {{ $periode->locale('id')->translatedFormat('F Y') }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pakanLogs->hasPages())
            <div class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                {{ $pakanLogs->onEachSide(1)->links() }}
            </div>
        @endif
    </section>
    @endif
</div>
@endsection
