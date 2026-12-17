<?php

namespace Tests\Feature;

use App\Models\JadwalPakan;
use App\Models\Pakan;
use App\Models\PakanLog;
use App\Models\Satwa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DwhAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dwh_reports_selected_month_status_workload_and_real_feed_data(): void
    {
        $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));
        $admin = $this->createUser('Admin Uji', 'admin');
        $petugasSatu = $this->createUser('Petugas Satu', 'petugas');
        $petugasDua = $this->createUser('Petugas Dua', 'petugas');
        $petugasNonaktif = $this->createUser('Petugas Nonaktif', 'petugas', false);
        $satwaSatu = $this->createSatwa('Satwa Satu');
        $satwaDua = $this->createSatwa('Satwa Dua');

        foreach ([
            [$satwaSatu, $petugasSatu, '2026-11-01', 'Selesai'],
            [$satwaSatu, $petugasSatu, '2026-11-14', 'Pending'],
            [$satwaDua, $petugasDua, '2026-11-15', 'Pending'],
            [$satwaDua, $petugasNonaktif, '2026-11-16', 'Pending'],
            [$satwaSatu, $petugasDua, '2026-10-31', 'Selesai'],
            [$satwaSatu, $petugasSatu, '2026-12-01', 'Pending'],
        ] as [$satwa, $petugas, $date, $status]) {
            JadwalPakan::create([
                'satwa_id' => $satwa->id,
                'user_id' => $petugas->id,
                'petugas' => $petugas->name,
                'tanggal_tugas' => $date,
                'status' => $status,
            ]);
        }

        $jagung = Pakan::create([
            'nama_pakan' => 'Jagung',
            'satuan' => 'kg',
            'jumlah_stok' => 1.5,
            'batas_minimum' => 2,
        ]);
        $pisang = Pakan::create([
            'nama_pakan' => 'pisang',
            'satuan' => 'buah',
            'jumlah_stok' => 12,
            'batas_minimum' => 2,
        ]);

        $this->recordUsage($jagung, 0.5, '2026-11-05');
        $this->recordUsage($pisang, 3.25, '2026-11-06');
        $this->recordUsage($jagung, 1, '2026-10-31');

        $response = $this->actingAs($admin)
            ->get(route('dwh.index', ['filter_bulan' => '2026-11']))
            ->assertOk()
            ->assertSee('Analitik Operasional SIPAKAN')
            ->assertSee('November 2026')
            ->assertSee('Ringkasan pemberian pakan')
            ->assertSee('Selesai')
            ->assertSee('Belum Diberi Makan')
            ->assertSee('Tidak Selesai')
            ->assertSee('Beban tugas per Petugas')
            ->assertSee('Petugas Satu')
            ->assertSee('1 selesai dari 2 tugas')
            ->assertSee('0 selesai dari 1 tugas')
            ->assertSee('Pemakaian &amp; stok pakan', false)
            ->assertSee('Jagung')
            ->assertSee('1,5 kg')
            ->assertSee('0,5 kg')
            ->assertSee('Pisang')
            ->assertSee('12 buah')
            ->assertSee('3,25 buah')
            ->assertSee('Stok Menipis')
            ->assertSee('Stok Aman')
            ->assertDontSee('Contoh Telemetri IoT Kandang')
            ->assertDontSee('28.4 °C')
            ->assertDontSee('monthly-activity-chart', false);

        $response
            ->assertViewHas('filterBulan', '2026-11')
            ->assertViewHas('totalSatwa', 2)
            ->assertViewHas('totalJadwal', 4)
            ->assertViewHas('jadwalSelesai', 1)
            ->assertViewHas('jadwalPending', 2)
            ->assertViewHas('jadwalTidakSelesai', 1)
            ->assertViewHas('persentaseKepatuhan', 25)
            ->assertViewHas('activePetugas', 2)
            ->assertViewHas('totalPakanMenipis', 1)
            ->assertViewHas('workload', function ($workload) use ($petugasSatu, $petugasDua) {
                $satu = $workload->firstWhere('id', $petugasSatu->id);
                $dua = $workload->firstWhere('id', $petugasDua->id);

                return $workload->count() === 2
                    && $satu['assigned'] === 2
                    && $satu['completed'] === 1
                    && $dua['assigned'] === 1
                    && $dua['completed'] === 0;
            })
            ->assertViewHas('pemakaianPakan', function ($pemakaianPakan) use ($jagung, $pisang) {
                return (float) $pemakaianPakan->get($jagung->id) === 0.5
                    && (float) $pemakaianPakan->get($pisang->id) === 3.25;
            });
    }

    public function test_dwh_ranks_officers_by_completion_and_session_punctuality(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Makassar'));
        $admin = $this->createUser('Admin Uji', 'admin');
        $petugasSatu = $this->createUser('Petugas Satu', 'petugas');
        $petugasDua = $this->createUser('Petugas Dua', 'petugas');
        $satwa = $this->createSatwa('Satwa Uji');

        $addSchedule = function (
            User $petugas,
            string $date,
            string $session,
            string $status,
            ?string $completedAt = null
        ) use ($satwa): JadwalPakan {
            $schedule = JadwalPakan::create([
                'satwa_id' => $satwa->id,
                'user_id' => $petugas->id,
                'petugas' => $petugas->name,
                'tanggal_tugas' => $date,
                'sesi' => $session,
                'status' => $status,
            ]);

            if ($completedAt !== null) {
                DB::table('jadwal_pakan')
                    ->where('id', $schedule->id)
                    ->update([
                        'updated_at' => Carbon::parse($completedAt, 'Asia/Makassar')
                            ->timezone(config('app.timezone'))
                            ->format('Y-m-d H:i:s'),
                    ]);
            }

            return $schedule;
        };

        $addSchedule($petugasSatu, '2026-11-10', JadwalPakan::SESSION_PAGI, 'Selesai', '2026-11-10 11:00:00');
        $addSchedule($petugasSatu, '2026-11-11', JadwalPakan::SESSION_PAGI, 'Pending');
        $addSchedule($petugasSatu, '2026-11-12', JadwalPakan::SESSION_SORE, 'Selesai', '2026-11-12 17:01:00');
        $addSchedule($petugasDua, '2026-11-13', JadwalPakan::SESSION_SORE, 'Selesai', '2026-11-13 17:00:00');

        $this->actingAs($admin)
            ->get(route('dwh.index', ['filter_bulan' => '2026-11']))
            ->assertOk()
            ->assertSee('Leaderboard &amp; Skor Kepatuhan Petugas', false)
            ->assertSee('Sesi Pagi · ≤11:00 WITA', false)
            ->assertSee('Sesi Sore · ≤17:00 WITA', false)
            ->assertViewHas('complianceLeaderboard', function ($leaderboard) use ($petugasSatu, $petugasDua) {
                $first = $leaderboard->first();
                $satu = $leaderboard->firstWhere('id', $petugasSatu->id);

                $this->assertSame($petugasDua->id, $first['id']);
                $this->assertEquals(100, $first['compliance_score']);
                $this->assertSame(3, $satu['assigned']);
                $this->assertSame(2, $satu['completed']);
                $this->assertSame(1, $satu['missed']);
                $this->assertEquals(67, $satu['completion_rate']);
                $this->assertEquals(50, $satu['sessions'][JadwalPakan::SESSION_PAGI]['punctuality_rate']);
                $this->assertEquals(0, $satu['sessions'][JadwalPakan::SESSION_SORE]['punctuality_rate']);

                return true;
            });
    }

    private function createUser(string $name, string $role, bool $active = true): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill([
            'role' => $role,
            'is_active' => $active,
            'approved_at' => $role === 'petugas' && $active ? now() : null,
        ])->save();

        return $user;
    }

    private function createSatwa(string $name): Satwa
    {
        return Satwa::create([
            'nama_satwa' => $name,
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
        ]);
    }

    private function recordUsage(Pakan $pakan, float $amount, string $date): void
    {
        PakanLog::forceCreate([
            'pakan_id' => $pakan->id,
            'nama_pakan' => $pakan->nama_pakan,
            'satuan' => $pakan->satuan,
            'jumlah_berkurang' => $amount,
            'sisa_stok_setelah' => $pakan->jumlah_stok,
            'nama_petugas' => 'Petugas Uji',
            'created_at' => Carbon::parse($date),
        ]);
    }
}
