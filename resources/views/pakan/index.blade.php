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
        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-300">Pengelolaan persediaan</p>
        <h1 class="mt-1 text-lg font-bold">Monitoring stok pakan</h1>
        <p class="mt-1 text-xs leading-5 text-emerald-100/80">Stok berkurang otomatis setelah Petugas mencatat jenis dan jumlah pakan pada laporan tugas.</p>
    </header>

    <section aria-labelledby="low-stock-heading" class="space-y-3 rounded-2xl border {{ $pakansMenipis->isNotEmpty() ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50' }} p-4 shadow-sm">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] {{ $pakansMenipis->isNotEmpty() ? 'text-amber-800' : 'text-emerald-800' }}">Peringatan pengadaan</p>
            <h2 id="low-stock-heading" class="mt-1 text-sm font-bold {{ $pakansMenipis->isNotEmpty() ? 'text-amber-950' : 'text-emerald-950' }}">
                {{ $pakansMenipis->isNotEmpty() ? $pakansMenipis->count() . ' jenis pakan perlu dibeli' : 'Tidak ada stok pakan yang menipis' }}
            </h2>
        </div>
        @forelse($pakansMenipis as $pakan)
            <div class="flex flex-col justify-between gap-2 rounded-xl border border-amber-200 bg-white px-3 py-3 sm:flex-row sm:items-center">
                <p class="text-xs text-slate-700">
                    <span class="font-bold">{{ $pakan->nama_pakan }}</span>
                    · sisa {{ $pakan->jumlah_stok }} {{ $pakan->satuan }}
                    · batas minimum {{ $pakan->batas_minimum }} {{ $pakan->satuan }}
                </p>
                <span class="inline-flex w-fit rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-900">Perlu dibeli / hubungi pengadaan</span>
            </div>
        @empty
            <p class="text-xs text-emerald-800">Semua stok berada di atas batas minimum.</p>
        @endforelse
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="mb-3">
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Persediaan baru</p>
            <h2 class="mt-1 text-sm font-bold text-slate-900">Tambah jenis pakan</h2>
        </div>
        <form action="{{ route('admin.pakan.store') }}" method="POST" class="grid gap-3 sm:grid-cols-2">
            @csrf
            <div>
                <label for="nama-pakan" class="mb-1 block text-xs font-semibold text-slate-700">Nama pakan</label>
                <input id="nama-pakan" name="nama_pakan" value="{{ old('nama_pakan') }}" required maxlength="255" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
            </div>
            <div>
                <label for="satuan-pakan" class="mb-1 block text-xs font-semibold text-slate-700">Satuan (kg, ikat, karung)</label>
                <input id="satuan-pakan" name="satuan" value="{{ old('satuan') }}" required maxlength="50" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
            </div>
            <div>
                <label for="jumlah-stok" class="mb-1 block text-xs font-semibold text-slate-700">Stok awal</label>
                <input id="jumlah-stok" type="number" name="jumlah_stok" value="{{ old('jumlah_stok', '0') }}" min="0" step="0.01" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
            </div>
            <div>
                <label for="batas-minimum" class="mb-1 block text-xs font-semibold text-slate-700">Batas minimum</label>
                <input id="batas-minimum" type="number" name="batas_minimum" value="{{ old('batas_minimum', '0') }}" min="0" step="0.01" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">
            </div>
            <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-900 sm:col-span-2">Simpan jenis pakan</button>
        </form>
    </section>

    <section class="space-y-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Daftar persediaan</p>
            <h2 class="mt-1 text-sm font-bold text-slate-900">Stok pakan saat ini</h2>
        </div>
        @forelse($pakans as $pakan)
            <article class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="truncate text-sm font-bold text-slate-900">{{ $pakan->nama_pakan }}</h3>
                        <p class="mt-1 text-xs text-slate-600">Sisa stok: <span class="font-bold">{{ $pakan->jumlah_stok }} {{ $pakan->satuan }}</span></p>
                        <p class="mt-0.5 text-[10px] text-slate-500">Batas minimum: {{ $pakan->batas_minimum }} {{ $pakan->satuan }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $pakan->isLowStock() ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800' }}">
                        {{ $pakan->isLowStock() ? 'Perlu pengadaan' : 'Stok aman' }}
                    </span>
                </div>

                <form action="{{ route('admin.pakan.update', $pakan) }}" method="POST" class="grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="nama-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-slate-600">Nama</label>
                        <input id="nama-{{ $pakan->id }}" name="nama_pakan" value="{{ $pakan->nama_pakan }}" required maxlength="255" class="w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
                    </div>
                    <div>
                        <label for="satuan-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-slate-600">Satuan</label>
                        <input id="satuan-{{ $pakan->id }}" name="satuan" value="{{ $pakan->satuan }}" required maxlength="50" class="w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
                    </div>
                    <div>
                        <label for="minimum-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-slate-600">Batas minimum</label>
                        <input id="minimum-{{ $pakan->id }}" type="number" name="batas_minimum" value="{{ $pakan->batas_minimum }}" min="0" step="0.01" required class="w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
                    </div>
                    <button type="submit" class="rounded-lg border border-emerald-800 px-3 py-2 text-[10px] font-bold text-emerald-900 transition hover:bg-emerald-50 sm:col-span-3">Simpan detail &amp; batas minimum</button>
                </form>

                <form action="{{ route('admin.pakan.restock', $pakan) }}" method="POST" class="flex flex-col gap-2 rounded-xl bg-slate-50 p-3 sm:flex-row sm:items-end">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <label for="restock-{{ $pakan->id }}" class="mb-1 block text-[10px] font-semibold text-slate-700">Tambah stok setelah pembelian ({{ $pakan->satuan }})</label>
                        <input id="restock-{{ $pakan->id }}" type="number" name="jumlah_masuk" min="0.01" step="0.01" required class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs">
                    </div>
                    <button type="submit" class="rounded-lg bg-emerald-800 px-4 py-2.5 text-[10px] font-bold text-white transition hover:bg-emerald-900">Catat restock</button>
                </form>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-xs text-slate-500">Belum ada stok pakan. Tambahkan jenis pakan di atas.</div>
        @endforelse
    </section>

    <section aria-labelledby="stock-history-heading" class="space-y-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Aktivitas persediaan</p>
            <h2 id="stock-history-heading" class="mt-1 text-sm font-bold text-slate-900">Riwayat Pengurangan Stok Pakan</h2>
            <p class="mt-1 text-[10px] text-slate-500">Penggunaan terbaru ditampilkan terlebih dahulu.</p>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-[720px] w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="px-3 py-3">Tanggal &amp; Waktu</th>
                        <th scope="col" class="px-3 py-3">Nama Pakan</th>
                        <th scope="col" class="px-3 py-3">Jumlah Terpakai</th>
                        <th scope="col" class="px-3 py-3">Petugas</th>
                        <th scope="col" class="px-3 py-3">Lokasi Kandang</th>
                        <th scope="col" class="px-3 py-3">Sisa Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($pakanLogs as $log)
                        <tr>
                            <td class="whitespace-nowrap px-3 py-3">
                                <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('d/m/Y H:i:s') }}</time>
                            </td>
                            <td class="px-3 py-3 font-semibold">{{ $log->nama_pakan }}</td>
                            <td class="whitespace-nowrap px-3 py-3">{{ $log->jumlah_berkurang }} {{ $log->satuan }}</td>
                            <td class="px-3 py-3">{{ $log->nama_petugas }}</td>
                            <td class="px-3 py-3">
                                <span class="font-medium">{{ $log->nama_satwa ?: '-' }}</span>
                                <span class="block text-[10px] text-slate-500">Kandang {{ $log->nama_kandang ?: '-' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 font-semibold">{{ $log->sisa_stok_setelah }} {{ $log->satuan }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center text-xs text-slate-500">Belum ada riwayat pengurangan stok pakan.</td>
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
</div>
@endsection
