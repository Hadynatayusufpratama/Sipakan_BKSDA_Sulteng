@props([
    'photos' => [],
    'animalName' => 'Satwa',
])

@if($photos !== [])
    <section class="w-full min-w-0 space-y-2" aria-label="Galeri bukti foto">
        <h3 class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Bukti foto ({{ count($photos) }})</h3>
        <div data-report-photo-gallery class="grid w-full min-w-0 grid-cols-2 gap-2.5 sm:grid-cols-3">
            @foreach($photos as $index => $photo)
                <button
                    type="button"
                    data-report-photo-src="{{ asset('storage/' . $photo) }}"
                    data-report-photo-alt="Bukti kegiatan pemberian pakan untuk {{ $animalName }} ({{ $index + 1 }})"
                    aria-label="Perbesar foto {{ $index + 1 }} dari {{ count($photos) }}"
                    class="group relative aspect-square min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 text-left focus:outline-none focus:ring-4 focus:ring-emerald-600/30"
                >
                    <img
                        src="{{ asset('storage/' . $photo) }}"
                        alt="Bukti kegiatan pemberian pakan untuk {{ $animalName }} ({{ $index + 1 }})"
                        loading="lazy"
                        class="h-full w-full object-cover transition duration-200 group-hover:scale-105"
                    >
                    <span class="absolute inset-x-0 bottom-0 bg-slate-950/65 px-2 py-1.5 text-center text-[10px] font-semibold text-white opacity-0 transition group-hover:opacity-100 group-focus:opacity-100">
                        Perbesar foto
                    </span>
                </button>
            @endforeach
        </div>
    </section>
@endif
