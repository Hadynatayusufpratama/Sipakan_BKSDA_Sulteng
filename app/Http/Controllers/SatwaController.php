<?php

namespace App\Http\Controllers;

use App\Models\JadwalPakan;
use App\Models\Pakan;
use App\Models\PakanLog;
use App\Models\Satwa;
use App\Models\User;
use App\Services\FeedingSessionResolver;
use App\Services\MonthlyFeedingScheduleGenerator;
use App\Services\SatwaCheckpointQr;
use App\Services\WhatsAppLinkGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SatwaController extends Controller
{
    public function index(SatwaCheckpointQr $checkpointQr)
    {
        $satwa = Satwa::query()
            ->with(['kematian.user', 'jadwalPakan:id,satwa_id'])
            ->orderBy('nama_satwa')
            ->get();
        $qrPayloads = $satwa->mapWithKeys(
            fn (Satwa $item) => [$item->id => $checkpointQr->payloadFor($item)]
        );

        return view('satwa.index', compact('satwa', 'qrPayloads'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_satwa' => 'required|string|max:255',
            'asal_usul_satwa' => 'nullable|string|max:2000',
            'kategori' => 'required|string|max:255',
            'jumlah_ekor' => 'required|integer|min:1',
            'berat_kg' => 'nullable|numeric|gt:0|decimal:0,2',
            'is_active' => 'sometimes|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : true;

        Satwa::create($validated);

        return redirect()->back()->with('success', 'Data satwa berhasil ditambahkan!');
    }

    public function update(Request $request, Satwa $satwa)
    {
        $validated = $request->validate([
            'nama_satwa' => 'required|string|max:255',
            'asal_usul_satwa' => 'nullable|string|max:2000',
            'kategori' => 'required|string|max:255',
            'jumlah_ekor' => $satwa->jumlah_ekor > 0
                ? 'required|integer|min:1'
                : 'required|integer|in:0',
            'berat_kg' => 'nullable|numeric|gt:0|decimal:0,2',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }
        if ((int) $satwa->jumlah_ekor === 0) {
            $validated['is_active'] = false;
        }

        $satwa->update($validated);

        return redirect()->back()->with('success', 'Data satwa berhasil diperbarui!');
    }

    public function destroy(Satwa $satwa)
    {
        if ($satwa->jadwalPakan()->exists() || $satwa->kematian()->exists()) {
            $satwa->update(['is_active' => false]);

            return redirect()->back()->with(
                'success',
                'Satwa memiliki riwayat operasional dan tidak dihapus; statusnya dinonaktifkan agar riwayat tetap utuh.'
            );
        }

        $photoPaths = DB::transaction(function () use ($satwa) {
            $photoPaths = JadwalPakan::where('satwa_id', $satwa->id)
                ->get()
                ->flatMap(fn (JadwalPakan $jadwal) => $jadwal->foto_laporan)
                ->unique()
                ->values()
                ->all();

            $satwa->delete();

            return $photoPaths;
        });

        foreach ($photoPaths as $photoPath) {
            if (! Storage::disk('public')->delete($photoPath)) {
                Log::warning('Bukti laporan tidak dapat dihapus setelah data satwa dihapus.', [
                    'path' => $photoPath,
                    'satwa_id' => $satwa->id,
                ]);
            }
        }

        return redirect()->back()->with('success', 'Data satwa berhasil dihapus.');
    }

    public function dashboard()
    {
        $totalSatwa = Satwa::count();

        $bulanIni = Carbon::now()->startOfMonth();
        $awalBulan = $bulanIni->toDateString();
        $akhirBulan = $bulanIni->copy()->endOfMonth()->toDateString();
        $jadwalBulanan = JadwalPakan::query()
            ->whereBetween('tanggal_tugas', [$awalBulan, $akhirBulan]);
        $totalJadwalBulanIni = (clone $jadwalBulanan)->count();
        $totalLaporanSelesaiBulanIni = (clone $jadwalBulanan)
            ->where('status', 'Selesai')
            ->count();
        $totalBelumDiberiMakanBulanIni = (clone $jadwalBulanan)
            ->where('status', 'Pending')
                ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
            ->whereDate('tanggal_tugas', '>=', today()->toDateString())
            ->count();
        $totalTidakSelesaiBulanIni = (clone $jadwalBulanan)
            ->where('status', 'Pending')
                ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
            ->whereDate('tanggal_tugas', '<', today()->toDateString())
            ->count();
        $persentaseSelesaiBulanIni = $totalJadwalBulanIni > 0
            ? round(($totalLaporanSelesaiBulanIni / $totalJadwalBulanIni) * 100)
            : 0;
        $pakans = Pakan::query()
            ->orderBy('nama_pakan')
            ->get();
        $forecastNow = now();
        $forecastDays = max($forecastNow->day, 1);
        $usageByPakan = PakanLog::query()
            ->whereNotNull('pakan_id')
            ->where('jenis_transaksi', 'pengurangan')
            ->whereBetween('created_at', [$forecastNow->copy()->startOfMonth(), $forecastNow])
            ->selectRaw('pakan_id, SUM(jumlah_berkurang) as total_used')
            ->groupBy('pakan_id')
            ->pluck('total_used', 'pakan_id');
        $pakans->each(function (Pakan $pakan) use ($usageByPakan, $forecastDays) {
            $rataRata = (float) $usageByPakan->get($pakan->id, 0) / $forecastDays;
            $pakan->setAttribute('rata_rata', $rataRata);
            $pakan->setAttribute(
                'stok_sisa_hari',
                $rataRata > 0 ? (float) $pakan->jumlah_stok / $rataRata : null
            );
        });
        $totalPakanMenipis = $pakans
            ->filter(fn (Pakan $pakan) => $pakan->isLowStock())
            ->count();
        $totalPakanKritis = $pakans
            ->filter(fn (Pakan $pakan) => $pakan->stockStatus() === 'kritis')
            ->count();
        $bulanIniLabel = $bulanIni->locale('id')->translatedFormat('F Y');

        $jadwalHariIni = JadwalPakan::with(['satwa', 'user', 'izinPetugas'])
            ->whereDate('tanggal_tugas', now()->toDateString())
            ->get();

        return view('dashboard', compact(
            'totalSatwa',
            'jadwalHariIni',
            'bulanIniLabel',
            'totalJadwalBulanIni',
            'totalLaporanSelesaiBulanIni',
            'totalBelumDiberiMakanBulanIni',
            'totalTidakSelesaiBulanIni',
            'persentaseSelesaiBulanIni',
            'totalPakanMenipis',
            'totalPakanKritis',
            'pakans'
        ));
    }

    public function riwayat()
    {
        $riwayat = JadwalPakan::with(['satwa', 'user', 'pakan'])
            ->where('status', 'Selesai')
            ->orderByDesc('updated_at')
            ->get();

        return view('riwayat', compact('riwayat'));
    }

    public function profil()
    {
        return view('profil');
    }

    // --- FITUR ADMIN & USER (JADWAL & LAPORAN) ---
    public function jadwalIndex(Request $request, WhatsAppLinkGenerator $whatsAppLinkGenerator)
    {
        $validated = $request->validate([
            'filter_bulan' => 'nullable|date_format:Y-m',
            'filter_tanggal' => 'nullable|date_format:Y-m-d',
            'filter_dari' => 'nullable|date_format:Y-m-d',
            'filter_sampai' => 'nullable|date_format:Y-m-d|after_or_equal:filter_dari',
            'filter_petugas_id' => 'nullable|integer|exists:users,id',
            'filter_satwa_id' => 'nullable|integer|exists:satwa,id',
            'filter_status' => 'nullable|in:all,pending,completed,missed',
            'tab' => 'nullable|in:all,pending,completed,missed,generation',
        ]);

        $activeTab = $validated['tab'] ?? ($validated['filter_status'] ?? 'all');
        $filterBulan = $validated['filter_bulan'] ?? now()->format('Y-m');
        $awalBulan = Carbon::createFromFormat('!Y-m', $filterBulan)->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();

        $monthQuery = JadwalPakan::query()
            ->whereBetween('tanggal_tugas', [$awalBulan->toDateString(), $akhirBulan->toDateString()]);
        $totalTugas = (clone $monthQuery)->count();
        $totalSelesai = (clone $monthQuery)->where('status', 'Selesai')->count();
        $totalTidakSelesai = (clone $monthQuery)
            ->where('status', 'Pending')
            ->whereDate('tanggal_tugas', '<', today()->toDateString())
            ->count();
        $totalPending = (clone $monthQuery)
            ->where('status', 'Pending')
            ->whereDate('tanggal_tugas', '>=', today()->toDateString())
            ->count();
        $workloadCounts = (clone $monthQuery)
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');
        $petugasList = User::query()
            ->where('role', 'petugas')
            ->orderBy('name')
            ->get();
        $satwaList = Satwa::query()->orderBy('nama_satwa')->get();

        $jadwalQuery = JadwalPakan::with(['satwa', 'user', 'pakan', 'izinPetugas'])
            ->when(
                empty($validated['filter_dari']) && empty($validated['filter_sampai']),
                fn ($query) => $query->whereBetween('tanggal_tugas', [$awalBulan->toDateString(), $akhirBulan->toDateString()])
            );
        if (!empty($validated['filter_dari'])) {
            $jadwalQuery->whereDate('tanggal_tugas', '>=', $validated['filter_dari']);
        }
        if (!empty($validated['filter_sampai'])) {
            $jadwalQuery->whereDate('tanggal_tugas', '<=', $validated['filter_sampai']);
        }
        if (empty($validated['filter_dari']) && empty($validated['filter_sampai']) && !empty($validated['filter_tanggal'])) {
            $jadwalQuery->whereDate('tanggal_tugas', $validated['filter_tanggal']);
        }
        if (!empty($validated['filter_petugas_id'])) {
            $jadwalQuery->where('user_id', $validated['filter_petugas_id']);
        }
        if (!empty($validated['filter_satwa_id'])) {
            $jadwalQuery->where('satwa_id', $validated['filter_satwa_id']);
        }

        $statusFilter = $activeTab === 'generation' ? 'all' : $activeTab;
        if ($statusFilter === 'completed') {
            $jadwalQuery->where('status', 'Selesai');
        } elseif ($statusFilter === 'pending') {
            $jadwalQuery->where('status', 'Pending')
                ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
                ->whereDate('tanggal_tugas', '>=', today()->toDateString());
        } elseif ($statusFilter === 'missed') {
            $jadwalQuery->where('status', 'Pending')
                ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
                ->whereDate('tanggal_tugas', '<', today()->toDateString());
        }

        $jadwalCetak = (clone $jadwalQuery)
            ->orderBy('tanggal_tugas')
            ->orderBy('id')
            ->get();
        $jadwal = $jadwalQuery
            ->orderByRaw('CASE WHEN tanggal_tugas >= ? THEN 0 ELSE 1 END', [today()->toDateString()])
            ->orderByRaw('CASE WHEN tanggal_tugas >= ? THEN tanggal_tugas END ASC', [today()->toDateString()])
            ->orderByRaw('CASE WHEN tanggal_tugas < ? THEN tanggal_tugas END DESC', [today()->toDateString()])
            ->orderBy('id')
            ->get()
            ->groupBy('tanggal_tugas');

        $persentaseSelesai = $totalTugas > 0 ? round(($totalSelesai / $totalTugas) * 100) : 0;
        $filterBulanLabel = $awalBulan->locale('id')->translatedFormat('F Y');
        $jadwalPeriodeLabel = $filterBulanLabel;
        if (!empty($validated['filter_dari']) && !empty($validated['filter_sampai'])) {
            $jadwalPeriodeLabel = Carbon::parse($validated['filter_dari'])->locale('id')->translatedFormat('d M Y')
                . ' – ' . Carbon::parse($validated['filter_sampai'])->locale('id')->translatedFormat('d M Y');
        } elseif (!empty($validated['filter_dari'])) {
            $jadwalPeriodeLabel = 'Sejak '.Carbon::parse($validated['filter_dari'])->locale('id')->translatedFormat('d M Y');
        } elseif (!empty($validated['filter_sampai'])) {
            $jadwalPeriodeLabel = 'Hingga '.Carbon::parse($validated['filter_sampai'])->locale('id')->translatedFormat('d M Y');
        } elseif (!empty($validated['filter_tanggal'])) {
            $jadwalPeriodeLabel = Carbon::parse($validated['filter_tanggal'])->locale('id')->translatedFormat('d M Y');
        }
        $whatsappLinks = $jadwal->flatten(1)->mapWithKeys(
            fn (JadwalPakan $item) => [$item->id => $whatsAppLinkGenerator->forTask($item)]
        );
        $workload = $petugasList
            ->map(fn (User $petugas) => [
                'name' => $petugas->name,
                'total' => (int) $workloadCounts->get($petugas->id, 0),
                'is_active' => $petugas->is_active && $petugas->approved_at !== null,
            ])
            ->sortByDesc('total')
            ->values();

        return view('jadwal.index', compact(
            'jadwal',
            'jadwalCetak',
            'filterBulan',
            'filterBulanLabel',
            'jadwalPeriodeLabel',
            'activeTab',
            'validated',
            'petugasList',
            'satwaList',
            'workload',
            'totalTugas',
            'totalSelesai',
            'totalPending',
            'totalTidakSelesai',
            'persentaseSelesai',
            'whatsappLinks'
        ));
    }

    public function acakJadwal(
        Request $request,
        MonthlyFeedingScheduleGenerator $scheduleGenerator,
        WhatsAppLinkGenerator $whatsAppLinkGenerator
    ) {
        $validated = $request->validate([
            'filter_bulan' => 'nullable|date_format:Y-m',
            'satwa_ids' => 'sometimes|array|min:1',
            'satwa_ids.*' => 'required|integer|distinct|exists:satwa,id',
            'petugas_ids' => 'sometimes|array|min:1',
            'petugas_ids.*' => 'required|integer|distinct|exists:users,id',
            'sessions' => 'sometimes|array|min:1',
            'sessions.*' => 'required|string|distinct|in:Pagi,Sore',
        ]);
        $filterBulan = $validated['filter_bulan'] ?? now()->format('Y-m');
        $month = Carbon::createFromFormat('!Y-m', $filterBulan, 'Asia/Makassar');
        $sessions = $validated['sessions'] ?? array_keys(JadwalPakan::SESSIONS);
        $result = $scheduleGenerator->generate(
            $month,
            isset($validated['satwa_ids']) ? array_map('intval', $validated['satwa_ids']) : null,
            isset($validated['petugas_ids']) ? array_map('intval', $validated['petugas_ids']) : null,
            $sessions,
        );

        if (isset($result['error'])) {
            return redirect()->back()->with('error', $result['error']);
        }

        $waDistributionLinks = [];
        if ($month->isSameMonth(now())) {
            $waDistributionLinks = JadwalPakan::with(['satwa', 'user'])
                ->where('tanggal_tugas', now()->toDateString())
                ->where('status', 'Pending')
                ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
                ->orderBy('id')
                ->get()
                ->map(fn (JadwalPakan $item) => [
                    'task_id' => $item->id,
                    'petugas' => $item->user?->name ?? $item->petugas,
                    'satwa' => $item->satwa?->nama_satwa ?? 'Satwa',
                    'url' => $whatsAppLinkGenerator->forTask($item),
                ])
                ->all();
        }

        $successMessage = "Jadwal {$month->locale('id')->translatedFormat('F Y')} berhasil dibuat untuk sesi ".implode(' & ', $sessions).". {$result['created']} tugas baru ditambahkan dan {$result['replaced']} jadwal draft diganti; {$result['repaired_pairs']} pasangan Pagi/Sore disinkronkan tanpa mengubah laporan.";
        if ($result['protected_pairs'] > 0) {
            $successMessage .= " {$result['protected_pairs']} pasangan dengan laporan atau progres aktif berbeda petugas perlu diperiksa manual; data yang sudah tercatat tidak diubah.";
        }

        return redirect()->back()
            ->with('success', $successMessage)
            ->with('waDistributionLinks', $waDistributionLinks);
    }

    public function previewJadwal(Request $request, MonthlyFeedingScheduleGenerator $scheduleGenerator)
    {
        $validated = $request->validate([
            'filter_bulan' => 'required|date_format:Y-m',
            'satwa_ids' => 'required|array|min:1',
            'satwa_ids.*' => 'required|integer|distinct|exists:satwa,id',
            'petugas_ids' => 'required|array|min:1',
            'petugas_ids.*' => 'required|integer|distinct|exists:users,id',
            'sessions' => 'required|array|min:1',
            'sessions.*' => 'required|string|distinct|in:Pagi,Sore',
        ]);
        $month = Carbon::createFromFormat('!Y-m', $validated['filter_bulan'], 'Asia/Makassar');
        $preview = $scheduleGenerator->preview(
            $month,
            array_map('intval', $validated['satwa_ids']),
            array_map('intval', $validated['petugas_ids']),
            $validated['sessions'],
        );

        return response()->json($preview, isset($preview['error']) ? 422 : 200);
    }

    public function dwhIndex(Request $request, FeedingSessionResolver $sessionResolver)
    {
        $validated = $request->validate([
            'filter_bulan' => 'nullable|date_format:Y-m',
        ]);
        $filterBulan = $validated['filter_bulan'] ?? now()->format('Y-m');
        $monthStart = Carbon::createFromFormat('!Y-m', $filterBulan)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $today = now()->toDateString();
        $monthQuery = JadwalPakan::query()
            ->whereBetween('tanggal_tugas', [$monthStart->toDateString(), $monthEnd->toDateString()]);
        $operationalMonthQuery = (clone $monthQuery)
            ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'));

        $totalSatwa = Satwa::count();
        $totalJadwal = (clone $operationalMonthQuery)->count();
        $jadwalSelesai = (clone $operationalMonthQuery)
            ->where('status', 'Selesai')
            ->count();
        $jadwalPending = (clone $operationalMonthQuery)
            ->where('status', 'Pending')
            ->whereDate('tanggal_tugas', '>=', $today)
            ->count();
        $jadwalTidakSelesai = (clone $operationalMonthQuery)
            ->where('status', 'Pending')
            ->whereDate('tanggal_tugas', '<', $today)
            ->count();
        $persentaseKepatuhan = $totalJadwal > 0 ? round(($jadwalSelesai / $totalJadwal) * 100) : 0;

        $petugasAktif = User::query()
            ->where('role', 'petugas')
            ->where('is_active', true)
            ->whereNotNull('approved_at')
            ->orderBy('name')
            ->get(['id', 'name']);
        $activePetugas = $petugasAktif->count();
        $workloadMetrics = (clone $operationalMonthQuery)
            ->select('user_id')
            ->selectRaw(
                'COUNT(*) as assigned_tasks, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed_tasks',
                ['Selesai']
            )
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');
        $workload = $petugasAktif
            ->map(function (User $petugas) use ($workloadMetrics) {
                $metrics = $workloadMetrics->get($petugas->id);
                $assigned = (int) ($metrics->assigned_tasks ?? 0);
                $completed = (int) ($metrics->completed_tasks ?? 0);

                return [
                    'id' => $petugas->id,
                    'name' => $petugas->name,
                    'assigned' => $assigned,
                    'completed' => $completed,
                    'completion_rate' => $assigned > 0 ? round(($completed / $assigned) * 100) : 0,
                ];
            })
            ->values();
        $complianceSchedules = (clone $operationalMonthQuery)
            ->whereNotNull('user_id')
            ->get(['user_id', 'sesi', 'status', 'tanggal_tugas', 'updated_at'])
            ->groupBy('user_id');
        $nowWita = now('Asia/Makassar');
        $complianceLeaderboard = $petugasAktif
            ->map(function (User $petugas) use ($complianceSchedules, $nowWita, $sessionResolver) {
                $schedules = $complianceSchedules->get($petugas->id, collect());
                $sessions = [];
                $assigned = $schedules->count();
                $completed = $schedules->where('status', 'Selesai')->count();
                $missed = 0;
                $onTime = 0;
                $assessed = 0;

                foreach (array_keys(JadwalPakan::SESSIONS) as $sessionName) {
                    $sessionSchedules = $schedules->where('sesi', $sessionName);
                    $sessionCompleted = $sessionSchedules->where('status', 'Selesai');
                    $sessionMissed = $sessionSchedules
                        ->filter(fn (JadwalPakan $schedule) => $sessionResolver->isMissed($schedule, $nowWita))
                        ->count();
                    $sessionOnTime = $sessionCompleted
                        ->filter(fn (JadwalPakan $schedule) => $sessionResolver->isOnTime($schedule))
                        ->count();
                    $sessionAssessed = $sessionCompleted->count() + $sessionMissed;

                    $sessions[$sessionName] = [
                        'assigned' => $sessionSchedules->count(),
                        'completed' => $sessionCompleted->count(),
                        'missed' => $sessionMissed,
                        'punctuality_rate' => $sessionAssessed > 0
                            ? round(($sessionOnTime / $sessionAssessed) * 100)
                            : null,
                    ];
                    $missed += $sessionMissed;
                    $onTime += $sessionOnTime;
                    $assessed += $sessionAssessed;
                }

                $completionRate = $assigned > 0
                    ? round(($completed / $assigned) * 100)
                    : 0;

                return [
                    'id' => $petugas->id,
                    'name' => $petugas->name,
                    'assigned' => $assigned,
                    'completed' => $completed,
                    'missed' => $missed,
                    'completion_rate' => $completionRate,
                    'compliance_score' => $assessed > 0 ? round(($onTime / $assessed) * 100) : 0,
                    'sessions' => $sessions,
                ];
            })
            ->sort(function (array $left, array $right) {
                return ($right['compliance_score'] <=> $left['compliance_score'])
                    ?: ($right['completion_rate'] <=> $left['completion_rate'])
                    ?: ($left['missed'] <=> $right['missed'])
                    ?: strcasecmp($left['name'], $right['name']);
            })
            ->values();

        $pakans = Pakan::query()
            ->orderBy('nama_pakan')
            ->get();
        $totalPakanMenipis = $pakans
            ->filter(fn (Pakan $pakan) => $pakan->isLowStock())
            ->count();
        $totalPakanKritis = $pakans
            ->filter(fn (Pakan $pakan) => $pakan->stockStatus() === 'kritis')
            ->count();
        $pemakaianPakan = PakanLog::query()
            ->whereNotNull('pakan_id')
            ->whereBetween('created_at', [$monthStart->copy()->startOfDay(), $monthEnd->copy()->endOfDay()])
            ->selectRaw('pakan_id, SUM(jumlah_berkurang) as total_used')
            ->groupBy('pakan_id')
            ->pluck('total_used', 'pakan_id');
        $filterBulanLabel = $monthStart->locale('id')->translatedFormat('F Y');

        return view('dwh.index', compact(
            'totalSatwa',
            'filterBulan',
            'filterBulanLabel',
            'totalJadwal',
            'jadwalSelesai',
            'jadwalPending',
            'jadwalTidakSelesai',
            'persentaseKepatuhan',
            'activePetugas',
            'workload',
            'complianceLeaderboard',
            'pakans',
            'totalPakanMenipis',
            'totalPakanKritis',
            'pemakaianPakan'
        ));
    }
}