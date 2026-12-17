<div
    data-report-photo-lightbox
    class="fixed inset-0 z-[100] hidden"
    role="dialog"
    aria-modal="true"
    aria-label="Pratinjau bukti foto laporan"
    aria-hidden="true"
>
    <button
        type="button"
        data-lightbox-close
        class="absolute inset-0 h-full w-full cursor-default bg-slate-950/90"
        aria-label="Tutup pratinjau foto"
    ></button>
    <div class="relative z-10 flex min-h-full flex-col items-center justify-center p-4">
        <div class="mb-3 flex w-full max-w-6xl items-center justify-between gap-3 text-white">
            <p data-lightbox-counter class="text-xs font-semibold"></p>
            <button type="button" data-lightbox-close class="rounded-full border border-white/30 bg-white/10 px-3 py-1.5 text-sm font-bold transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white" aria-label="Tutup pratinjau foto">
                Tutup <span aria-hidden="true">×</span>
            </button>
        </div>
        <div class="flex max-h-[82vh] w-full max-w-6xl items-center justify-center gap-2 sm:gap-4">
            <button type="button" data-lightbox-prev class="shrink-0 rounded-full border border-white/25 bg-white/10 px-3 py-2 text-xl font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white disabled:cursor-not-allowed disabled:opacity-40" aria-label="Foto sebelumnya">
                <span aria-hidden="true">‹</span>
            </button>
            <img data-lightbox-image src="" alt="" class="max-h-[78vh] min-w-0 max-w-[calc(100%_-_5rem)] rounded-xl object-contain shadow-2xl">
            <button type="button" data-lightbox-next class="shrink-0 rounded-full border border-white/25 bg-white/10 px-3 py-2 text-xl font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white disabled:cursor-not-allowed disabled:opacity-40" aria-label="Foto berikutnya">
                <span aria-hidden="true">›</span>
            </button>
        </div>
    </div>
</div>

<script>
    (() => {
        const lightbox = document.querySelector('[data-report-photo-lightbox]');
        if (!lightbox) {
            return;
        }

        const image = lightbox.querySelector('[data-lightbox-image]');
        const counter = lightbox.querySelector('[data-lightbox-counter]');
        const previousButton = lightbox.querySelector('[data-lightbox-prev]');
        const nextButton = lightbox.querySelector('[data-lightbox-next]');
        let photos = [];
        let currentIndex = 0;
        let lastTrigger = null;

        const showPhoto = () => {
            const photo = photos[currentIndex];
            image.src = photo.src;
            image.alt = photo.alt;
            counter.textContent = `${currentIndex + 1} / ${photos.length}`;
            previousButton.disabled = photos.length < 2;
            nextButton.disabled = photos.length < 2;
        };

        const closeLightbox = () => {
            lightbox.classList.add('hidden');
            lightbox.setAttribute('aria-hidden', 'true');
            image.removeAttribute('src');
            document.body.classList.remove('overflow-hidden');
            lastTrigger?.focus();
        };

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-report-photo-src]');
            if (trigger) {
                const gallery = trigger.closest('[data-report-photo-gallery]');
                photos = Array.from(gallery.querySelectorAll('[data-report-photo-src]')).map((photoButton) => ({
                    src: photoButton.dataset.reportPhotoSrc,
                    alt: photoButton.dataset.reportPhotoAlt,
                }));
                currentIndex = photos.findIndex((photo) => photo.src === trigger.dataset.reportPhotoSrc);
                lastTrigger = trigger;
                showPhoto();
                lightbox.classList.remove('hidden');
                lightbox.setAttribute('aria-hidden', 'false');
                document.body.classList.add('overflow-hidden');
                lightbox.querySelector('[data-lightbox-close]:not(.absolute)').focus();
                return;
            }

            if (lightbox.contains(event.target) && event.target.closest('[data-lightbox-close]')) {
                closeLightbox();
            }
        });

        previousButton.addEventListener('click', () => {
            currentIndex = (currentIndex - 1 + photos.length) % photos.length;
            showPhoto();
        });
        nextButton.addEventListener('click', () => {
            currentIndex = (currentIndex + 1) % photos.length;
            showPhoto();
        });

        document.addEventListener('keydown', (event) => {
            if (lightbox.classList.contains('hidden')) {
                return;
            }

            if (event.key === 'Escape') {
                closeLightbox();
            } else if (event.key === 'ArrowLeft' && photos.length > 1) {
                currentIndex = (currentIndex - 1 + photos.length) % photos.length;
                showPhoto();
            } else if (event.key === 'ArrowRight' && photos.length > 1) {
                currentIndex = (currentIndex + 1) % photos.length;
                showPhoto();
            }
        });
    })();
</script>
