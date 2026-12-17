@props(['path'])

@if($path)
    <a
        href="{{ asset('storage/' . $path) }}"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex min-h-10 max-w-full items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[10px] font-semibold text-emerald-900 transition hover:bg-emerald-100"
    >
        <span aria-hidden="true">↗</span>
        <span class="break-all">Lihat / unduh dokumen laporan</span>
    </a>
@endif
