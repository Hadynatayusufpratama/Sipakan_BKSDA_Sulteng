@extends('layouts.app')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <header class="rounded-3xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 p-5 text-white shadow-lg">
        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-300">Pengelolaan petugas</p>
        <h1 class="mt-1 text-xl font-extrabold">Perizinan / Berhalangan Hadir</h1>
        <p class="mt-1 text-xs leading-5 text-emerald-100/80">Tinjau izin berdasarkan tanggal dan sesi; izin yang disetujui mencegah checkpoint dan laporan pakan pada jadwal tersebut.</p>
    </header>

    <section class="space-y-3">
        @forelse($izinList as $izin)
            <article class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-slate-900">{{ $izin->nama_petugas }} · {{ str_replace('_', ' ', ucfirst($izin->jenis_izin)) }}</h2>
                        @if($izin->jadwalPakan)
                            <p class="mt-1 text-xs text-slate-600">
                                {{ $izin->jadwalPakan->satwa?->nama_satwa ?? 'Satwa tidak tersedia' }} ·
                                {{ \Illuminate\Support\Carbon::parse($izin->jadwalPakan->tanggal_tugas, 'Asia/Makassar')->locale('id')->translatedFormat('d M Y') }} ·
                                {{ $izin->jadwalPakan->sesi ?? 'Sesi tidak diketahui' }}
                            </p>
                        @else
                            <p class="mt-1 text-xs text-rose-700">Jadwal terkait telah dihapus.</p>
                        @endif
                    </div>
                    <span @class([
                        'rounded-full px-3 py-1 text-[10px] font-bold',
                        'bg-amber-100 text-amber-900' => $izin->status === 'menunggu',
                        'bg-emerald-100 text-emerald-900' => $izin->status === 'disetujui',
                        'bg-rose-100 text-rose-900' => $izin->status === 'ditolak',
                    ])>{{ ucfirst($izin->status) }}</span>
                </div>

                <p class="whitespace-pre-line rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-700">{{ $izin->alasan }}</p>
                @if($izin->bukti_dokumen)
                    <a href="{{ route('admin.izin.dokumen', $izin) }}" class="inline-flex min-h-10 items-center rounded-xl border border-emerald-200 px-3 py-2 text-[10px] font-semibold text-emerald-800">Unduh dokumen pendukung (pribadi)</a>
                @endif

                @if($izin->status === 'menunggu')
                    <form action="{{ route('admin.izin.review', $izin) }}" method="POST" class="grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-[1fr_auto_auto] sm:items-end">
                        @csrf
                        @method('PATCH')
                        <div class="sm:col-span-3">
                            <label for="catatan-admin-{{ $izin->id }}" class="mb-1 block text-[10px] font-semibold text-slate-600">Catatan Admin (opsional)</label>
                            <textarea id="catatan-admin-{{ $izin->id }}" name="catatan_admin" rows="2" maxlength="1000" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs"></textarea>
                        </div>
                        <button name="status" value="disetujui" class="min-h-10 rounded-xl bg-emerald-800 px-4 py-2 text-xs font-bold text-white">Setujui izin</button>
                        <button name="status" value="ditolak" class="min-h-10 rounded-xl border border-rose-200 px-4 py-2 text-xs font-bold text-rose-800">Tolak izin</button>
                    </form>
                @else
                    <p class="text-[10px] text-slate-500">
                        Ditinjau {{ $izin->ditinjauOleh?->name ?? 'Admin' }} · {{ $izin->ditinjau_at?->copy()->timezone('Asia/Makassar')->format('d/m/Y H:i') ?? '-' }} WITA
                        @if($izin->catatan_admin) · {{ $izin->catatan_admin }} @endif
                    </p>
                @endif
            </article>
        @empty
            <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-xs text-slate-500">Belum ada pengajuan izin.</p>
        @endforelse
    </section>

    @if($izinList->hasPages())
        <div>{{ $izinList->links() }}</div>
    @endif
</div>
@endsection
