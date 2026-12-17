<?php

namespace App\Http\Controllers;

use App\Models\Pakan;
use App\Models\PakanLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdminPakanController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'tab' => 'nullable|in:persediaan-baru,daftar-persediaan,laporan-bulanan,aktivitas-persediaan',
            'bulan' => 'nullable|integer|between:1,12',
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:'.(now()->year + 5)],
            'filter_pakan_id' => 'nullable|integer|exists:pakans,id',
            'filter_mutasi' => 'nullable|in:masuk,keluar',
            'filter_dari' => 'nullable|date_format:Y-m-d',
            'filter_sampai' => 'nullable|date_format:Y-m-d|after_or_equal:filter_dari',
        ]);
        $tab = $validated['tab'] ?? 'daftar-persediaan';
        $bulan = (int) ($validated['bulan'] ?? now()->month);
        $tahun = (int) ($validated['tahun'] ?? now()->year);
        $periode = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
        $hariUntukRataRata = $periode->isSameMonth(now()) ? now()->day : $periode->daysInMonth;
        $labelRataRata = $periode->isSameMonth(now())
            ? $hariUntukRataRata.' hari berjalan'
            : $hariUntukRataRata.' hari kalender';
        $reportData = $tab === 'laporan-bulanan'
            ? $this->monthlyUsageData($bulan, $tahun)
            : ['laporanPenggunaanPakan' => collect()];
        $pakans = Pakan::query()->orderBy('nama_pakan')->get();
        $forecastNow = now();
        $forecastDays = max($forecastNow->day, 1);
        $usageByPakan = PakanLog::query()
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
        $pakansKritis = $pakans->filter(fn (Pakan $pakan) => $pakan->stockStatus() === 'kritis');
        $pakansMenipis = $pakans->filter(fn (Pakan $pakan) => $pakan->stockStatus() === 'menipis');
        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $tahunLogPertama = PakanLog::query()->min('created_at');
        $tahunAwal = $tahunLogPertama ? Carbon::parse($tahunLogPertama)->year : $tahun;
        $tahunLaporan = range(max(now()->year, $tahun), min($tahunAwal, $tahun));

        $pakanLogsQuery = PakanLog::query()
            ->with(['pakan', 'user', 'jadwalPakan'])
            ->when(
                ! empty($validated['filter_pakan_id']),
                fn ($query) => $query->where('pakan_id', $validated['filter_pakan_id'])
            )
            ->when(
                ($validated['filter_mutasi'] ?? null) === 'masuk',
                fn ($query) => $query->where('jenis_transaksi', 'penambahan')
            )
            ->when(
                ($validated['filter_mutasi'] ?? null) === 'keluar',
                fn ($query) => $query->whereIn('jenis_transaksi', ['pengurangan', 'penyesuaian'])
            );
        if (! empty($validated['filter_dari']) || ! empty($validated['filter_sampai'])) {
            if (! empty($validated['filter_dari'])) {
                $pakanLogsQuery->whereDate('created_at', '>=', $validated['filter_dari']);
            }
            if (! empty($validated['filter_sampai'])) {
                $pakanLogsQuery->whereDate('created_at', '<=', $validated['filter_sampai']);
            }
        } else {
            $pakanLogsQuery->whereBetween('created_at', [
                $periode->copy()->startOfMonth(),
                $periode->copy()->endOfMonth(),
            ]);
        }
        $pakanLogs = $pakanLogsQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pakan.index', array_merge($reportData, compact(
            'pakans',
            'pakansMenipis',
            'pakansKritis',
            'pakanLogs',
            'tab',
            'bulan',
            'tahun',
            'periode',
            'labelRataRata',
            'namaBulan',
            'tahunLaporan'
        )));
    }

    public function exportPdf(Request $request)
    {
        [$bulan, $tahun] = $this->validatedReportPeriod($request);
        $reportData = $this->monthlyUsageData($bulan, $tahun);
        $generatedAt = now('Asia/Makassar')->locale('id')->translatedFormat('d F Y H:i');
        $generatedDate = now('Asia/Makassar')->locale('id')->translatedFormat('d F Y');
        $fileName = sprintf('laporan-penggunaan-pakan-%04d-%02d.pdf', $reportData['tahun'], $reportData['bulan']);

        return Pdf::loadView('pakan.exports.monthly-usage-pdf', array_merge($reportData, compact(
            'generatedAt',
            'generatedDate'
        )))
            ->setPaper('a4', 'landscape')
            ->download($fileName);
    }

    public function exportExcel(Request $request)
    {
        [$bulan, $tahun] = $this->validatedReportPeriod($request);
        $reportData = $this->monthlyUsageData($bulan, $tahun);
        $fileName = sprintf('laporan-penggunaan-pakan-%04d-%02d.csv', $reportData['tahun'], $reportData['bulan']);
        $generatedAt = now('Asia/Makassar')->locale('id')->translatedFormat('d F Y H:i');

        return response()->streamDownload(function () use ($reportData, $generatedAt) {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new RuntimeException('File laporan CSV tidak dapat dibuat.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['BALAI KONSERVASI SUMBER DAYA ALAM SULAWESI TENGAH'], ';', '"', '');
            fputcsv($output, ['LAPORAN PENGGUNAAN PAKAN BULANAN'], ';', '"', '');
            fputcsv($output, ['Periode', $reportData['periode']->locale('id')->translatedFormat('F Y')], ';', '"', '');
            fputcsv($output, ['Dibuat', $generatedAt.' WITA'], ';', '"', '');
            fputcsv($output, [], ';', '"', '');
            fputcsv($output, [
                'Nama Pakan',
                'Total Penggunaan',
                'Rata-rata Penggunaan / Hari',
                'Stok Saat Ini',
                'Status Stok',
                'Rincian per Satwa',
            ], ';', '"', '');

            foreach ($reportData['laporanPenggunaanPakan'] as $baris) {
                $rincian = $baris['rincian']
                    ->map(fn (array $satwa) => $this->spreadsheetSafeText(
                        $satwa['satwa'].': '.Pakan::formatQuantityForUnit($satwa['jumlah'], $baris['satuan'])
                    ))
                    ->implode(PHP_EOL);

                fputcsv($output, [
                    $this->spreadsheetSafeText($baris['nama']),
                    Pakan::formatQuantityForUnit($baris['jumlah'], $baris['satuan']),
                    Pakan::formatQuantityForUnit($baris['rata_rata'], $baris['satuan']).' / hari',
                    $baris['terdaftar'] ? Pakan::formatQuantityForUnit($baris['stok'], $baris['satuan']) : '-',
                    $this->spreadsheetSafeText($baris['status']),
                    $rincian,
                ], ';', '"', '');
            }

            fputcsv($output, [], ';', '"', '');
            fputcsv($output, ['Mengetahui, Kepala Balai', '', '', 'Admin / Pengelola Pakan'], ';', '"', '');
            fputcsv($output, ['', '', '', ''], ';', '"', '');
            fputcsv($output, ['(........................................)', '', '', '(........................................)'], ';', '"', '');
            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request)
    {
        $satuan = $request->input('satuan');
        if (is_string($satuan)) {
            $request->merge(['satuan' => Pakan::normalizeUnit($satuan)]);
        }
        if (! $request->has('batas_minimum')) {
            $request->merge(['batas_minimum' => '1']);
        }

        $validated = $request->validate([
            'nama_pakan' => 'required|string|max:255',
            'satuan' => ['required', 'string', 'max:50', 'regex:/^\p{L}+$/u'],
            'jumlah_stok' => 'required|numeric|min:0|decimal:0,2',
            'batas_minimum' => 'required|numeric|min:0|decimal:0,2',
        ]);
        if ($this->isBanana($validated['nama_pakan']) && strtolower($validated['satuan']) === 'sisir') {
            $validated['satuan'] = 'buah';
            $validated['jumlah_stok'] = number_format((float) $validated['jumlah_stok'] * 10, 2, '.', '');
            $validated['batas_minimum'] = number_format((float) $validated['batas_minimum'] * 10, 2, '.', '');
        }

        DB::transaction(function () use ($validated, $request) {
            $pakan = Pakan::create($validated);

            if ((float) $pakan->jumlah_stok > 0) {
                PakanLog::create([
                    'pakan_id' => $pakan->id,
                    'user_id' => $request->user()->id,
                    'nama_pakan' => $pakan->nama_pakan,
                    'satuan' => $pakan->satuan,
                    'jenis_transaksi' => 'penambahan',
                    'jumlah_berkurang' => 0,
                    'jumlah_masuk' => $pakan->jumlah_stok,
                    'sisa_stok_setelah' => $pakan->jumlah_stok,
                    'nama_petugas' => $request->user()->name,
                    'sumber' => 'Stok awal',
                    'catatan' => 'Pencatatan saldo awal persediaan.',
                    'verified_at' => Carbon::now('Asia/Makassar'),
                ]);
            }
        });

        return redirect()
            ->route('admin.pakan.index', ['tab' => 'persediaan-baru'])
            ->with('success', 'Data stok pakan berhasil ditambahkan.');
    }

    public function update(Request $request, Pakan $pakan)
    {
        $satuan = $request->input('satuan');
        if (is_string($satuan)) {
            $request->merge(['satuan' => Pakan::normalizeUnit($satuan)]);
        }

        $validated = $request->validate([
            'nama_pakan' => 'required|string|max:255',
            'satuan' => ['required', 'string', 'max:50', 'regex:/^\p{L}+$/u'],
            'batas_minimum' => 'required|numeric|min:0|decimal:0,2',
        ]);
        if ($this->isBanana($validated['nama_pakan']) && strtolower($validated['satuan']) === 'sisir') {
            $validated['satuan'] = 'buah';
        }

        $pakan->update($validated);

        return redirect()
            ->route('admin.pakan.index', ['tab' => 'daftar-persediaan'])
            ->with('success', 'Data pakan berhasil diperbarui.');
    }

    public function restock(Request $request, Pakan $pakan)
    {
        $validated = $request->validate([
            'jumlah_masuk' => 'required|numeric|min:0.01|decimal:0,2',
            'sumber' => 'nullable|string|max:120',
            'catatan' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($pakan, $validated, $request) {
            $lockedPakan = Pakan::query()->lockForUpdate()->findOrFail($pakan->id);
            $stokDalamSatuanTerkecil = (int) round((float) $lockedPakan->jumlah_stok * 100);
            $stokMasukDalamSatuanTerkecil = (int) round((float) $validated['jumlah_masuk'] * 100);

            $lockedPakan->jumlah_stok = number_format(
                ($stokDalamSatuanTerkecil + $stokMasukDalamSatuanTerkecil) / 100,
                2,
                '.',
                ''
            );
            $lockedPakan->save();
            $verifiedAt = Carbon::now('Asia/Makassar');

            PakanLog::create([
                'pakan_id' => $lockedPakan->id,
                'user_id' => $request->user()->id,
                'nama_pakan' => $lockedPakan->nama_pakan,
                'satuan' => $lockedPakan->satuan,
                'jenis_transaksi' => 'penambahan',
                'jumlah_berkurang' => 0,
                'jumlah_masuk' => $validated['jumlah_masuk'],
                'sisa_stok_setelah' => $lockedPakan->jumlah_stok,
                'nama_petugas' => $request->user()->name,
                'sumber' => ($validated['sumber'] ?? null) ?: 'Restock / pengadaan',
                'catatan' => $validated['catatan'] ?? null,
                'verified_at' => $verifiedAt,
                'created_at' => $verifiedAt,
                'updated_at' => $verifiedAt,
            ]);
        });

        return redirect()
            ->route('admin.pakan.index', ['tab' => 'daftar-persediaan'])
            ->with('success', 'Stok pakan berhasil ditambahkan.');
    }

    public function adjustStockOut(Request $request, Pakan $pakan)
    {
        $validated = $request->validate([
            'jumlah_keluar' => 'required|numeric|min:0.01|decimal:0,2',
            'alasan' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($pakan, $validated, $request) {
            $lockedPakan = Pakan::query()->lockForUpdate()->findOrFail($pakan->id);
            $stokDalamSatuanTerkecil = (int) round((float) $lockedPakan->jumlah_stok * 100);
            $jumlahKeluarDalamSatuanTerkecil = (int) round((float) $validated['jumlah_keluar'] * 100);

            if ($jumlahKeluarDalamSatuanTerkecil > $stokDalamSatuanTerkecil) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'jumlah_keluar' => "Stok {$lockedPakan->nama_pakan} tidak mencukupi. Sisa stok {$lockedPakan->formatQuantity($lockedPakan->jumlah_stok)}.",
                ]);
            }

            $lockedPakan->jumlah_stok = number_format(
                ($stokDalamSatuanTerkecil - $jumlahKeluarDalamSatuanTerkecil) / 100,
                2,
                '.',
                ''
            );
            $lockedPakan->save();
            $verifiedAt = Carbon::now('Asia/Makassar');

            PakanLog::create([
                'pakan_id' => $lockedPakan->id,
                'user_id' => $request->user()->id,
                'nama_pakan' => $lockedPakan->nama_pakan,
                'satuan' => $lockedPakan->satuan,
                'jenis_transaksi' => 'penyesuaian',
                'jumlah_berkurang' => $validated['jumlah_keluar'],
                'jumlah_masuk' => 0,
                'sisa_stok_setelah' => $lockedPakan->jumlah_stok,
                'nama_petugas' => $request->user()->name,
                'sumber' => 'Penyesuaian stok manual',
                'catatan' => $validated['alasan'],
                'verified_at' => $verifiedAt,
                'created_at' => $verifiedAt,
                'updated_at' => $verifiedAt,
            ]);
        });

        return redirect()
            ->route('admin.pakan.index', ['tab' => 'daftar-persediaan'])
            ->with('success', 'Pengeluaran stok berhasil dicatat.');
    }

    private function monthlyUsageData(int $bulan, int $tahun): array
    {
        $periode = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
        $awalPeriode = $periode->copy()->startOfMonth();
        $akhirPeriode = $periode->copy()->endOfMonth();
        $hariUntukRataRata = $periode->isSameMonth(now()) ? now()->day : $periode->daysInMonth;
        $hariUntukRataRata = max($hariUntukRataRata, 1);
        $labelRataRata = $periode->isSameMonth(now())
            ? $hariUntukRataRata.' hari berjalan'
            : $hariUntukRataRata.' hari kalender';
        $penggunaanBulanan = PakanLog::query()
            ->whereBetween('created_at', [$awalPeriode, $akhirPeriode])
            ->where('jenis_transaksi', 'pengurangan')
            ->select('pakan_id', 'nama_pakan', 'satuan', 'nama_satwa')
            ->selectRaw('SUM(jumlah_berkurang) as total_digunakan')
            ->groupBy('pakan_id', 'nama_pakan', 'satuan', 'nama_satwa')
            ->get();
        $pakans = Pakan::query()->orderBy('nama_pakan')->get();
        $usageBySatwa = static function ($logs) {
            return $logs
                ->groupBy(fn (PakanLog $log) => $log->nama_satwa ?: 'Satwa tidak tercatat')
                ->map(fn ($locationLogs) => [
                    'satwa' => $locationLogs->first()->nama_satwa ?: 'Satwa tidak tercatat',
                    'jumlah' => $locationLogs->sum(fn (PakanLog $log) => (float) $log->total_digunakan),
                ])
                ->values();
        };
        $laporanPenggunaanPakan = $pakans->map(function (Pakan $pakan) use ($penggunaanBulanan, $hariUntukRataRata, $usageBySatwa) {
            $logs = $penggunaanBulanan->filter(fn (PakanLog $log) => (int) $log->pakan_id === $pakan->id);
            $jumlahDigunakan = $logs->sum(fn (PakanLog $log) => (float) $log->total_digunakan);
            $rataRata = $jumlahDigunakan / $hariUntukRataRata;

            return [
                'nama' => $pakan->nama_pakan,
                'satuan' => $pakan->satuan,
                'jumlah' => $jumlahDigunakan,
                'rata_rata' => $rataRata,
                'stok_sisa_hari' => $rataRata > 0 ? (float) $pakan->jumlah_stok / $rataRata : null,
                'stok' => $pakan->jumlah_stok,
                'status' => match ($pakan->stockStatus()) {
                    'kritis' => 'Stok kritis',
                    'menipis' => 'Stok menipis',
                    default => 'Stok aman',
                },
                'terdaftar' => true,
                'rincian' => $usageBySatwa($logs),
            ];
        });
        $knownPakanIds = $pakans->modelKeys();
        $logsForDeletedFeeds = $penggunaanBulanan
            ->filter(fn (PakanLog $log) => $log->pakan_id === null || ! in_array((int) $log->pakan_id, $knownPakanIds, true))
            ->groupBy(fn (PakanLog $log) => json_encode([
                $log->nama_pakan,
                $log->satuan,
            ], JSON_UNESCAPED_UNICODE))
            ->map(function ($logs) use ($hariUntukRataRata, $usageBySatwa) {
                $jumlahDigunakan = $logs->sum(fn (PakanLog $log) => (float) $log->total_digunakan);

                return [
                    'nama' => $logs->first()->nama_pakan,
                    'satuan' => $logs->first()->satuan,
                    'jumlah' => $jumlahDigunakan,
                    'rata_rata' => $jumlahDigunakan / $hariUntukRataRata,
                    'stok_sisa_hari' => null,
                    'stok' => null,
                    'status' => 'Data pakan tidak terdaftar',
                    'terdaftar' => false,
                    'rincian' => $usageBySatwa($logs),
                ];
            });
        $laporanPenggunaanPakan = $laporanPenggunaanPakan
            ->concat($logsForDeletedFeeds->values())
            ->values();
        $periodLabel = $periode->locale('id')->translatedFormat('F Y');

        return compact(
            'bulan',
            'tahun',
            'periode',
            'periodLabel',
            'labelRataRata',
            'laporanPenggunaanPakan'
        );
    }

    private function isBanana(string $name): bool
    {
        return str_contains(strtolower($name), 'pisang');
    }

    private function validatedReportPeriod(Request $request): array
    {
        $validated = $request->validate([
            'bulan' => 'nullable|integer|between:1,12',
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:'.(now()->year + 5)],
        ]);

        return [
            (int) ($validated['bulan'] ?? now()->month),
            (int) ($validated['tahun'] ?? now()->year),
        ];
    }

    private function spreadsheetSafeText(string $value): string
    {
        return preg_match('/^[\t\r\n ]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }
}
