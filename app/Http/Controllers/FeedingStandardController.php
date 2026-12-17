<?php

namespace App\Http\Controllers;

use App\Models\JadwalPakan;
use App\Models\Pakan;
use App\Models\PorsiStandar;
use App\Models\Satwa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeedingStandardController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'filter_bulan' => 'nullable|date_format:Y-m',
        ]);
        $filterBulan = $validated['filter_bulan'] ?? Carbon::now('Asia/Makassar')->format('Y-m');
        $awalBulan = Carbon::createFromFormat('!Y-m', $filterBulan, 'Asia/Makassar')->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $satwaList = Satwa::query()
            ->with('porsiStandar')
            ->orderBy('nama_satwa')
            ->get();
        $pakans = Pakan::query()->orderBy('nama_pakan')->get();
        $jadwalPeriode = JadwalPakan::query()
            ->whereBetween('tanggal_tugas', [$awalBulan->toDateString(), $akhirBulan->toDateString()])
            ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
            ->get(['satwa_id', 'sesi', 'status', 'pakan_id', 'jumlah_pakan']);
        $jumlahJadwal = $jadwalPeriode
            ->groupBy(fn (JadwalPakan $jadwal) => $this->key($jadwal->satwa_id, $jadwal->sesi))
            ->map->count();
        $pemakaianAktual = $jadwalPeriode
            ->filter(fn (JadwalPakan $jadwal) => $jadwal->status === 'Selesai'
                && $jadwal->pakan_id !== null
                && $jadwal->jumlah_pakan !== null)
            ->groupBy(fn (JadwalPakan $jadwal) => $this->usageKey(
                $jadwal->satwa_id,
                $jadwal->pakan_id,
                $jadwal->sesi
            ))
            ->map(fn ($jadwal) => $jadwal->sum(fn (JadwalPakan $item) => (float) $item->jumlah_pakan));
        $porsiStandar = PorsiStandar::query()
            ->with(['satwa', 'pakan'])
            ->orderBy('satwa_id')
            ->orderBy('pakan_id')
            ->orderBy('sesi')
            ->get()
            ->map(function (PorsiStandar $porsi) use ($jumlahJadwal, $pemakaianAktual) {
                $session = JadwalPakan::normalizeSession($porsi->sesi);
                $scheduleCount = $session === null
                    ? 0
                    : (int) $jumlahJadwal->get($this->key($porsi->satwa_id, $session), 0);
                $weight = $porsi->satwa?->berat_kg;
                $porsi->setAttribute('jumlah_jadwal_periode', $scheduleCount);
                $porsi->setAttribute(
                    'rencana_periode',
                    $weight !== null
                        ? (float) $porsi->jumlah * (float) $weight * (int) ($porsi->satwa?->jumlah_ekor ?? 0) * $scheduleCount
                        : null
                );
                $porsi->setAttribute('berat_per_ekor', $weight);
                $porsi->setAttribute('realisasi_periode', (float) $pemakaianAktual->get(
                    $this->usageKey($porsi->satwa_id, $porsi->pakan_id, $porsi->sesi),
                    0
                ));

                return $porsi;
            });
        $filterBulanLabel = $awalBulan->locale('id')->translatedFormat('F Y');

        return view('admin.porsi-standar.index', compact(
            'satwaList',
            'pakans',
            'porsiStandar',
            'filterBulan',
            'filterBulanLabel'
        ));
    }

    public function update(Request $request, Satwa $satwa)
    {
        $validated = $request->validate([
            'porsi' => 'sometimes|array',
            'porsi.*' => 'sometimes|array',
            'porsi.*.Pagi' => 'nullable|numeric|min:0.01|decimal:0,2',
            'porsi.*.Sore' => 'nullable|numeric|min:0.01|decimal:0,2',
        ]);
        $porsiByPakan = $validated['porsi'] ?? [];
        $pakanIds = array_map('intval', array_keys($porsiByPakan));

        if ($pakanIds !== []
            && Pakan::query()->whereKey($pakanIds)->count() !== count(array_unique($pakanIds))) {
            throw ValidationException::withMessages([
                'porsi' => 'Satu atau lebih jenis pakan tidak valid.',
            ]);
        }

        DB::transaction(function () use ($satwa, $porsiByPakan): void {
            Satwa::query()->lockForUpdate()->findOrFail($satwa->id);

            foreach ($porsiByPakan as $pakanId => $sessions) {
                foreach ([JadwalPakan::SESSION_PAGI, JadwalPakan::SESSION_SORE] as $session) {
                    $jumlah = $sessions[$session] ?? null;
                    $query = PorsiStandar::query()
                        ->where('satwa_id', $satwa->id)
                        ->where('pakan_id', (int) $pakanId)
                        ->where('sesi', $session);

                    if ($jumlah === null || $jumlah === '') {
                        $query->delete();
                        continue;
                    }

                    PorsiStandar::updateOrCreate(
                        [
                            'satwa_id' => $satwa->id,
                            'pakan_id' => (int) $pakanId,
                            'sesi' => $session,
                        ],
                        ['jumlah' => $jumlah]
                    );
                }
            }
        });

        return redirect()
            ->route('admin.porsi-standar.index')
            ->with('success', "Porsi standar {$satwa->nama_satwa} berhasil diperbarui.");
    }

    private function key(int|string $satwaId, ?string $session): string
    {
        return (int) $satwaId.':'.(JadwalPakan::normalizeSession($session) ?? '');
    }

    private function usageKey(int|string $satwaId, int|string|null $pakanId, ?string $session): string
    {
        return (int) $satwaId.':'.(int) $pakanId.':'.(JadwalPakan::normalizeSession($session) ?? '');
    }
}
