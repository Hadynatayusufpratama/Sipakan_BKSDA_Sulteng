<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#064e3b">
    <!-- PWA & Mobile Optimization Meta Tags -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SIPAKAN">

    <title>SIPAKAN - BKSDA Sulawesi Tengah</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased selection:bg-emerald-600 selection:text-white">
    @php($isPetugas = Request::routeIs('petugas.*'))

    @if($isPetugas)
        <div class="mx-auto flex min-h-screen max-w-md flex-col bg-slate-50 shadow-2xl">
            <header class="sticky top-0 z-40 border-b border-emerald-800/60 bg-gradient-to-r from-emerald-950 via-emerald-900 to-teal-900 px-4 py-3 text-white shadow-sm shadow-emerald-950/20">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <img src="{{ asset('images/bksda-sulteng-logo.jpg') }}" alt="Logo BKSDA Sulawesi Tengah" class="h-10 w-10 shrink-0 rounded-2xl bg-white object-contain p-1 shadow-sm ring-1 ring-white/15">
                        <div class="min-w-0">
                            <h1 class="truncate text-sm font-extrabold tracking-tight">SIPAKAN BKSDA</h1>
                            <p class="truncate text-[10px] font-medium text-emerald-200/85">Portal Petugas Lapangan</p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <div class="hidden min-h-9 items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 text-[10px] font-semibold text-emerald-50 min-[390px]:inline-flex">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            Palu, Sulteng
                        </div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="inline-flex min-h-10 items-center rounded-xl border border-white/20 px-3 text-[11px] font-semibold text-white transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-emerald-300">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
                <div class="mt-1 flex items-center gap-1.5 pl-[3.15rem] text-[9px] font-medium text-emerald-100/75 min-[390px]:hidden">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                    Palu, Sulteng
                </div>
            </header>

            <main class="w-full flex-1 space-y-4 px-4 py-5 pb-28">
                @yield('content')
            </main>

            <nav aria-label="Navigasi petugas" class="fixed bottom-0 left-1/2 z-50 flex h-[4.5rem] w-full max-w-md -translate-x-1/2 items-end justify-around rounded-t-3xl border-t border-slate-200/80 bg-white/95 px-2 pt-1 pb-[calc(env(safe-area-inset-bottom)+0.4rem)] shadow-xl shadow-slate-950/10 backdrop-blur-md">
                <a href="{{ route('petugas.dashboard', ['tab' => 'home']) }}" @if(Request::routeIs('petugas.dashboard') && request()->query('tab', 'home') === 'home') aria-current="page" @endif class="group flex h-12 min-w-0 flex-1 flex-col items-center justify-end gap-0.5 rounded-xl pb-0.5 {{ Request::routeIs('petugas.dashboard') && request()->query('tab', 'home') === 'home' ? 'font-semibold text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                    <span class="grid h-8 w-8 place-items-center rounded-xl transition {{ Request::routeIs('petugas.dashboard') && request()->query('tab', 'home') === 'home' ? 'bg-emerald-50' : 'group-hover:bg-slate-100' }}" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 10 8.5-7 8.5 7"/><path d="M5.5 9v11h13V9M9 20v-6h6v6"/></svg>
                    </span>
                    <span class="text-[9px] leading-none">Home</span>
                </a>
                <a href="{{ route('petugas.dashboard', ['tab' => 'tugas']) }}" @if(Request::routeIs('petugas.dashboard') && request()->query('tab', 'home') === 'tugas') aria-current="page" @endif class="group flex h-12 min-w-0 flex-1 flex-col items-center justify-end gap-0.5 rounded-xl pb-0.5 {{ Request::routeIs('petugas.dashboard') && request()->query('tab', 'home') === 'tugas' ? 'font-semibold text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                    <span class="grid h-8 w-8 place-items-center rounded-xl transition {{ Request::routeIs('petugas.dashboard') && request()->query('tab', 'home') === 'tugas' ? 'bg-emerald-50' : 'group-hover:bg-slate-100' }}" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5h6M9 10h6M9 14h6M9 18h3"/></svg>
                    </span>
                    <span class="text-[9px] leading-none">Tugas</span>
                </a>
                <button type="button" data-open-cage-scanner aria-haspopup="dialog" aria-controls="cage-scanner-modal" class="relative flex h-12 min-w-0 flex-1 flex-col items-center justify-end pb-0.5 font-semibold text-emerald-700">
                    <span class="absolute left-1/2 top-[-1.25rem] grid h-11 w-11 -translate-x-1/2 place-items-center rounded-full bg-emerald-700 text-white shadow-lg shadow-emerald-950/20 ring-4 ring-white transition hover:bg-emerald-800" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h2l1.2-2h3.6L15 7h2a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2Z"/>
                            <circle cx="12" cy="13" r="3"/>
                        </svg>
                    </span>
                    <span class="text-[9px] leading-none">Scan</span>
                </button>
                <a href="{{ route('petugas.riwayat') }}" @if(Request::routeIs('petugas.riwayat')) aria-current="page" @endif class="group flex h-12 min-w-0 flex-1 flex-col items-center justify-end gap-0.5 rounded-xl pb-0.5 {{ Request::routeIs('petugas.riwayat') ? 'font-semibold text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                    <span class="grid h-8 w-8 place-items-center rounded-xl transition {{ Request::routeIs('petugas.riwayat') ? 'bg-emerald-50' : 'group-hover:bg-slate-100' }}" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <span class="text-[9px] leading-none">Riwayat</span>
                </a>
                <a href="{{ route('petugas.profil') }}" @if(Request::routeIs('petugas.profil')) aria-current="page" @endif class="group flex h-12 min-w-0 flex-1 flex-col items-center justify-end gap-0.5 rounded-xl pb-0.5 {{ Request::routeIs('petugas.profil') ? 'font-semibold text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                    <span class="grid h-8 w-8 place-items-center rounded-xl transition {{ Request::routeIs('petugas.profil') ? 'bg-emerald-50' : 'group-hover:bg-slate-100' }}" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                    </span>
                    <span class="text-[9px] leading-none">Profil</span>
                </a>
            </nav>

            <div id="cage-scanner-modal" data-cage-scanner-modal class="fixed inset-0 z-[60] hidden overflow-y-auto bg-slate-950/75 p-3 sm:p-5" role="dialog" aria-modal="true" aria-labelledby="cage-scanner-heading">
                <div class="mx-auto flex min-h-full w-full max-w-md items-center">
                    <section class="max-h-[92vh] w-full overflow-y-auto rounded-3xl bg-white shadow-2xl">
                        <header class="flex items-start justify-between gap-3 border-b border-slate-100 px-4 py-4">
                            <div>
                                <h2 id="cage-scanner-heading" class="text-sm font-black text-slate-900">Pemindai Kandang Satwa</h2>
                                <p class="mt-1 text-[10px] leading-4 text-slate-500">Arahkan kamera ke barcode atau QR kandang.</p>
                            </div>
                            <button type="button" data-cage-close class="shrink-0 rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">Tutup</button>
                        </header>

                        <div class="space-y-3 p-4">
                            <div data-cage-guidance class="hidden rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-[10px] leading-4 text-amber-950" role="alert"></div>
                            <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-slate-950">
                                <video data-cage-video class="hidden h-full w-full object-cover" autoplay muted playsinline></video>
                                <div id="cage-html5-reader" data-cage-html5-reader class="hidden h-full w-full"></div>
                                <div data-cage-camera-placeholder class="absolute inset-0 grid place-items-center px-6 text-center text-xs text-white/75">
                                    Kamera akan tampil di sini. Anda tetap bisa memilih foto atau memasukkan ID secara manual.
                                </div>
                            </div>
                            <p data-cage-status class="min-h-10 rounded-xl bg-slate-50 px-3 py-2.5 text-[10px] leading-4 text-slate-700" role="status" aria-live="polite">Siap memindai.</p>

                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" data-cage-start-camera class="hidden min-h-10 rounded-xl bg-emerald-800 px-2 py-2 text-[10px] font-bold text-white">Aktifkan kamera</button>
                                <button type="button" data-cage-switch-camera disabled class="min-h-10 rounded-xl border border-slate-200 px-2 py-2 text-[10px] font-bold text-slate-700 disabled:opacity-40">Ganti kamera</button>
                                <button type="button" data-cage-stop-camera disabled class="min-h-10 rounded-xl border border-slate-200 px-2 py-2 text-[10px] font-bold text-slate-700 disabled:opacity-40">Hentikan kamera</button>
                            </div>

                            <label class="block rounded-xl border border-slate-200 p-3">
                                <span class="block text-[10px] font-bold text-slate-800">Pindai dari foto</span>
                                <span class="mt-1 block text-[9px] leading-4 text-slate-500">Gunakan kamera belakang atau pilih foto barcode/QR.</span>
                                <input data-cage-file type="file" accept="image/*" capture="environment" class="mt-2 block w-full text-[10px] text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-[10px] file:font-bold file:text-emerald-900">
                            </label>

                            <form data-cage-manual-form class="space-y-2 rounded-xl border border-slate-200 p-3">
                                <label for="cage-manual-value" class="block text-[10px] font-bold text-slate-800">Masukkan ID / kode kandang</label>
                                <div class="flex gap-2">
                                    <input id="cage-manual-value" data-cage-manual-value type="text" inputmode="text" autocomplete="off" placeholder="Contoh: 12 atau KDG-12" class="min-w-0 flex-1 rounded-lg border border-slate-200 px-3 py-2.5 text-xs focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                                    <button type="submit" class="shrink-0 rounded-lg bg-slate-900 px-3 py-2 text-[10px] font-bold text-white">Cari</button>
                                </div>
                            </form>

                            <section data-cage-result class="hidden space-y-3 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-3" aria-labelledby="cage-result-heading">
                                <div>
                                    <p class="text-[9px] font-bold uppercase tracking-wide text-emerald-800">Kandang terdeteksi</p>
                                    <h3 id="cage-result-heading" data-cage-result-name class="mt-1 text-sm font-black text-slate-900"></h3>
                                    <p data-cage-result-type class="mt-0.5 text-[10px] text-slate-600"></p>
                                    <p class="mt-2 text-xs font-bold text-emerald-950">Kandang ID: <span data-cage-result-id></span></p>
                                </div>
                                <p data-cage-result-status class="rounded-xl bg-white px-3 py-2 text-[10px] font-semibold text-slate-700"></p>
                                <div data-cage-result-sessions class="grid grid-cols-2 gap-2"></div>
                                <a data-cage-result-action class="hidden min-h-11 items-center justify-center rounded-xl bg-emerald-800 px-4 py-2.5 text-center text-xs font-bold text-white hover:bg-emerald-900">Buka tugas / laporan</a>
                            </section>
                        </div>
                    </section>
                </div>
            </div>

            <script>
                (() => {
                    const modal = document.querySelector('[data-cage-scanner-modal]');
                    const openButton = document.querySelector('[data-open-cage-scanner]');
                    if (!modal || !openButton) {
                        return;
                    }

                    const video = modal.querySelector('[data-cage-video]');
                    const reader = modal.querySelector('[data-cage-html5-reader]');
                    const placeholder = modal.querySelector('[data-cage-camera-placeholder]');
                    const status = modal.querySelector('[data-cage-status]');
                    const guidance = modal.querySelector('[data-cage-guidance]');
                    const startButton = modal.querySelector('[data-cage-start-camera]');
                    const switchButton = modal.querySelector('[data-cage-switch-camera]');
                    const stopButton = modal.querySelector('[data-cage-stop-camera]');
                    const fileInput = modal.querySelector('[data-cage-file]');
                    const manualForm = modal.querySelector('[data-cage-manual-form]');
                    const manualInput = modal.querySelector('[data-cage-manual-value]');
                    const resultCard = modal.querySelector('[data-cage-result]');
                    const closeButton = modal.querySelector('[data-cage-close]');
                    const lookupEndpoint = @json(route('petugas.kandang.lookup'));
                    const csrfToken = @json(csrf_token());
                    let cameraStream = null;
                    let barcodeDetector = null;
                    let fallbackScanner = null;
                    let scanFrame = null;
                    let cameraFacing = 'environment';
                    let scannerGeneration = 0;
                    let lookupInProgress = false;

                    const setStatus = (message) => {
                        status.textContent = message;
                    };

                    const showGuidance = (message) => {
                        guidance.textContent = message;
                        guidance.classList.remove('hidden');
                    };

                    const hideGuidance = () => {
                        guidance.textContent = '';
                        guidance.classList.add('hidden');
                    };

                    const loadHtml5Qrcode = () => new Promise((resolve) => {
                        if (window.Html5Qrcode) {
                            resolve(true);
                            return;
                        }

                        const script = document.createElement('script');
                        script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
                        script.onload = () => resolve(Boolean(window.Html5Qrcode));
                        script.onerror = () => resolve(false);
                        document.head.append(script);
                    });

                    const supportedFormats = async () => {
                        if (!window.BarcodeDetector) {
                            return [];
                        }

                        try {
                            return await window.BarcodeDetector.getSupportedFormats();
                        } catch (error) {
                            console.error('Format BarcodeDetector tidak dapat diperiksa.', error);
                            return [];
                        }
                    };

                    const stopCamera = async (showMessage = false) => {
                        scannerGeneration += 1;
                        if (scanFrame !== null) {
                            window.cancelAnimationFrame(scanFrame);
                            scanFrame = null;
                        }

                        if (cameraStream) {
                            cameraStream.getTracks().forEach((track) => track.stop());
                            cameraStream = null;
                        }
                        video.srcObject = null;
                        video.classList.add('hidden');
                        barcodeDetector = null;

                        if (fallbackScanner) {
                            try {
                                if (fallbackScanner.isScanning) {
                                    await fallbackScanner.stop();
                                }
                                await fallbackScanner.clear();
                            } catch (error) {
                                console.error('Pemindai fallback tidak dapat ditutup dengan bersih.', error);
                                setStatus('Kamera dihentikan. Jika pratinjau masih aktif, tutup lalu buka kembali pemindai.');
                            }
                            fallbackScanner = null;
                        }

                        reader.classList.add('hidden');
                        placeholder.classList.remove('hidden');
                        switchButton.disabled = true;
                        stopButton.disabled = true;
                        startButton.classList.remove('hidden');
                        if (showMessage) {
                            setStatus('Kamera dihentikan. Anda dapat mengaktifkannya kembali atau memakai foto / input manual.');
                        }
                    };

                    const cameraErrorMessage = (error) => {
                        if (error && error.name === 'NotAllowedError') {
                            return 'Izin kamera ditolak. Buka Setelan situs Chrome → Kamera → Izinkan, lalu muat ulang. Pemindaian foto dan input manual tetap tersedia.';
                        }
                        if (error && error.name === 'NotFoundError') {
                            return 'Kamera tidak ditemukan pada perangkat ini. Gunakan foto atau masukkan ID kandang secara manual.';
                        }
                        if (error && error.name === 'NotReadableError') {
                            return 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut atau lanjutkan dengan foto / input manual.';
                        }
                        return `Kamera tidak dapat dibuka${error && error.message ? `: ${error.message}` : '.'} Gunakan foto atau input manual.`;
                    };

                    const scanNativeFrames = async (generation) => {
                        if (!cameraStream || generation !== scannerGeneration || !barcodeDetector) {
                            return;
                        }

                        try {
                            if (video.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) {
                                const results = await barcodeDetector.detect(video);
                                if (results.length > 0) {
                                    await lookupPayload(results[0].rawValue);
                                    return;
                                }
                            }
                        } catch (error) {
                            console.error('Pemindaian frame gagal.', error);
                            await stopCamera();
                            const fallbackGeneration = scannerGeneration + 1;
                            scannerGeneration = fallbackGeneration;
                            try {
                                await startFallbackCamera(fallbackGeneration);
                            } catch (fallbackError) {
                                console.error('Pemindai fallback gagal dijalankan.', fallbackError);
                                setStatus('Kamera tidak dapat membaca kode. Coba foto atau masukkan ID kandang secara manual.');
                            }
                            return;
                        }

                        if (cameraStream && generation === scannerGeneration) {
                            scanFrame = window.requestAnimationFrame(() => scanNativeFrames(generation));
                        }
                    };

                    const startFallbackCamera = async (generation) => {
                        const libraryReady = await loadHtml5Qrcode();
                        if (!libraryReady) {
                            throw new Error('Library pemindai tidak tersedia. Gunakan foto atau input manual.');
                        }
                        if (generation !== scannerGeneration || modal.classList.contains('hidden')) {
                            return;
                        }

                        video.classList.add('hidden');
                        reader.classList.remove('hidden');
                        placeholder.classList.add('hidden');
                        const formats = window.Html5QrcodeSupportedFormats
                            ? Object.values(window.Html5QrcodeSupportedFormats)
                            : undefined;
                        fallbackScanner = new window.Html5Qrcode(reader.id, formats
                            ? { formatsToSupport: formats }
                            : {});
                        await fallbackScanner.start(
                            { facingMode: cameraFacing },
                            { fps: 10, qrbox: { width: 240, height: 240 } },
                            (decodedText) => lookupPayload(decodedText),
                            () => {}
                        );

                        if (generation !== scannerGeneration || modal.classList.contains('hidden')) {
                            if (fallbackScanner.isScanning) {
                                await fallbackScanner.stop();
                            }
                            await fallbackScanner.clear();
                            fallbackScanner = null;
                            return;
                        }

                        switchButton.disabled = false;
                        stopButton.disabled = false;
                        startButton.classList.add('hidden');
                        setStatus('Kamera aktif. Arahkan ke barcode atau QR kandang.');
                    };

                    const startCamera = async () => {
                        const generation = scannerGeneration + 1;
                        scannerGeneration = generation;
                        hideGuidance();
                        startButton.classList.add('hidden');

                        if (!window.isSecureContext) {
                            showGuidance('Chrome memblokir kamera pada HTTP/IP biasa. Gunakan HTTPS atau tunnel HTTPS. Untuk pengujian lokal saja, atur origin di chrome://flags/#unsafely-treat-insecure-origin-as-secure lalu restart Chrome; periksa juga Setelan situs → Kamera. Foto dan input manual tetap dapat digunakan.');
                            setStatus('Konteks tidak aman: kamera langsung tidak tersedia.');
                            startButton.classList.remove('hidden');
                            return;
                        }
                        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                            setStatus('Browser tidak menyediakan akses kamera. Gunakan foto atau input manual.');
                            startButton.classList.remove('hidden');
                            return;
                        }

                        try {
                            const formats = await supportedFormats();
                            if (formats.length === 0) {
                                await startFallbackCamera(generation);
                                return;
                            }

                            try {
                                barcodeDetector = new window.BarcodeDetector({ formats });
                            } catch (error) {
                                console.error('BarcodeDetector tidak dapat digunakan, beralih ke pemindai fallback.', error);
                                await startFallbackCamera(generation);
                                return;
                            }
                            cameraStream = await navigator.mediaDevices.getUserMedia({
                                video: { facingMode: { ideal: cameraFacing } },
                                audio: false,
                            });
                            if (generation !== scannerGeneration || modal.classList.contains('hidden')) {
                                cameraStream.getTracks().forEach((track) => track.stop());
                                cameraStream = null;
                                return;
                            }

                            video.srcObject = cameraStream;
                            placeholder.classList.add('hidden');
                            video.classList.remove('hidden');
                            await video.play();
                            switchButton.disabled = false;
                            stopButton.disabled = false;
                            setStatus('Kamera aktif. Arahkan ke barcode atau QR kandang.');
                            scanFrame = window.requestAnimationFrame(() => scanNativeFrames(generation));
                        } catch (error) {
                            console.error('Kamera kandang gagal dibuka.', error);
                            await stopCamera();
                            if (error && error.name === 'NotAllowedError') {
                                showGuidance('Izin kamera ditolak. Buka ikon informasi situs / Setelan situs Chrome → Kamera → Izinkan, lalu muat ulang halaman.');
                            } else if (error && error.name === 'NotFoundError') {
                                showGuidance('Perangkat tidak memiliki kamera yang dapat digunakan. Pilih foto barcode/QR atau masukkan ID kandang.');
                            } else if (!window.isSecureContext) {
                                showGuidance('Chrome hanya mengizinkan kamera melalui HTTPS, localhost, atau tunnel HTTPS. Untuk uji lokal saja, chrome://flags/#unsafely-treat-insecure-origin-as-secure dapat mengizinkan origin HTTP setelah Chrome dimulai ulang.');
                            }
                            setStatus(cameraErrorMessage(error));
                        }
                    };

                    const renderResult = (data) => {
                        modal.querySelector('[data-cage-result-name]').textContent = data.nama_satwa;
                        modal.querySelector('[data-cage-result-type]').textContent = `${data.jenis_satwa} · ${data.jumlah_ekor} ekor`;
                        modal.querySelector('[data-cage-result-id]').textContent = data.kandang_id;
                        modal.querySelector('[data-cage-result-status]').textContent = data.status_jadwal;
                        const sessions = modal.querySelector('[data-cage-result-sessions]');
                        sessions.replaceChildren();

                        data.sessions.forEach((session) => {
                            const card = document.createElement('div');
                            card.className = 'rounded-xl border border-white bg-white px-2.5 py-2';
                            const title = document.createElement('p');
                            title.className = 'text-[10px] font-bold text-slate-800';
                            title.textContent = `${session.name} · ${session.start}–${session.deadline} WITA`;
                            const sessionStatus = document.createElement('p');
                            sessionStatus.className = 'mt-1 text-[9px] leading-4 text-slate-600';
                            sessionStatus.textContent = session.status;
                            card.append(title, sessionStatus);
                            sessions.append(card);
                        });

                        const action = modal.querySelector('[data-cage-result-action]');
                        const actionableSession = data.sessions.find((session) => session.assigned_to_me && session.task_url);
                        if (actionableSession) {
                            action.href = actionableSession.task_url;
                            action.classList.remove('hidden');
                            action.classList.add('flex');
                        } else {
                            action.removeAttribute('href');
                            action.classList.add('hidden');
                            action.classList.remove('flex');
                        }
                        resultCard.classList.remove('hidden');
                    };

                    const lookupPayload = async (payload) => {
                        if (lookupInProgress) {
                            return;
                        }
                        lookupInProgress = true;
                        resultCard.classList.add('hidden');
                        await stopCamera();
                        setStatus('Kode terbaca. Mencari data kandang…');

                        try {
                            const response = await fetch(lookupEndpoint, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                body: JSON.stringify({ payload }),
                            });
                            let data;
                            try {
                                data = await response.json();
                            } catch (error) {
                                throw new Error('Server mengirim respons yang tidak dapat dibaca.');
                            }
                            if (!response.ok) {
                                throw new Error(data.message || 'Kandang tidak dapat ditemukan.');
                            }

                            renderResult(data);
                            setStatus('Kandang berhasil dikenali.');
                        } catch (error) {
                            setStatus(error.message || 'Pencarian kandang gagal. Coba lagi atau masukkan ID secara manual.');
                        } finally {
                            lookupInProgress = false;
                        }
                    };

                    const decodeImage = async (file) => {
                        setStatus('Membaca barcode/QR dari foto…');
                        resultCard.classList.add('hidden');

                        try {
                            const formats = await supportedFormats();
                            if (formats.length > 0 && window.createImageBitmap) {
                                const detector = new window.BarcodeDetector({ formats });
                                const bitmap = await window.createImageBitmap(file);
                                try {
                                    const results = await detector.detect(bitmap);
                                    if (results.length > 0) {
                                        await lookupPayload(results[0].rawValue);
                                        return;
                                    }
                                } finally {
                                    bitmap.close();
                                }
                            }
                        } catch (error) {
                            console.error('Foto tidak dapat dibaca dengan BarcodeDetector.', error);
                        }

                        try {
                            const libraryReady = await loadHtml5Qrcode();
                            if (!libraryReady) {
                                throw new Error('Library pemindai foto tidak tersedia.');
                            }
                            const formats = window.Html5QrcodeSupportedFormats
                                ? Object.values(window.Html5QrcodeSupportedFormats)
                                : undefined;
                            const imageScanner = new window.Html5Qrcode(reader.id, formats
                                ? { formatsToSupport: formats }
                                : {});
                            reader.classList.remove('hidden');
                            placeholder.classList.add('hidden');
                            const decodedText = await imageScanner.scanFile(file, false);
                            await imageScanner.clear();
                            reader.classList.add('hidden');
                            placeholder.classList.remove('hidden');
                            await lookupPayload(decodedText);
                        } catch (error) {
                            console.error('Pemindaian foto gagal.', error);
                            reader.classList.add('hidden');
                            placeholder.classList.remove('hidden');
                            setStatus('Barcode/QR pada foto tidak terbaca. Coba foto yang lebih jelas atau masukkan ID / kode secara manual.');
                        }
                    };

                    const closeModal = async () => {
                        await stopCamera();
                        modal.classList.add('hidden');
                        document.body.classList.remove('overflow-hidden');
                        openButton.focus();
                    };

                    openButton.addEventListener('click', async () => {
                        modal.classList.remove('hidden');
                        document.body.classList.add('overflow-hidden');
                        resultCard.classList.add('hidden');
                        manualInput.focus({ preventScroll: true });
                        await startCamera();
                        closeButton.focus({ preventScroll: true });
                    });
                    closeButton.addEventListener('click', closeModal);
                    modal.addEventListener('click', (event) => {
                        if (event.target === modal) {
                            closeModal();
                        }
                    });
                    document.addEventListener('keydown', (event) => {
                        if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                            closeModal();
                        }
                    });
                    startButton.addEventListener('click', startCamera);
                    stopButton.addEventListener('click', () => stopCamera(true));
                    switchButton.addEventListener('click', async () => {
                        cameraFacing = cameraFacing === 'environment' ? 'user' : 'environment';
                        await stopCamera();
                        await startCamera();
                    });
                    fileInput.addEventListener('change', async () => {
                        const file = fileInput.files && fileInput.files[0];
                        fileInput.value = '';
                        if (file) {
                            await decodeImage(file);
                        }
                    });
                    manualForm.addEventListener('submit', async (event) => {
                        event.preventDefault();
                        const payload = manualInput.value.trim();
                        if (!payload) {
                            setStatus('Masukkan ID atau kode kandang terlebih dahulu.');
                            manualInput.focus();
                            return;
                        }
                        await lookupPayload(payload);
                    });
                })();
            </script>
        </div>
    @else
        <div class="admin-app-canvas min-h-screen bg-slate-100">
        <div class="admin-app-frame relative mx-auto flex min-h-screen w-full max-w-md flex-col bg-slate-50 shadow-2xl">
            <div class="sticky top-0 z-40 shadow-sm shadow-emerald-950/10">
            <header class="border-b border-emerald-800/60 bg-gradient-to-r from-emerald-950 via-emerald-900 to-teal-900 px-4 py-3 text-white">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <img src="{{ asset('images/bksda-sulteng-logo.jpg') }}" alt="Logo BKSDA Sulawesi Tengah" class="h-10 w-10 shrink-0 rounded-2xl bg-white object-contain p-1 shadow-sm ring-1 ring-white/15">
                        <div class="min-w-0">
                            <p class="truncate text-[10px] font-bold uppercase tracking-[0.14em] text-emerald-200">Panel Administrasi</p>
                            <h1 class="truncate text-sm font-extrabold tracking-tight">SIPAKAN BKSDA Sulteng</h1>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" class="inline-flex min-h-10 items-center rounded-xl border border-white/20 px-3 text-[11px] font-semibold text-white transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-emerald-300">
                            Keluar
                        </button>
                    </form>
                </div>
                <div class="mt-2 flex items-center gap-1.5 pl-[3.15rem] text-[9px] font-medium text-emerald-100/80">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                    <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1">Palu, Sulteng</span>
                </div>
            </header>

            </div>

            <main class="w-full flex-1 space-y-4 px-4 py-5 pb-28">
                @yield('content')
            </main>

            <nav aria-label="Navigasi administrasi" class="fixed bottom-0 left-1/2 z-50 flex h-[4.5rem] w-full max-w-md -translate-x-1/2 items-end justify-around rounded-t-3xl border-t border-slate-200/80 bg-white/95 px-2 pt-1 pb-[calc(env(safe-area-inset-bottom)+0.4rem)] shadow-2xl backdrop-blur-xl">
                <div class="grid w-full grid-cols-7 gap-1">
                    <a href="{{ route('dashboard') }}" @if(Request::routeIs('dashboard')) aria-current="page" @endif aria-label="Ringkasan" title="Ringkasan" class="flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 text-[8px] font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 sm:px-2 sm:text-[10px] {{ Request::routeIs('dashboard') ? 'bg-emerald-100 text-emerald-950 shadow-sm ring-1 ring-inset ring-emerald-200' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900' }}">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10Z"/></svg>
                        <span class="truncate">Home</span>
                    </a>
                    <a href="{{ route('satwa.index') }}" @if(Request::is('satwa*')) aria-current="page" @endif aria-label="Satwa" title="Satwa" class="flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 text-[8px] font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 sm:px-2 sm:text-[10px] {{ Request::is('satwa*') ? 'bg-emerald-100 text-emerald-950 shadow-sm ring-1 ring-inset ring-emerald-200' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900' }}">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 11a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm8 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM5 16a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm14 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm-7 5c-3.5 0-6-2-6-4.5S8.5 12 12 12s6 2 6 4.5S15.5 21 12 21Z"/></svg>
                        <span>Satwa</span>
                    </a>
                    <a href="{{ route('jadwal.index') }}" @if(Request::routeIs('jadwal.index')) aria-current="page" @endif aria-label="Jadwal dan Laporan" title="Jadwal &amp; Laporan" class="flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 text-[8px] font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 sm:px-2 sm:text-[10px] {{ Request::routeIs('jadwal.index') ? 'bg-emerald-100 text-emerald-950 shadow-sm ring-1 ring-inset ring-emerald-200' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900' }}">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 2v4m8-4v4M3 9h18M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2Zm3 9h3m-3 4h8"/></svg>
                        <span class="truncate">Jadwal</span>
                    </a>
                    <a href="{{ route('admin.pakan.index') }}" @if(Request::routeIs('admin.pakan.*')) aria-current="page" @endif aria-label="Persediaan Pakan" title="Persediaan Pakan" class="flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 text-[8px] font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 sm:px-2 sm:text-[10px] {{ Request::routeIs('admin.pakan.*') ? 'bg-emerald-100 text-emerald-950 shadow-sm ring-1 ring-inset ring-emerald-200' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900' }}">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9ZM4.5 7.8 12 12l7.5-4.2M12 12v8.5"/></svg>
                        <span class="truncate">Pakan</span>
                    </a>
                    <a href="{{ route('dwh.index') }}" @if(Request::routeIs('dwh.index')) aria-current="page" @endif aria-label="Analitik" title="Analitik" class="flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 text-[8px] font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 sm:px-2 sm:text-[10px] {{ Request::routeIs('dwh.index') ? 'bg-emerald-100 text-emerald-950 shadow-sm ring-1 ring-inset ring-emerald-200' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900' }}">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V9m5 10V5m5 14v-7m5 7V3M2 21h20"/></svg>
                        <span>Analitik</span>
                    </a>
                    <a href="{{ route('admin.petugas.index') }}" @if(Request::routeIs('admin.petugas.*')) aria-current="page" @endif aria-label="Petugas" title="Petugas" class="flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 text-[8px] font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 sm:px-2 sm:text-[10px] {{ Request::routeIs('admin.petugas.*') ? 'bg-emerald-100 text-emerald-950 shadow-sm ring-1 ring-inset ring-emerald-200' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900' }}">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm10 10v-2a4 4 0 0 0-3-3.87m-1-11.96a4 4 0 0 1 0 7.75"/></svg>
                        <span>Petugas</span>
                    </a>
                    <a href="{{ route('profil') }}" @if(Request::routeIs('profil')) aria-current="page" @endif aria-label="Profil" title="Profil" class="flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 text-[8px] font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 sm:px-2 sm:text-[10px] {{ Request::routeIs('profil') ? 'bg-emerald-100 text-emerald-950 shadow-sm ring-1 ring-inset ring-emerald-200' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900' }}">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 0 0-16 0m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/></svg>
                        <span>Profil</span>
                    </a>
                </div>
            </nav>
        </div>
        </div>
    @endif

</body>
</html>