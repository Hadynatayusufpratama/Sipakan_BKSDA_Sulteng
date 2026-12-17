<?php

namespace App\Http\Controllers;

use App\Models\JadwalPakan;
use App\Models\Pakan;
use App\Models\PakanLog;
use App\Models\PorsiStandar;
use App\Models\Satwa;
use App\Models\User;
use App\Services\SatwaCheckpointQr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class PetugasController extends Controller
{
    private const CHECKPOINT_SESSION_KEY = 'petugas_checkpoint_scans';

    public function dashboard(Request $request)
    {
        $validated = $request->validate([
            'filter_bulan' => 'nullable|date_format:Y-m',
            'filter_status' => 'nullable|in:all,pending,completed,missed',
            'tab' => 'nullable|in:home,tugas',
        ]);
        $activeTab = $validated['tab'] ?? 'home';
        $nowWita = Carbon::now('Asia/Makassar');
        $filterBulan = $validated['filter_bulan'] ?? $nowWita->format('Y-m');
        $witaTime = $nowWita->format('H:i');
        $activeSession = null;
        foreach (JadwalPakan::SESSIONS as $session => $times) {
            if ($witaTime >= $times['start'] && $witaTime < $times['deadline']) {
                $activeSession = $session;
                break;
            }
        }
        $today = $nowWita->toDateString();
        $deadlineHariIni = $nowWita->copy()->endOfDay();
        $todayLabel = $nowWita->copy()->locale('id')->translatedFormat('l, d F Y');
        $awalBulan = Carbon::createFromFormat('!Y-m', $filterBulan, 'Asia/Makassar')->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $filterStatus = $activeTab === 'tugas'
            ? ($validated['filter_status'] ?? 'all')
            : 'all';
        $todayIsInSelectedMonth = $today >= $awalBulan->toDateString()
            && $today <= $akhirBulan->toDateString();
        $showDailyTaskNotice = $activeTab === 'tugas'
            && $todayIsInSelectedMonth
            && in_array($filterStatus, ['all', 'pending'], true);
        $jadwalTugas = collect();
        $jadwalBulanan = collect();
        $totalTugasBulanan = 0;
        $tugasSelesaiBulanan = 0;
        $totalBelumDiberiMakanBulanan = 0;
        $totalTidakSelesaiBulanan = 0;
        if ($activeTab === 'tugas') {
            $jadwalBulananQuery = JadwalPakan::with(['satwa.porsiStandar.pakan', 'pakan', 'izinPetugas'])
                ->where('user_id', $request->user()->id)
                ->whereBetween('tanggal_tugas', [$awalBulan->toDateString(), $akhirBulan->toDateString()]);
            $totalTugasBulanan = (clone $jadwalBulananQuery)->count();
            $tugasSelesaiBulanan = (clone $jadwalBulananQuery)->where('status', 'Selesai')->count();
            $totalBelumDiberiMakanBulanan = (clone $jadwalBulananQuery)
                ->where('status', 'Pending')
                ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
                ->whereDate('tanggal_tugas', '>=', $today)
                ->count();
            $totalTidakSelesaiBulanan = (clone $jadwalBulananQuery)
                ->where('status', 'Pending')
                ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
                ->whereDate('tanggal_tugas', '<', $today)
                ->count();
            if ($todayIsInSelectedMonth && $filterStatus !== 'missed') {
                $jadwalTugasQuery = JadwalPakan::with(['satwa.porsiStandar.pakan', 'user', 'pakan', 'izinPetugas'])
                    ->where('user_id', $request->user()->id)
                    ->whereDate('tanggal_tugas', $today);
                if ($filterStatus === 'pending') {
                    $jadwalTugasQuery->where('status', 'Pending');
                    $jadwalTugasQuery->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'));
                } elseif ($filterStatus === 'completed') {
                    $jadwalTugasQuery->where('status', 'Selesai');
                }
                $jadwalTugas = $jadwalTugasQuery
                    ->orderByRaw("CASE LOWER(sesi) WHEN 'pagi' THEN 0 WHEN 'sore' THEN 1 ELSE 2 END")
                    ->orderBy('status')
                    ->orderBy('id')
                    ->get();
            }
            $jadwalBulananFilteredQuery = clone $jadwalBulananQuery;
            if ($filterStatus === 'pending') {
                $jadwalBulananFilteredQuery->where('status', 'Pending')
                    ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
                    ->whereDate('tanggal_tugas', '>=', $today);
            } elseif ($filterStatus === 'completed') {
                $jadwalBulananFilteredQuery->where('status', 'Selesai');
            } elseif ($filterStatus === 'missed') {
                $jadwalBulananFilteredQuery->where('status', 'Pending')
                    ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
                    ->whereDate('tanggal_tugas', '<', $today);
            }
            $jadwalBulanan = $jadwalBulananFilteredQuery
                ->orderBy('tanggal_tugas')
                ->orderByRaw("CASE LOWER(sesi) WHEN 'pagi' THEN 0 WHEN 'sore' THEN 1 ELSE 2 END")
                ->orderBy('id')
                ->get();
        }
        $filterBulanLabel = $awalBulan->locale('id')->translatedFormat('F Y');

        $jadwalHariIni = JadwalPakan::with(['satwa.porsiStandar.pakan', 'pakan', 'izinPetugas'])
            ->where('user_id', $request->user()->id)
            ->whereDate('tanggal_tugas', $today)
            ->orderByRaw("CASE LOWER(sesi) WHEN 'pagi' THEN 0 WHEN 'sore' THEN 1 ELSE 2 END")
            ->orderBy('status')
            ->orderBy('id')
            ->get();
        $jadwalPagi = $jadwalHariIni
            ->filter(fn (JadwalPakan $jadwal) => strtolower($jadwal->sesi ?? '') === 'pagi')
            ->values();
        $jadwalSore = $jadwalHariIni
            ->filter(fn (JadwalPakan $jadwal) => strtolower($jadwal->sesi ?? '') === 'sore')
            ->values();
        $totalTugas = $jadwalHariIni->count();
        $allTasksCompletedToday = $jadwalHariIni->isNotEmpty()
            && $jadwalHariIni->every(fn (JadwalPakan $jadwal) => $jadwal->status === 'Selesai' || $jadwal->hasApprovedLeave());
        $soreSatwaIds = $jadwalSore
            ->pluck('satwa_id')
            ->unique()
            ->values();
        $morningStatusBySatwa = $soreSatwaIds->isEmpty()
            ? []
            : JadwalPakan::query()
                ->whereDate('tanggal_tugas', $today)
                ->forSession(JadwalPakan::SESSION_PAGI)
                ->whereIn('satwa_id', $soreSatwaIds)
                ->pluck('status', 'satwa_id')
                ->all();
        $pendingTasksToday = $showDailyTaskNotice
            ? JadwalPakan::with(['satwa', 'izinPetugas'])
                ->where('user_id', $request->user()->id)
                ->whereDate('tanggal_tugas', $today)
                ->where('status', 'Pending')
                ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
                ->orderByRaw("CASE LOWER(sesi) WHEN 'pagi' THEN 0 WHEN 'sore' THEN 1 ELSE 2 END")
                ->orderBy('id')
                ->get()
            : collect();
        $pakans = Pakan::query()->orderBy('nama_pakan')->get();
        $homePakans = $pakans
            ->sortBy(fn (Pakan $pakan) => $pakan->isLowStock() ? 0 : 1)
            ->take(3)
            ->values();
        $pakanMenipisCount = $pakans->filter(fn (Pakan $pakan) => $pakan->isLowStock())->count();
        $pakanKritisCount = $pakans->filter(fn (Pakan $pakan) => $pakan->stockStatus() === 'kritis')->count();
        $ringkasanSatwa = Satwa::query()
            ->where('is_active', true)
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(jumlah_ekor), 0) as total_ekor')
            ->first();
        $totalSatwa = (int) ($ringkasanSatwa?->total ?? 0);
        $totalEkor = (int) ($ringkasanSatwa?->total_ekor ?? 0);
        $totalPetugas = User::query()
            ->where('role', 'petugas')
            ->where('is_active', true)
            ->whereNotNull('approved_at')
            ->count();
        $checkpointSessionKey = self::CHECKPOINT_SESSION_KEY . '_' . $request->user()->id;
        $pendingTaskIds = $jadwalTugas
            ->where('status', 'Pending')
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
        $checkpointScans = $activeTab === 'tugas'
            ? array_intersect_key(
                session($checkpointSessionKey, []),
                array_fill_keys($pendingTaskIds, true)
            )
            : [];

        foreach ($checkpointScans as $taskId => $scannedAt) {
            $checkpointScans[$taskId] = Carbon::parse($scannedAt);
        }

        return view('petugas.dashboard', compact(
            'jadwalTugas',
            'jadwalBulanan',
            'jadwalHariIni',
            'jadwalPagi',
            'jadwalSore',
            'today',
            'todayLabel',
            'deadlineHariIni',
            'filterBulan',
            'filterBulanLabel',
            'activeTab',
            'activeSession',
            'allTasksCompletedToday',
            'morningStatusBySatwa',
            'totalTugasBulanan',
            'tugasSelesaiBulanan',
            'totalBelumDiberiMakanBulanan',
            'totalTidakSelesaiBulanan',
            'filterStatus',
            'showDailyTaskNotice',
            'totalTugas',
            'checkpointScans',
            'pendingTasksToday',
            'pakans',
            'homePakans',
            'pakanMenipisCount',
            'pakanKritisCount',
            'totalSatwa',
            'totalEkor',
            'totalPetugas'
        ));
    }

    public function satwaIndex()
    {
        $satwa = Satwa::query()
            ->where('is_active', true)
            ->with('kematian')
            ->orderBy('nama_satwa')
            ->get();

        return view('petugas.satwa', compact('satwa'));
    }

    public function lookupCage(Request $request, SatwaCheckpointQr $checkpointQr): JsonResponse
    {
        $validated = $request->validate([
            'payload' => 'required|string|max:2048',
        ]);
        $payload = trim($validated['payload']);
        $satwaId = $checkpointQr->satwaIdFromPayload($payload)
            ?? $this->satwaIdFromLookupPayload($payload);

        if ($satwaId === null) {
            return response()->json([
                'message' => 'Kode tidak dikenali. Masukkan ID kandang/satwa atau pindai QR resmi.',
            ], 422);
        }

        $satwa = Satwa::query()
            ->where('is_active', true)
            ->find($satwaId);

        if (! $satwa) {
            return response()->json([
                'message' => 'Kandang tidak ditemukan atau satwa sudah tidak aktif.',
            ], 404);
        }

        $today = Carbon::now('Asia/Makassar')->toDateString();
        $todaySchedules = JadwalPakan::query()
            ->where('satwa_id', $satwa->id)
            ->whereDate('tanggal_tugas', $today)
            ->get();
        $mySchedules = $todaySchedules
            ->where('user_id', $request->user()->id);
        $sessionDetails = collect(JadwalPakan::SESSIONS)
            ->map(function (array $times, string $session) use ($todaySchedules, $request) {
                $schedule = $todaySchedules->firstWhere('sesi', $session);
                $assignedToMe = $schedule
                    && (int) $schedule->user_id === (int) $request->user()->id;

                return [
                    'name' => $session,
                    'start' => $times['start'],
                    'deadline' => $times['deadline'],
                    'status' => $schedule
                        ? ($assignedToMe ? $schedule->display_status : 'Ditugaskan ke petugas lain')
                        : 'Tidak ada jadwal',
                    'assigned_to_me' => $assignedToMe,
                    'task_url' => $assignedToMe
                        ? route('petugas.dashboard', ['tab' => 'tugas']).'#task-'.$schedule->id
                        : null,
                ];
            })
            ->values()
            ->all();

        $statusJadwal = $mySchedules->isNotEmpty()
            ? 'Kandang dijadwalkan untuk Anda hari ini.'
            : ($todaySchedules->isNotEmpty()
                ? 'Kandang dijadwalkan, tetapi bukan untuk Anda hari ini.'
                : 'Tidak ada jadwal kandang hari ini.');

        return response()->json([
            'kandang_id' => (int) $satwa->id,
            'nama_satwa' => $satwa->nama_satwa,
            'jenis_satwa' => $satwa->kategori,
            'jumlah_ekor' => (int) $satwa->jumlah_ekor,
            'status_jadwal' => $statusJadwal,
            'assigned_to_me_today' => $mySchedules->isNotEmpty(),
            'sessions' => $sessionDetails,
        ]);
    }

    public function riwayat(Request $request)
    {
        $filterValidator = Validator::make($request->query(), [
            'filter_bulan' => 'nullable|date_format:Y-m',
            'filter_tanggal' => 'nullable|date_format:Y-m-d',
        ]);
        $filterError = null;
        if ($filterValidator->fails()) {
            $filterError = 'Format filter bulan atau tanggal tidak valid. Silakan pilih ulang.';
            $validated = [];
        } else {
            $validated = $filterValidator->validated();
        }

        $filterBulan = $validated['filter_bulan'] ?? Carbon::now('Asia/Makassar')->format('Y-m');
        $awalBulan = Carbon::createFromFormat('!Y-m', $filterBulan, 'Asia/Makassar')->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $filterTanggal = $validated['filter_tanggal'] ?? '';

        if ($filterTanggal !== ''
            && Carbon::createFromFormat('!Y-m-d', $filterTanggal)->format('Y-m') !== $filterBulan) {
            $filterError = 'Tanggal yang dipilih harus berada dalam bulan yang sama. Menampilkan semua tanggal pada bulan terpilih.';
            $filterTanggal = '';
        }

        $riwayatTugas = JadwalPakan::with(['satwa', 'pakan'])
            ->where('status', 'Selesai')
            ->where('user_id', $request->user()->id)
            ->whereBetween('tanggal_tugas', [$awalBulan->toDateString(), $akhirBulan->toDateString()])
            ->when($filterTanggal !== '', fn ($query) => $query->whereDate('tanggal_tugas', $filterTanggal))
            ->orderByDesc('tanggal_tugas')
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        $filterBulanLabel = $awalBulan->locale('id')->translatedFormat('F Y');

        return view('petugas.riwayat', compact(
            'riwayatTugas',
            'filterBulan',
            'filterTanggal',
            'filterBulanLabel',
            'awalBulan',
            'akhirBulan',
            'filterError'
        ));
    }

    public function profil()
    {
        return view('petugas.profil');
    }

    public function checkpoint(Request $request, SatwaCheckpointQr $checkpointQr): JsonResponse
    {
        $validated = $request->validate([
            'task_id' => 'required|integer|min:1',
            'qr_payload' => 'required|string|max:512',
        ]);
        $satwaId = $checkpointQr->satwaIdFromPayload($validated['qr_payload']);

        if ($satwaId === null) {
            return response()->json(['message' => 'QR Satwa tidak valid.'], 422);
        }

        $today = Carbon::now('Asia/Makassar')->toDateString();

        $checkpointSessionKey = self::CHECKPOINT_SESSION_KEY . '_' . $request->user()->id;
        $sessionScans = session($checkpointSessionKey, []);
        $checkpointResult = DB::transaction(function () use ($validated, $satwaId, $today, $request, $sessionScans) {
            $jadwal = JadwalPakan::query()
                ->with(['satwa', 'izinPetugas'])
                ->where('satwa_id', $satwaId)
                ->where('user_id', $request->user()->id)
                ->where('status', 'Pending')
                ->whereKey($validated['task_id'])
                ->whereDate('tanggal_tugas', '<=', $today)
                ->lockForUpdate()
                ->first();

            if (! $jadwal || $jadwal->hasApprovedLeave() || ! $jadwal->satwa?->is_active) {
                return null;
            }

            $scannedAt = isset($sessionScans[$jadwal->id])
                ? Carbon::parse($sessionScans[$jadwal->id])
                : now();

            if (! isset($sessionScans[$jadwal->id])) {
                if (Schema::hasColumn('jadwal_pakan', 'checkpoint_at')) {
                    $jadwal->checkpoint_at = $scannedAt;
                    $jadwal->save();
                } else {
                    $jadwal->touch();
                }
            }

            return [$jadwal->fresh('satwa'), $scannedAt];
        });

        if (! $checkpointResult) {
            $message = 'Jadwal pakan untuk satwa ini belum didistribusikan hari ini.';

            return response()->json([
                'message' => $message,
                'errors' => ['task_id' => [$message]],
            ], 422);
        }

        [$jadwal, $scannedAt] = $checkpointResult;
        $sessionScans[$jadwal->id] = $scannedAt->toIso8601String();
        session()->put($checkpointSessionKey, $sessionScans);

        return response()->json([
            'task_id' => $jadwal->id,
            'satwa_name' => $jadwal->satwa?->nama_satwa ?? 'Satwa',
            'scanned_at' => $scannedAt->toIso8601String(),
            'scanned_at_display' => $scannedAt->format('d/m/Y H:i:s'),
        ]);
    }

    public function updateLaporan(Request $request, $id)
    {
        $userId = $request->user()->id;
        $reportSchedule = JadwalPakan::query()
            ->with('izinPetugas')
            ->where('user_id', $userId)
            ->find($id);
        if (! $reportSchedule) {
            abort(404);
        }

        if ($this->hasReportForSameSession($reportSchedule)) {
            return redirect()
                ->route('petugas.dashboard', ['tab' => 'tugas'])
                ->withErrors([
                    'laporan' => 'Laporan untuk satwa ini pada sesi '.$reportSchedule->sesi.' tanggal '
                        .Carbon::parse($reportSchedule->tanggal_tugas, 'Asia/Makassar')->format('d/m/Y')
                        .' sudah pernah dikirim.',
                ]);
        }
        if ($reportSchedule->hasApprovedLeave()) {
            return redirect()
                ->route('petugas.dashboard', ['tab' => 'tugas'])
                ->withErrors(['laporan' => 'Jadwal telah dibatalkan dari tugas aktif karena izin petugas disetujui.']);
        }

        $hasPakans = Pakan::exists();
        $validated = $request->validate([
            'catatan_petugas' => 'required|string|max:2000',
            'bukti_fotos' => 'sometimes|nullable|array|max:5',
            'bukti_fotos.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
            'bukti_dokumen' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'pakan_id' => [$hasPakans ? 'required' : 'nullable', 'integer', 'exists:pakans,id'],
            'jumlah_pakan' => [
                $hasPakans ? 'required' : 'nullable',
                'numeric',
                'min:0.01',
                'decimal:0,2',
            ],
        ]);

        $checkpointSessionKey = self::CHECKPOINT_SESSION_KEY . '_' . $userId;
        $sessionScans = session($checkpointSessionKey, []);

        if (! isset($sessionScans[$id])) {
            abort(404);
        }

        $photoPaths = [];
        $documentPath = null;
        try {
            foreach ($request->file('bukti_fotos', []) as $photo) {
                $photoPath = $photo->store('bukti_pakan', 'public');
                if ($photoPath === false) {
                    throw new RuntimeException('Bukti foto gagal disimpan.');
                }

                $photoPaths[] = $photoPath;
            }
            if ($request->hasFile('bukti_dokumen')) {
                $documentPath = $request->file('bukti_dokumen')->store('bukti_pakan/dokumen', 'public');
                if ($documentPath === false) {
                    $documentPath = null;
                    throw new RuntimeException('Dokumen laporan gagal disimpan.');
                }
            }
        } catch (Throwable $exception) {
            foreach ($photoPaths as $storedPath) {
                if (! Storage::disk('public')->delete($storedPath)) {
                    Log::error('Bukti foto gagal dibersihkan setelah proses unggah tidak lengkap.', [
                        'path' => $storedPath,
                        'jadwal_id' => $id,
                    ]);
                }
            }
            if ($documentPath !== null && ! Storage::disk('public')->delete($documentPath)) {
                Log::error('Dokumen laporan gagal dibersihkan setelah proses unggah tidak lengkap.', [
                    'path' => $documentPath,
                    'jadwal_id' => $id,
                ]);
            }

            throw $exception;
        }

        try {
            [$oldPhotoPaths, $oldDocumentPath] = DB::transaction(function () use ($id, $validated, $photoPaths, $documentPath, $userId, $request, $reportSchedule) {
                $satwa = Satwa::query()->lockForUpdate()->findOrFail($reportSchedule->satwa_id);
                if (! $satwa->is_active) {
                    throw ValidationException::withMessages([
                        'laporan' => 'Satwa tidak aktif sehingga laporan pemberian pakan tidak dapat dikirim.',
                    ]);
                }
                $jadwal = JadwalPakan::query()
                    ->with(['satwa.porsiStandar', 'izinPetugas'])
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($jadwal->status !== 'Pending') {
                    throw ValidationException::withMessages([
                        'laporan' => 'Laporan untuk jadwal ini sudah pernah dikirim.',
                    ]);
                }
                if ($jadwal->hasApprovedLeave()) {
                    throw ValidationException::withMessages([
                        'laporan' => 'Jadwal telah dibatalkan dari tugas aktif karena izin petugas disetujui.',
                    ]);
                }

                if ($jadwal->tanggal_tugas > Carbon::now('Asia/Makassar')->toDateString()) {
                    abort(404);
                }

                if ($this->hasReportForSameSession($jadwal)) {
                    throw ValidationException::withMessages([
                        'laporan' => 'Laporan untuk satwa ini pada sesi '.$jadwal->sesi.' tanggal '
                            .Carbon::parse($jadwal->tanggal_tugas, 'Asia/Makassar')->format('d/m/Y')
                            .' sudah pernah dikirim.',
                    ]);
                }

                $oldPhotoPaths = $jadwal->foto_laporan;
                $oldDocumentPath = $jadwal->bukti_dokumen;
                $pakan = null;
                $recommendedPortion = null;
                $weightSnapshot = $satwa->berat_kg;
                $reportedAt = Carbon::now('Asia/Makassar');

                if (! empty($validated['pakan_id'])) {
                    $pakan = Pakan::query()->lockForUpdate()->findOrFail($validated['pakan_id']);
                    $standard = PorsiStandar::query()
                        ->where('satwa_id', $satwa->id)
                        ->where('pakan_id', $pakan->id)
                        ->where('sesi', $jadwal->sesi)
                        ->first();
                    if ($standard !== null && $weightSnapshot !== null) {
                        $recommendedPortion = (float) $standard->jumlah
                            * (float) $weightSnapshot
                            * (int) $satwa->jumlah_ekor;
                    }
                    $stokDalamSatuanTerkecil = (int) round((float) $pakan->jumlah_stok * 100);
                    $jumlahDalamSatuanTerkecil = (int) round((float) $validated['jumlah_pakan'] * 100);

                    if ($jumlahDalamSatuanTerkecil > $stokDalamSatuanTerkecil) {
                        throw ValidationException::withMessages([
                            'jumlah_pakan' => "Stok {$pakan->nama_pakan} tidak mencukupi. Sisa stok {$pakan->formatQuantity($pakan->jumlah_stok)}.",
                        ]);
                    }

                    $pakan->jumlah_stok = number_format(
                        ($stokDalamSatuanTerkecil - $jumlahDalamSatuanTerkecil) / 100,
                        2,
                        '.',
                        ''
                    );
                    $pakan->save();

                    PakanLog::create([
                        'pakan_id' => $pakan->id,
                        'user_id' => $userId,
                        'jadwal_pakan_id' => $jadwal->id,
                        'nama_pakan' => $pakan->nama_pakan,
                        'satuan' => $pakan->satuan,
                        'jenis_transaksi' => 'pengurangan',
                        'jumlah_berkurang' => $validated['jumlah_pakan'],
                        'jumlah_masuk' => 0,
                        'sisa_stok_setelah' => $pakan->jumlah_stok,
                        'nama_petugas' => $request->user()->name,
                        'nama_satwa' => $jadwal->satwa?->nama_satwa,
                        'sumber' => 'Laporan pemberian pakan',
                        'catatan' => $validated['catatan_petugas'],
                        'sesi' => $jadwal->sesi,
                        'verified_at' => $reportedAt,
                        'berat_satwa_kg' => $weightSnapshot,
                        'porsi_rekomendasi' => $recommendedPortion,
                        'created_at' => $reportedAt,
                        'updated_at' => $reportedAt,
                    ]);
                }

                $jadwal->update([
                    'status' => 'Selesai',
                    'reported_at' => $reportedAt,
                    'catatan_petugas' => $validated['catatan_petugas'],
                    'bukti_foto' => $photoPaths[0] ?? null,
                    'bukti_fotos' => $photoPaths,
                    'bukti_dokumen' => $documentPath,
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                    'pakan_id' => $pakan?->id,
                    'jumlah_pakan' => $pakan ? $validated['jumlah_pakan'] : null,
                    'berat_satwa_kg' => $weightSnapshot,
                    'porsi_rekomendasi' => $recommendedPortion,
                ]);

                return [$oldPhotoPaths, $oldDocumentPath];
            });
        } catch (Throwable $exception) {
            foreach ($photoPaths as $photoPath) {
                if (! Storage::disk('public')->delete($photoPath)) {
                    Log::error('Bukti foto gagal dibersihkan setelah laporan gagal disimpan.', [
                        'path' => $photoPath,
                        'jadwal_id' => $id,
                    ]);
                }
            }
            if ($documentPath !== null && ! Storage::disk('public')->delete($documentPath)) {
                Log::error('Dokumen laporan gagal dibersihkan setelah laporan gagal disimpan.', [
                    'path' => $documentPath,
                    'jadwal_id' => $id,
                ]);
            }

            throw $exception;
        }

        unset($sessionScans[$id]);

        if ($sessionScans === []) {
            session()->forget($checkpointSessionKey);
        } else {
            session()->put($checkpointSessionKey, $sessionScans);
        }

        foreach (array_diff($oldPhotoPaths, $photoPaths) as $oldPhotoPath) {
            if (! Storage::disk('public')->delete($oldPhotoPath)) {
                Log::warning('Bukti foto laporan sebelumnya tidak dapat dihapus.', [
                    'path' => $oldPhotoPath,
                    'jadwal_id' => $id,
                ]);
            }
            if ($oldDocumentPath && $oldDocumentPath !== $documentPath
                && ! Storage::disk('public')->delete($oldDocumentPath)) {
                Log::warning('Dokumen laporan sebelumnya tidak dapat dihapus.', [
                    'path' => $oldDocumentPath,
                    'jadwal_id' => $id,
                ]);
            }
        }

        return redirect()
            ->route('petugas.dashboard', ['tab' => 'tugas'])
            ->with('success', 'Laporan pakan berhasil dikirim ke Admin!');
    }

    private function satwaIdFromLookupPayload(string $payload): ?int
    {
        $decoded = json_decode($payload, true);

        if (is_array($decoded)) {
            $satwaId = $this->findSatwaIdInLookupData($decoded);
            if ($satwaId !== null) {
                return $satwaId;
            }
        }

        return $this->satwaIdFromLookupReference($payload);
    }

    private function hasReportForSameSession(JadwalPakan $schedule): bool
    {
        if ($schedule->status === 'Selesai') {
            return true;
        }

        $session = JadwalPakan::normalizeSession($schedule->sesi);
        if ($session === null) {
            return false;
        }

        return JadwalPakan::query()
            ->where('satwa_id', $schedule->satwa_id)
            ->whereDate('tanggal_tugas', $schedule->tanggal_tugas)
            ->where('status', 'Selesai')
            ->where('id', '<>', $schedule->id)
            ->forSession($session)
            ->exists();
    }

    private function findSatwaIdInLookupData(array $data): ?int
    {
        $identifierKeys = [
            'satwa_id',
            'satwaid',
            'animal_id',
            'animalid',
            'kandang_id',
            'kandangid',
            'cage_id',
            'cageid',
            'kode_kandang',
            'kodekandang',
            'cage_code',
            'cagecode',
            'barcode',
            'code',
            'kode',
            'id',
            'payload',
            'data',
            'url',
            'q',
        ];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), $identifierKeys, true)) {
                if (is_string($value) || is_int($value)) {
                    $satwaId = $this->satwaIdFromLookupReference((string) $value);
                    if ($satwaId !== null) {
                        return $satwaId;
                    }
                }
            }

            if (is_array($value)) {
                $satwaId = $this->findSatwaIdInLookupData($value);
                if ($satwaId !== null) {
                    return $satwaId;
                }
            }
        }

        return null;
    }

    private function satwaIdFromLookupReference(string $reference): ?int
    {
        $reference = trim($reference);
        if ($reference === '') {
            return null;
        }

        if (preg_match('/^#?(\d+)$/', $reference, $matches) === 1) {
            $satwaId = (int) $matches[1];

            return $satwaId > 0 ? $satwaId : null;
        }

        $decoded = json_decode($reference, true);
        if (is_array($decoded)) {
            $satwaId = $this->findSatwaIdInLookupData($decoded);
            if ($satwaId !== null) {
                return $satwaId;
            }
        }

        $url = parse_url($reference);
        if (is_array($url)) {
            if (isset($url['query'])) {
                parse_str($url['query'], $query);
                $satwaId = $this->findSatwaIdInLookupData($query);
                if ($satwaId !== null) {
                    return $satwaId;
                }
            }

            if (isset($url['path'])
                && preg_match('~/(?:satwa|animal|kandang|cage)/(\d+)(?:/|$)~i', $url['path'], $matches) === 1) {
                $satwaId = (int) $matches[1];

                return $satwaId > 0 ? $satwaId : null;
            }
        }

        if (preg_match(
            '~(?:^|[^A-Za-z0-9])(?:satwa|animal|kandang|cage|kdg|id)[\s_:/#=-]*(\d+)(?!\d)~i',
            $reference,
            $matches
        ) === 1) {
            $satwaId = (int) $matches[1];

            return $satwaId > 0 ? $satwaId : null;
        }

        $urlDecoded = rawurldecode($reference);

        return $urlDecoded !== $reference
            ? $this->satwaIdFromLookupReference($urlDecoded)
            : null;
    }
}