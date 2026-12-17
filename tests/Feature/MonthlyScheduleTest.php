<?php

namespace Tests\Feature;

use App\Models\JadwalPakan;
use App\Models\PakanLog;
use App\Models\Satwa;
use App\Models\User;
use App\Services\SatwaCheckpointQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_generate_a_full_month_with_balanced_petugas_workloads(): void
    {
        $admin = $this->createUser('admin');
        $petugas = collect([
            $this->createUser('petugas'),
            $this->createUser('petugas'),
            $this->createUser('petugas'),
        ]);
        $satwa = collect(range(1, 5))->map(fn (int $number) => $this->createSatwa($number));

        $this->actingAs($admin)
            ->post(route('jadwal.acak'), [
                'filter_bulan' => '2027-02',
                'satwa_ids' => $satwa->pluck('id')->all(),
                'petugas_ids' => $petugas->pluck('id')->all(),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $jadwal = JadwalPakan::whereBetween('tanggal_tugas', ['2027-02-01', '2027-02-28'])->get();
        $this->assertCount(280, $jadwal);
        $this->assertCount(28, $jadwal->pluck('tanggal_tugas')->unique());
        $this->assertEqualsCanonicalizing($satwa->pluck('id')->all(), $jadwal->pluck('satwa_id')->unique()->all());
        $this->assertEqualsCanonicalizing(
            array_keys(JadwalPakan::SESSIONS),
            $jadwal->pluck('sesi')->unique()->all()
        );
        $this->assertTrue($jadwal
            ->groupBy(fn (JadwalPakan $schedule) => $schedule->tanggal_tugas.':'.$schedule->satwa_id)
            ->every(fn ($dailySchedules) => $dailySchedules->pluck('sesi')->sort()->values()->all()
                === collect(array_keys(JadwalPakan::SESSIONS))->sort()->values()->all()
                && $dailySchedules->pluck('user_id')->unique()->count() === 1
                && $dailySchedules->pluck('petugas')->unique()->count() === 1));
        $this->assertEqualsCanonicalizing($petugas->pluck('id')->all(), $jadwal->pluck('user_id')->unique()->all());

        $workloads = $jadwal->countBy('user_id')->values();
        $this->assertLessThanOrEqual(2, $workloads->max() - $workloads->min());
    }

    public function test_officer_rotation_happens_between_days_not_between_sessions(): void
    {
        $petugas = collect([
            $this->createUser('petugas'),
            $this->createUser('petugas'),
        ]);
        $satwa = $this->createSatwa(1);

        app(\App\Services\MonthlyFeedingScheduleGenerator::class)->generate(
            Carbon::createFromFormat('!Y-m', '2027-02', 'Asia/Makassar'),
            [$satwa->id],
            $petugas->pluck('id')->all(),
        );

        $dailyAssignments = JadwalPakan::query()
            ->where('satwa_id', $satwa->id)
            ->whereBetween('tanggal_tugas', ['2027-02-01', '2027-02-28'])
            ->get()
            ->groupBy('tanggal_tugas')
            ->map(function ($dailySchedules): int {
                $this->assertSame(1, $dailySchedules->pluck('user_id')->unique()->count());
                $this->assertSame(
                    array_keys(JadwalPakan::SESSIONS),
                    $dailySchedules->pluck('sesi')->sort()->values()->all()
                );

                return (int) $dailySchedules->first()->user_id;
            });

        $this->assertSame(2, $dailyAssignments->unique()->count());
    }

    public function test_preview_and_generation_sync_safe_mismatched_session_assignments(): void
    {
        $admin = $this->createUser('admin');
        $morningPetugas = $this->createUser('petugas');
        $sorePetugas = $this->createUser('petugas');
        $satwa = $this->createSatwa(1);
        $reportedAt = Carbon::parse('2027-02-01 09:00:00', 'Asia/Makassar');
        $morning = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $morningPetugas->id,
            'petugas' => $morningPetugas->name,
            'tanggal_tugas' => '2027-02-01',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Selesai',
            'reported_at' => $reportedAt,
            'catatan_petugas' => 'Laporan Pagi tersimpan.',
        ]);
        $sore = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $sorePetugas->id,
            'petugas' => $sorePetugas->name,
            'tanggal_tugas' => '2027-02-01',
            'sesi' => JadwalPakan::SESSION_SORE,
            'status' => 'Pending',
        ]);
        $payload = [
            'filter_bulan' => '2027-02',
            'satwa_ids' => [$satwa->id],
            'petugas_ids' => [$morningPetugas->id, $sorePetugas->id],
            'sessions' => [JadwalPakan::SESSION_PAGI],
        ];

        $this->actingAs($admin)
            ->postJson(route('jadwal.preview'), $payload)
            ->assertOk()
            ->assertJsonPath('officer_mismatches', 1)
            ->assertJsonPath('officer_pairs_repairable', 1)
            ->assertJsonPath('officer_pairs_protected', 0);

        $this->post(route('jadwal.acak'), $payload)
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame($morningPetugas->id, $sore->fresh()->user_id);
        $this->assertSame('Selesai', $morning->fresh()->status);
        $this->assertSame($reportedAt->toDateTimeString(), $morning->fresh()->reported_at->toDateTimeString());
        $this->assertSame('Laporan Pagi tersimpan.', $morning->fresh()->catatan_petugas);
    }

    public function test_repair_command_preserves_completed_and_in_progress_assignments(): void
    {
        $morningPetugas = $this->createUser('petugas');
        $sorePetugas = $this->createUser('petugas');
        $satwa = $this->createSatwa(1);
        $morning = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $morningPetugas->id,
            'petugas' => $morningPetugas->name,
            'tanggal_tugas' => '2027-02-01',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Selesai',
            'reported_at' => Carbon::parse('2027-02-01 09:00:00', 'Asia/Makassar'),
        ]);
        $sore = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $sorePetugas->id,
            'petugas' => $sorePetugas->name,
            'tanggal_tugas' => '2027-02-01',
            'sesi' => JadwalPakan::SESSION_SORE,
            'status' => 'Pending',
            'checkpoint_at' => Carbon::parse('2027-02-01 15:10:00', 'Asia/Makassar'),
        ]);

        $this->artisan('jadwal:sync-session-officers', ['month' => '2027-02'])
            ->expectsOutputToContain('1 pasangan berbeda petugas ditemukan')
            ->expectsOutputToContain('1 pasangan dengan laporan/progres aktif tidak diubah')
            ->assertExitCode(0);

        $this->assertSame($morningPetugas->id, $morning->fresh()->user_id);
        $this->assertSame($sorePetugas->id, $sore->fresh()->user_id);
        $this->assertSame('Selesai', $morning->fresh()->status);
        $this->assertNotNull($morning->fresh()->reported_at);
        $this->assertNotNull($sore->fresh()->checkpoint_at);
    }

    public function test_regenerating_november_adds_missing_sore_and_inherits_a_lone_pagi_assignment(): void
    {
        $admin = $this->createUser('admin');
        $morningPetugas = $this->createUser('petugas');
        $otherPetugas = $this->createUser('petugas');
        $satwa = $this->createSatwa(1);
        $inactiveSatwa = $this->createSatwa(2);
        $inactiveSatwa->forceFill(['is_active' => false])->save();

        $morning = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $morningPetugas->id,
            'petugas' => $morningPetugas->name,
            'tanggal_tugas' => '2026-11-30',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
        ]);
        JadwalPakan::create([
            'satwa_id' => $inactiveSatwa->id,
            'user_id' => $morningPetugas->id,
            'petugas' => $morningPetugas->name,
            'tanggal_tugas' => '2026-11-01',
            'status' => 'Selesai',
        ]);

        $this->actingAs($admin)
            ->post(route('jadwal.acak'), [
                'filter_bulan' => '2026-11',
                'satwa_ids' => [$satwa->id],
                'petugas_ids' => [$morningPetugas->id, $otherPetugas->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $novemberSchedules = JadwalPakan::where('satwa_id', $satwa->id)
            ->whereBetween('tanggal_tugas', ['2026-11-01', '2026-11-30'])
            ->get();
        $this->assertCount(60, $novemberSchedules);

        $novemberSchedules
            ->groupBy('tanggal_tugas')
            ->each(function ($dailySchedules): void {
                $this->assertEqualsCanonicalizing(
                    array_keys(JadwalPakan::SESSIONS),
                    $dailySchedules->pluck('sesi')->all()
                );
                $this->assertSame(1, $dailySchedules->pluck('user_id')->unique()->count());
                $this->assertSame(1, $dailySchedules->pluck('petugas')->unique()->count());
            });

        $pair = $novemberSchedules->where('tanggal_tugas', '2026-11-30');
        $this->assertSame($morning->id, $pair->firstWhere('sesi', JadwalPakan::SESSION_PAGI)->id);
        $this->assertSame($morningPetugas->id, $pair->pluck('user_id')->unique()->sole());
        $this->assertSame($morningPetugas->name, $pair->pluck('petugas')->unique()->sole());
    }

    public function test_legacy_default_morning_sessions_are_backfilled_to_match_generator_parity(): void
    {
        $petugas = $this->createUser('petugas');
        $satwaSore = $this->createSatwa(1);
        $satwaPagi = $this->createSatwa(2);
        $date = '2027-02-01';

        $legacySore = JadwalPakan::create([
            'satwa_id' => $satwaSore->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => $date,
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Selesai',
        ]);
        $legacyPagi = JadwalPakan::create([
            'satwa_id' => $satwaPagi->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => $date,
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
        ]);
        $existingSore = JadwalPakan::create([
            'satwa_id' => $satwaSore->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2027-02-02',
            'sesi' => JadwalPakan::SESSION_SORE,
            'status' => 'Pending',
        ]);

        $migration = require database_path('migrations/2026_11_30_000002_backfill_legacy_jadwal_pakan_sessions.php');
        $migration->up();

        $this->assertSame(JadwalPakan::SESSION_SORE, $legacySore->fresh()->sesi);
        $this->assertSame('Selesai', $legacySore->fresh()->status);
        $this->assertSame(JadwalPakan::SESSION_PAGI, $legacyPagi->fresh()->sesi);
        $this->assertSame(JadwalPakan::SESSION_SORE, $existingSore->fresh()->sesi);
    }

    public function test_regeneration_replaces_only_clean_drafts_and_preserves_reports_and_checkpoints(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $petugasLain = $this->createUser('petugas');
        $satwaPertama = $this->createSatwa(1);
        $satwaKedua = $this->createSatwa(2);
        $completed = JadwalPakan::create([
            'satwa_id' => $satwaPertama->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2027-04-10',
            'status' => 'Selesai',
            'catatan_petugas' => 'Laporan selesai.',
            'bukti_foto' => 'bukti_pakan/selesai.jpg',
            'latitude' => '-0.9000000',
            'longitude' => '119.8000000',
        ]);
        $completedSiblingDraft = JadwalPakan::create([
            'satwa_id' => $satwaPertama->id,
            'user_id' => $petugasLain->id,
            'petugas' => $petugasLain->name,
            'tanggal_tugas' => '2027-04-10',
            'sesi' => JadwalPakan::SESSION_SORE,
            'status' => 'Pending',
        ]);
        $draft = JadwalPakan::create([
            'satwa_id' => $satwaKedua->id,
            'user_id' => $petugasLain->id,
            'petugas' => $petugasLain->name,
            'tanggal_tugas' => '2027-04-09',
            'status' => 'Pending',
        ]);
        $draftSibling = JadwalPakan::create([
            'satwa_id' => $satwaKedua->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2027-04-09',
            'sesi' => JadwalPakan::SESSION_SORE,
            'status' => 'Pending',
        ]);
        $morningOnlyDraft = JadwalPakan::create([
            'satwa_id' => $satwaKedua->id,
            'user_id' => $petugasLain->id,
            'petugas' => $petugasLain->name,
            'tanggal_tugas' => '2027-04-14',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
        ]);
        $checkpointed = JadwalPakan::create([
            'satwa_id' => $satwaPertama->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2027-04-11',
            'status' => 'Pending',
            'checkpoint_at' => now(),
        ]);
        $logged = JadwalPakan::create([
            'satwa_id' => $satwaKedua->id,
            'user_id' => $petugasLain->id,
            'petugas' => $petugasLain->name,
            'tanggal_tugas' => '2027-04-12',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
        ]);
        PakanLog::forceCreate([
            'jadwal_pakan_id' => $logged->id,
            'nama_pakan' => 'Pakan tercatat',
            'satuan' => 'kg',
            'jumlah_berkurang' => 1,
            'sisa_stok_setelah' => 5,
            'nama_petugas' => $petugasLain->name,
            'nama_satwa' => $satwaKedua->nama_satwa,
        ]);
        $lockedMorning = JadwalPakan::create([
            'satwa_id' => $satwaKedua->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2027-04-13',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
            'checkpoint_at' => now(),
        ]);
        $lockedAfternoon = JadwalPakan::create([
            'satwa_id' => $satwaKedua->id,
            'user_id' => $petugasLain->id,
            'petugas' => $petugasLain->name,
            'tanggal_tugas' => '2027-04-13',
            'sesi' => JadwalPakan::SESSION_SORE,
            'status' => 'Selesai',
        ]);

        $this->actingAs($admin)
            ->post(route('jadwal.acak'), [
                'filter_bulan' => '2027-04',
                'satwa_ids' => [$satwaPertama->id, $satwaKedua->id],
                'petugas_ids' => [$petugas->id, $petugasLain->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('jadwal_pakan', ['id' => $draft->id]);
        $this->assertDatabaseMissing('jadwal_pakan', ['id' => $draftSibling->id]);
        $this->assertSame('Pending', $morningOnlyDraft->fresh()->status);
        $morningOnlyPair = JadwalPakan::where('satwa_id', $satwaKedua->id)
            ->whereDate('tanggal_tugas', '2027-04-14')
            ->get();
        $this->assertCount(2, $morningOnlyPair);
        $this->assertSame(1, $morningOnlyPair->pluck('user_id')->unique()->count());
        $this->assertSame($petugasLain->id, $morningOnlyPair->first()->user_id);
        $this->assertSame('Selesai', $completed->fresh()->status);
        $this->assertSame('Laporan selesai.', $completed->fresh()->catatan_petugas);
        $this->assertSame('bukti_pakan/selesai.jpg', $completed->fresh()->bukti_foto);
        $this->assertSame('Pending', $checkpointed->fresh()->status);
        $this->assertDatabaseMissing('jadwal_pakan', ['id' => $completedSiblingDraft->id]);
        $completedPair = JadwalPakan::where('satwa_id', $satwaPertama->id)
            ->whereDate('tanggal_tugas', '2027-04-10')
            ->get();
        $this->assertCount(2, $completedPair);
        $this->assertSame(1, $completedPair->pluck('user_id')->unique()->count());
        $this->assertSame($petugas->id, $completedPair->first()->user_id);
        $this->assertSame(1, $completedPair->pluck('petugas')->unique()->count());
        $checkpointedPair = JadwalPakan::where('satwa_id', $satwaPertama->id)
            ->whereDate('tanggal_tugas', '2027-04-11')
            ->get();
        $this->assertCount(2, $checkpointedPair);
        $this->assertSame(1, $checkpointedPair->pluck('user_id')->unique()->count());
        $this->assertSame($petugas->id, $checkpointedPair->first()->user_id);
        $this->assertSame(1, $checkpointedPair->pluck('petugas')->unique()->count());
        $this->assertSame($petugas->name, $checkpointedPair->first()->petugas);
        $loggedPair = JadwalPakan::where('satwa_id', $satwaKedua->id)
            ->whereDate('tanggal_tugas', '2027-04-12')
            ->get();
        $this->assertCount(2, $loggedPair);
        $this->assertSame(1, $loggedPair->pluck('user_id')->unique()->count());
        $this->assertSame($petugasLain->id, $loggedPair->first()->user_id);
        $this->assertSame(1, $loggedPair->pluck('petugas')->unique()->count());
        $this->assertSame($petugasLain->name, $loggedPair->first()->petugas);
        $this->assertDatabaseHas('pakan_logs', ['jadwal_pakan_id' => $logged->id]);
        $this->assertSame($petugas->id, $lockedMorning->fresh()->user_id);
        $this->assertSame($petugasLain->id, $lockedAfternoon->fresh()->user_id);
        $this->assertSame(120, JadwalPakan::whereBetween('tanggal_tugas', ['2027-04-01', '2027-04-30'])->count());

        $this->actingAs($admin)
            ->post(route('jadwal.acak'), [
                'filter_bulan' => '2027-04',
                'satwa_ids' => [$satwaPertama->id, $satwaKedua->id],
                'petugas_ids' => [$petugas->id, $petugasLain->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(120, JadwalPakan::whereBetween('tanggal_tugas', ['2027-04-01', '2027-04-30'])->count());
        $this->assertSame('Selesai', $completed->fresh()->status);
    }

    public function test_admin_filters_monthly_schedule_and_petugas_sees_only_their_full_month(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $petugasLain = $this->createUser('petugas');
        $satwaPetugas = $this->createSatwa(1);
        $satwaLain = $this->createSatwa(2);

        JadwalPakan::create([
            'satwa_id' => $satwaPetugas->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2027-06-05',
            'status' => 'Pending',
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwaLain->id,
            'user_id' => $petugasLain->id,
            'petugas' => $petugasLain->name,
            'tanggal_tugas' => '2027-06-05',
            'status' => 'Pending',
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwaPetugas->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2027-06-06',
            'status' => 'Selesai',
        ]);

        $this->actingAs($admin)
            ->get(route('jadwal.index', [
                'filter_bulan' => '2027-06',
                'filter_tanggal' => '2027-06-05',
                'filter_petugas_id' => $petugas->id,
                'filter_satwa_id' => $satwaPetugas->id,
            ]))
            ->assertOk()
            ->assertViewHas('totalTugas', 3)
            ->assertViewHas('jadwal', fn ($jadwal) => $jadwal->count() === 1
                && $jadwal->first()->first()->satwa_id === $satwaPetugas->id);
        $this->get(route('jadwal.index', [
            'filter_bulan' => '2027-06',
            'filter_tanggal' => '2027-06-05',
        ]))
            ->assertOk()
            ->assertViewHas('jadwal', fn ($jadwal) => $jadwal->count() === 1
                && $jadwal->first()->count() === 2);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['tab' => 'tugas', 'filter_bulan' => '2027-06']))
            ->assertOk()
            ->assertViewHas('jadwalBulanan', fn ($jadwalBulanan) => $jadwalBulanan->count() === 2)
            ->assertSee('Jadwal bulanan')
            ->assertSee('2 tugas')
            ->assertSee($satwaPetugas->nama_satwa)
            ->assertDontSee($satwaLain->nama_satwa);
    }

    public function test_schedule_page_separates_status_views_from_monthly_randomization(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa(1);
        $month = now()->format('Y-m');

        JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Selesai',
            'catatan_petugas' => 'Catatan verifikasi selesai.',
            'bukti_foto' => 'bukti_pakan/laporan.jpg',
        ]);

        $this->actingAs($admin)
            ->get(route('jadwal.index', ['filter_bulan' => $month, 'tab' => 'completed']))
            ->assertOk()
            ->assertViewHas('activeTab', 'completed')
            ->assertSee('Jadwal &amp; Laporan', false)
            ->assertSee('Semua Jadwal')
            ->assertSee('Belum Diberi Makan')
            ->assertSee('Tidak Selesai')
            ->assertSee('Catatan verifikasi selesai.')
            ->assertSee('Bukti foto (1)')
            ->assertSee(asset('storage/bukti_pakan/laporan.jpg'), false)
            ->assertSee('Dilaporkan')
            ->assertDontSee('name="satwa_ids[]"', false);

        $this->get(route('jadwal.index', ['filter_bulan' => $month, 'tab' => 'generation']))
            ->assertOk()
            ->assertViewHas('activeTab', 'generation')
            ->assertSee('Pengacakan Jadwal')
            ->assertSee('id="generation-month"', false)
            ->assertSee('name="satwa_ids[]"', false)
            ->assertDontSee('Tampilkan Jadwal');
    }

    public function test_monthly_generator_renders_preselected_checklists_with_existing_submission_names(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $petugas->forceFill([
            'is_active' => true,
            'approved_at' => now(),
        ])->save();
        $satwa = $this->createSatwa(1);

        $this->actingAs($admin)
            ->get(route('jadwal.index', ['tab' => 'generation']))
            ->assertOk()
            ->assertSee('name="satwa_ids[]"', false)
            ->assertSee('name="petugas_ids[]"', false)
            ->assertSee(sprintf('value="%d"', $satwa->id), false)
            ->assertSee(sprintf('value="%d"', $petugas->id), false)
            ->assertSee('data-selection-action="all"', false)
            ->assertSee('data-selection-action="reset"', false)
            ->assertSee('checked', false)
            ->assertDontSee('<select id="generation-satwa"', false)
            ->assertDontSee('<select id="generation-petugas"', false);
    }

    public function test_admin_schedule_classifies_missed_tasks_and_filters_a_compact_page_by_status_and_date_range(): void
    {
        $this->travelTo(Carbon::parse('2026-06-15 12:00:00'));
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa(1);

        foreach ([
            ['2026-06-14', 'Pending'],
            ['2026-06-15', 'Pending'],
            ['2026-06-16', 'Pending'],
            ['2026-06-14', 'Selesai'],
        ] as [$date, $status]) {
            JadwalPakan::create([
                'satwa_id' => $satwa->id,
                'user_id' => $petugas->id,
                'petugas' => $petugas->name,
                'tanggal_tugas' => $date,
                'status' => $status,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('jadwal.index', ['filter_bulan' => '2026-06']))
            ->assertOk()
            ->assertViewHas('totalTugas', 4)
            ->assertViewHas('totalTidakSelesai', 1)
            ->assertViewHas('totalPending', 2)
            ->assertSee('Tidak Selesai')
            ->assertSee('Belum Diberi Makan');

        $this->get(route('jadwal.index', [
            'filter_bulan' => '2026-06',
            'filter_status' => 'missed',
            'filter_dari' => '2026-06-14',
            'filter_sampai' => '2026-06-15',
        ]))
            ->assertOk()
            ->assertViewHas('jadwal', function ($jadwal) {
                $tasksForDate = $jadwal->first();

                return $jadwal->count() === 1
                    && $jadwal->flatten(1)->count() === 1
                    && $tasksForDate->first()->display_status === 'Tidak Selesai';
            });
    }

    public function test_admin_schedule_renders_all_date_groups_without_pagination(): void
    {
        $this->travelTo(Carbon::parse('2026-06-15 12:00:00'));
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa(1);

        $satwaKedua = $this->createSatwa(2);
        foreach (range(0, 7) as $dayOffset) {
            $date = Carbon::parse('2026-06-15')->addDays($dayOffset)->toDateString();
            foreach ([$satwa, $satwaKedua] as $scheduledSatwa) {
                JadwalPakan::create([
                    'satwa_id' => $scheduledSatwa->id,
                    'user_id' => $petugas->id,
                    'petugas' => $petugas->name,
                    'tanggal_tugas' => $date,
                    'status' => 'Pending',
                ]);
            }
        }

        $this->actingAs($admin)
            ->get(route('jadwal.index', [
                'filter_bulan' => '2026-06',
                'filter_petugas_id' => $petugas->id,
            ]))
            ->assertOk()
            ->assertViewHas('jadwal', fn ($jadwal) => $jadwal->count() === 8
                && $jadwal->flatten(1)->count() === 16
                && $jadwal->every(fn ($tasksForDate) => $tasksForDate->count() === 2))
            ->assertSee('<details class="group overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"', false)
            ->assertDontSee('<details class="group overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" open>', false)
            ->assertDontSee('Menampilkan 1–', false)
            ->assertDontSee('aria-label="Pagination Navigation"', false)
            ->assertDontSee('page=2', false);
    }

    public function test_checkpoint_scan_cannot_use_an_assignment_scheduled_for_a_future_date(): void
    {
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa(1);
        $futureTask = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->addDay()->toDateString(),
            'status' => 'Pending',
        ]);
        $todayTask = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);

        $this->actingAs($petugas)
            ->postJson(route('petugas.checkpoint'), [
                'task_id' => $futureTask->id,
                'qr_payload' => app(SatwaCheckpointQr::class)->payloadFor($satwa),
            ])
            ->assertUnprocessable();

        $this->postJson(route('petugas.checkpoint'), [
            'task_id' => $todayTask->id,
            'qr_payload' => app(SatwaCheckpointQr::class)->payloadFor($satwa),
        ])->assertOk();

        $this->assertNotNull($todayTask->fresh()->checkpoint_at);
    }

    public function test_admin_can_preview_and_generate_only_selected_sessions_without_duplicates(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa(1);
        $morning = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2027-02-01',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
        ]);
        $payload = [
            'filter_bulan' => '2027-02',
            'satwa_ids' => [$satwa->id],
            'petugas_ids' => [$petugas->id],
            'sessions' => [JadwalPakan::SESSION_SORE],
        ];

        $this->actingAs($admin)
            ->postJson(route('jadwal.preview'), $payload)
            ->assertOk()
            ->assertJsonPath('animals', 1)
            ->assertJsonPath('days', 28)
            ->assertJsonPath('planned', 28)
            ->assertJsonPath('existing', 1)
            ->assertJsonPath('matching_existing', 0)
            ->assertJsonPath('new_tasks', 28);
        $this->assertSame(1, JadwalPakan::count());

        $this->post(route('jadwal.acak'), $payload)
            ->assertRedirect()
            ->assertSessionHas('success');

        $schedules = JadwalPakan::whereBetween('tanggal_tugas', ['2027-02-01', '2027-02-28'])->get();
        $this->assertCount(29, $schedules);
        $this->assertSame('Pagi', $morning->fresh()->sesi);
        $this->assertSame(28, $schedules->where('sesi', 'Sore')->count());

        $this->post(route('jadwal.acak'), $payload)
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame(29, JadwalPakan::whereBetween('tanggal_tugas', ['2027-02-01', '2027-02-28'])->count());
    }

    private function createSatwa(int $number): Satwa
    {
        return Satwa::create([
            'nama_satwa' => "Satwa Uji {$number}",
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
        ]);
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }
}
