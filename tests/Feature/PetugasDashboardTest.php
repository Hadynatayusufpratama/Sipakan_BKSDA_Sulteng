<?php

namespace Tests\Feature;

use App\Models\JadwalPakan;
use App\Models\Pakan;
use App\Models\Satwa;
use App\Models\User;
use App\Services\SatwaCheckpointQr;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PetugasDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_summarizes_current_month_tasks_reports_and_low_stock(): void
    {
        $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();

        foreach ([
            ['2026-11-01', 'Selesai'],
            ['2026-11-14', 'Pending'],
            ['2026-11-15', 'Pending'],
            ['2026-11-30', 'Pending'],
            ['2026-10-31', 'Selesai'],
            ['2026-12-01', 'Pending'],
        ] as [$date, $status]) {
            JadwalPakan::create([
                'satwa_id' => $satwa->id,
                'user_id' => $petugas->id,
                'petugas' => $petugas->name,
                'tanggal_tugas' => $date,
                'status' => $status,
            ]);
        }

        Pakan::create([
            'nama_pakan' => 'pisang',
            'satuan' => 'buah',
            'jumlah_stok' => 2,
            'batas_minimum' => 2,
        ]);
        Pakan::create([
            'nama_pakan' => 'Jagung',
            'satuan' => '5kg',
            'jumlah_stok' => 1.5,
            'batas_minimum' => 2,
        ]);
        Pakan::create([
            'nama_pakan' => 'Pelet',
            'satuan' => 'kg',
            'jumlah_stok' => 3,
            'batas_minimum' => 2,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('bulanIniLabel', 'November 2026')
            ->assertViewHas('totalSatwa', 1)
            ->assertViewHas('totalJadwalBulanIni', 4)
            ->assertViewHas('totalLaporanSelesaiBulanIni', 1)
            ->assertViewHas('totalBelumDiberiMakanBulanIni', 2)
            ->assertViewHas('totalTidakSelesaiBulanIni', 1)
            ->assertViewHas('persentaseSelesaiBulanIni', 25)
            ->assertViewHas('totalPakanMenipis', 2)
            ->assertSee('Ikhtisar Bulan Ini')
            ->assertSee('Belum Diberi Makan')
            ->assertSee('Tidak Selesai')
            ->assertSee('2 menipis')
            ->assertSee('Jadwal & Laporan', false)
            ->assertSee('Manajemen Petugas')
            ->assertDontSee('Log Aktivitas')
            ->assertDontSee('Riwayat</span>')
            ->assertSee('Persediaan Pakan')
            ->assertSee('Pisang')
            ->assertSee('2 buah', false)
            ->assertSee('Jagung')
            ->assertSee('1,5 kg')
            ->assertSee('Stok menipis')
            ->assertSee('Stok aman')
            ->assertDontSee('Ikhtisar hari ini');
    }

    public function test_dashboard_lists_only_todays_tasks_and_shows_completion_summary(): void
    {
        $petugas = $this->createUser('petugas');
        $this->actingAs($petugas);
        $satwa = $this->createSatwa();

        JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => 'Petugas A',
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Selesai',
            'catatan_petugas' => 'Pakan sudah diberikan.',
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => 'Petugas B',
            'tanggal_tugas' => now()->subDay()->toDateString(),
            'status' => 'Pending',
        ]);

        $this->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Jadwal Hari Ini')
            ->assertSee('Lihat laporan')
            ->assertDontSee('Petugas B');
    }

    public function test_petugas_dashboard_groups_sore_tasks_with_case_insensitive_session_values(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 16:00:00', config('app.timezone')));
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();

        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'sesi' => 'sore',
            'status' => 'Pending',
        ]);

        $this->assertDatabaseHas('jadwal_pakan', [
            'id' => $jadwal->id,
            'sesi' => JadwalPakan::SESSION_SORE,
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['tab' => 'home']))
            ->assertOk()
            ->assertViewHas('jadwalHariIni', fn ($tasks) => $tasks->contains('id', $jadwal->id))
            ->assertSee('Jadwal Sore')
            ->assertSee($satwa->nama_satwa)
            ->assertDontSee('Tidak ada tugas sesi Sore yang ditetapkan untuk Anda hari ini.');
    }

    public function test_petugas_dashboard_shows_morning_and_afternoon_tasks_together_for_the_selected_day_and_month(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00', config('app.timezone')));
        $petugas = $this->createUser('petugas');
        $satwaPagi = $this->createSatwa();
        $jadwalPagi = JadwalPakan::create([
            'satwa_id' => $satwaPagi->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
        ]);
        $jadwalSore = JadwalPakan::create([
            'satwa_id' => $satwaPagi->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'sesi' => JadwalPakan::SESSION_SORE,
            'status' => 'Pending',
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', [
                'tab' => 'tugas',
                'filter_bulan' => now()->format('Y-m'),
            ]))
            ->assertOk()
            ->assertViewHas('jadwalTugas', fn ($tasks) => $tasks->modelKeys() === [$jadwalPagi->id, $jadwalSore->id])
            ->assertViewHas('jadwalBulanan', fn ($tasks) => $tasks->modelKeys() === [$jadwalPagi->id, $jadwalSore->id])
            ->assertViewHas('activeSession', null)
            ->assertSee('Jadwal Pagi')
            ->assertSee('Jadwal Sore')
            ->assertSee($satwaPagi->nama_satwa)
            ->assertDontSee('Tidak ada tugas sesi Sore yang ditetapkan untuk Anda hari ini.');
    }

    public function test_petugas_schedule_uses_wita_date_when_application_timezone_differs(): void
    {
        config(['app.timezone' => 'UTC']);
        $this->travelTo(Carbon::parse('2026-11-30 17:30:00', 'UTC'));

        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $jadwalPagi = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-12-01',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
        ]);
        $jadwalSore = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-12-01',
            'sesi' => JadwalPakan::SESSION_SORE,
            'status' => 'Pending',
        ]);
        $yesterdaySchedule = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-11-30',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
        ]);

        $this->assertSame('Tidak Selesai', $yesterdaySchedule->display_status);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertViewHas('todayLabel', 'Selasa, 01 Desember 2026')
            ->assertViewHas('filterBulan', '2026-12')
            ->assertViewHas('jadwalTugas', fn ($tasks) => $tasks->modelKeys() === [$jadwalPagi->id, $jadwalSore->id])
            ->assertViewHas('jadwalBulanan', fn ($tasks) => $tasks->modelKeys() === [$jadwalPagi->id, $jadwalSore->id])
            ->assertSee('Jadwal Pagi')
            ->assertSee('Jadwal Sore')
            ->assertSee('Buka formulir laporan');
    }

    public function test_petugas_home_shows_a_friendly_empty_state_when_no_tasks_are_due_today(): void
    {
        $this->actingAs($this->createUser('petugas'))
            ->get(route('petugas.dashboard', ['tab' => 'home']))
            ->assertOk()
            ->assertSee('Jadwal Hari Ini')
            ->assertSee('Tidak ada jadwal pemberian pakan untuk hari ini.')
            ->assertDontSee('Agenda bulanan');
    }

    public function test_petugas_monthly_schedule_filters_three_statuses_and_shows_completed_evidence(): void
    {
        $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();

        $completed = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-11-10',
            'status' => 'Selesai',
            'catatan_petugas' => 'Kondisi satwa terpantau baik.',
            'bukti_fotos' => ['bukti_pakan/bukti-1.jpg', 'bukti_pakan/bukti-2.jpg'],
        ]);
        $missedTask = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-11-14',
            'status' => 'Pending',
        ]);
        $todayPendingTask = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-11-15',
            'status' => 'Pending',
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-11-16',
            'status' => 'Pending',
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['filter_bulan' => '2026-11', 'tab' => 'tugas']))
            ->assertOk()
            ->assertViewHas('jadwalTugas', fn ($tasks) => $tasks->count() === 1
                && $tasks->first()->id === $todayPendingTask->id)
            ->assertViewHas('totalTugasBulanan', 4)
            ->assertViewHas('tugasSelesaiBulanan', 1)
            ->assertViewHas('totalBelumDiberiMakanBulanan', 2)
            ->assertViewHas('totalTidakSelesaiBulanan', 1)
            ->assertSee('Semua Jadwal')
            ->assertSee('Belum Diberi Makan')
            ->assertSee('Tidak Selesai')
            ->assertSee('Lihat laporan · 2 foto')
            ->assertSee('Kondisi satwa terpantau baik.')
            ->assertSee(asset('storage/bukti_pakan/bukti-2.jpg'), false)
            ->assertSee('Dilaporkan')
            ->assertSee('id="task-details-'.$todayPendingTask->id.'" data-task-details', false)
            ->assertDontSee('id="task-details-'.$missedTask->id.'"', false)
            ->assertSee('Tanggal tugas telah lewat. Formulir laporan tidak tersedia untuk jadwal ini.')
            ->assertSee('data-schedule-day', false)
            ->assertSee('<details data-schedule-day class="group overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">', false);

        $this->get(route('petugas.dashboard', [
            'filter_bulan' => '2026-11',
            'filter_status' => 'missed',
            'tab' => 'tugas',
        ]))
            ->assertOk()
            ->assertViewHas('filterStatus', 'missed')
            ->assertViewHas('jadwalBulanan', fn ($tasks) => $tasks->count() === 1
                && $tasks->first()->display_status === 'Tidak Selesai')
            ->assertViewHas('jadwalTugas', fn ($tasks) => $tasks->isEmpty())
            ->assertSee('Tidak ada penugasan hari ini yang cocok dengan filter.')
            ->assertDontSee('id="task-details-'.$missedTask->id.'"', false);

        $this->get(route('petugas.dashboard', [
            'filter_bulan' => '2026-11',
            'filter_status' => 'pending',
            'tab' => 'tugas',
        ]))
            ->assertOk()
            ->assertViewHas('jadwalBulanan', fn ($tasks) => $tasks->count() === 2
                && $tasks->every(fn ($task) => $task->display_status === 'Belum Diberi Makan'))
            ->assertViewHas('jadwalTugas', fn ($tasks) => $tasks->count() === 1
                && $tasks->first()->id === $todayPendingTask->id)
            ->assertSee('id="task-details-'.$todayPendingTask->id.'" data-task-details', false)
            ->assertDontSee('Tanggal tugas telah lewat.')
            ->assertDontSee('id="task-details-'.$missedTask->id.'"', false);

        $this->get(route('petugas.dashboard', [
            'filter_bulan' => '2026-11',
            'filter_status' => 'completed',
            'tab' => 'tugas',
        ]))
            ->assertOk()
            ->assertViewHas('jadwalBulanan', fn ($tasks) => $tasks->count() === 1
                && $tasks->first()->id === $completed->id)
            ->assertViewHas('jadwalTugas', fn ($tasks) => $tasks->isEmpty())
            ->assertSee('Catatan')
            ->assertSee('Dilaporkan');
    }

    public function test_home_is_schedule_focused_while_tugas_contains_feed_and_report_workflow(): void
    {
        $petugas = $this->createUser('petugas');
        $this->createUser('petugas');
        $inactivePetugas = $this->createUser('petugas');
        $inactivePetugas->forceFill(['is_active' => false])->save();
        $satwa = $this->createSatwa();
        Satwa::create([
            'nama_satwa' => 'Satwa Aktif Kedua',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 2,
        ]);
        Satwa::create([
            'nama_satwa' => 'Satwa Nonaktif',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 4,
            'is_active' => false,
        ]);
        $satwaKemarin = Satwa::create([
            'nama_satwa' => 'Jadwal Kemarin',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'is_active' => false,
        ]);
        $task = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwaKemarin->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->subDay()->toDateString(),
            'status' => 'Pending',
        ]);
        Pakan::create([
            'nama_pakan' => 'Pisang',
            'satuan' => 'buah',
            'jumlah_stok' => 12,
            'batas_minimum' => 2,
        ]);
        Pakan::create([
            'nama_pakan' => 'Jagung',
            'satuan' => 'kg',
            'jumlah_stok' => 1,
            'batas_minimum' => 1,
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['tab' => 'home']))
            ->assertOk()
            ->assertViewHas('pakans', fn ($pakans) => $pakans->count() === 2)
            ->assertSee('Jadwal Hari Ini')
            ->assertSee('Satwa')
            ->assertSee('3 ekor terdata aktif')
            ->assertSee('Pakan tersedia')
            ->assertSee('jenis')
            ->assertSee('1 stok menipis')
            ->assertSee('12 buah', false)
            ->assertSee('Petugas')
            ->assertSee('Petugas aktif dan disetujui')
            ->assertSee('Deadline 11:00 WITA')
            ->assertSee('Buka tugas · Scan QR')
            ->assertDontSee('Satwa Nonaktif')
            ->assertDontSee('Jadwal Kemarin')
            ->assertDontSee('Agenda bulanan')
            ->assertDontSee('Jadwal tugas per bulan')
            ->assertDontSee('data-checkpoint-scan', false)
            ->assertDontSee('name="bukti_fotos[]"', false);

        $this->scanCheckpoint($task, $satwa);

        $this->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Persediaan pakan')
            ->assertSee('12 buah', false)
            ->assertSee('Semua Jadwal')
            ->assertSee('Belum Diberi Makan')
            ->assertSee('Penugasan Hari Ini')
            ->assertSee('name="bukti_fotos[]"', false)
            ->assertSee('0 / 5 foto');
    }

    public function test_dashboard_daily_notice_only_lists_the_authenticated_officers_pending_tasks(): void
    {
        $petugas = $this->createUser('petugas');
        $petugasLain = $this->createUser('petugas');
        $satwaPetugas = $this->createSatwa();
        $satwaPetugasLain = Satwa::create([
            'nama_satwa' => 'Satwa Petugas Lain',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Lain',
            'status' => 'Dalam pemantauan',
        ]);
        $jadwalPetugas = JadwalPakan::create([
            'satwa_id' => $satwaPetugas->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwaPetugasLain->id,
            'user_id' => $petugasLain->id,
            'petugas' => $petugasLain->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee("Halo {$petugas->name}")
            ->assertSee($satwaPetugas->nama_satwa)
            ->assertSee('href="#task-'.$jadwalPetugas->id.'"', false)
            ->assertDontSee($satwaPetugasLain->nama_satwa);
    }

    public function test_dashboard_offers_gallery_upload_for_checkpoint_qr_images(): void
    {
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Atau Unggah Foto QR dari Galeri')
            ->assertSee('accept="image/jpeg,image/png,.jpg,.jpeg,.png"', false)
            ->assertSee('data-checkpoint-upload', false)
            ->assertSee('id="task-details-'.$jadwal->id.'" data-task-details class="group overflow-hidden rounded-xl border border-slate-200 bg-slate-50"', false);
    }

    public function test_dashboard_does_not_render_the_recurring_auto_refresh_script(): void
    {
        $petugas = $this->createUser('petugas');

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertDontSee('let hasUnsavedChanges = false;', false)
            ->assertDontSee('}, 5000);', false);
    }

    public function test_petugas_report_saves_photo_and_updates_task_for_dwh(): void
    {
        Storage::fake('public');

        $petugas = $this->createUser('petugas');
        $petugasLain = $this->createUser('petugas');
        $this->actingAs($petugas);
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => 'Petugas A',
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        $satwaLain = Satwa::create([
            'nama_satwa' => 'Satwa Uji Dua',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Uji',
            'status' => 'Dalam pemantauan',
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwaLain->id,
            'user_id' => $petugasLain->id,
            'petugas' => 'Petugas B',
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);

        $this->scanCheckpoint($jadwal, $satwa);

        $this->post(route('petugas.laporan', $jadwal->id), [
            'catatan_petugas' => 'Pakan sudah diberikan dengan baik.',
            'bukti_fotos' => [UploadedFile::fake()->image('bukti.jpg')],
            'latitude' => '-0.8987654',
            'longitude' => '119.8701234',
        ])
            ->assertRedirect(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertSessionHas('success');

        $jadwal->refresh();
        $this->assertSame('Selesai', $jadwal->status);
        $this->assertSame('Pakan sudah diberikan dengan baik.', $jadwal->catatan_petugas);
        $this->assertSame('-0.8987654', (string) $jadwal->latitude);
        $this->assertSame('119.8701234', (string) $jadwal->longitude);
        $this->assertStringStartsWith('bukti_pakan/', $jadwal->bukti_foto);
        Storage::disk('public')->assertExists($jadwal->bukti_foto);

        $admin = $this->createUser('admin');
        $this->actingAs($admin);
        $dwhResponse = $this->get(route('dwh.index'))
            ->assertOk()
            ->assertSee('>2</p>', false)
            ->assertSee('>1</p>', false)
            ->assertSee('50%')
            ->assertDontSee('Kandang Pantau')
            ->assertSee('1 / 2 tugas selesai')
            ->assertSee('Ringkasan pemberian pakan')
            ->assertSee('Beban tugas per Petugas')
            ->assertSee('Pemakaian &amp; stok pakan', false)
            ->assertDontSee('Contoh Telemetri IoT Kandang')
            ->assertDontSee('28.4 °C');
        $dwhResponse
            ->assertViewHas('totalJadwal', 2)
            ->assertViewHas('jadwalSelesai', 1)
            ->assertViewHas('jadwalPending', 1)
            ->assertViewHas('jadwalTidakSelesai', 0)
            ->assertViewHas('activePetugas', 2)
            ->assertViewHas('workload', function ($workload) {
                return $workload->count() === 2
                    && $workload->sum('assigned') === 2
                    && $workload->sum('completed') === 1;
            });

        $this->get(route('riwayat'))
            ->assertOk()
            ->assertSee('Pakan sudah diberikan dengan baik.')
            ->assertSee('Petugas A')
            ->assertSee(asset('storage/'.$jadwal->bukti_foto))
            ->assertDontSee('Petugas B');

        $this->get(route('jadwal.index'))
            ->assertOk()
            ->assertSee('Koordinat GPS: -0.898765, 119.870123')
            ->assertSee('https://maps.google.com/?q=-0.8987654,119.8701234', false);
    }

    public function test_petugas_can_submit_five_photos_and_admin_can_preview_new_and_legacy_photos(): void
    {
        Storage::fake('public');

        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        $this->actingAs($petugas);
        $this->scanCheckpoint($jadwal, $satwa);
        $photos = collect(range(1, 5))
            ->map(fn (int $number) => UploadedFile::fake()->image("bukti-{$number}.jpg"))
            ->all();

        $this->actingAs($petugas)
            ->post(route('petugas.laporan', $jadwal), [
                'catatan_petugas' => 'Pemberian pakan terlaksana.',
                'bukti_fotos' => $photos,
            ])
            ->assertRedirect(route('petugas.dashboard', ['tab' => 'tugas']));

        $jadwal->refresh();
        $this->assertCount(5, $jadwal->foto_laporan);
        $this->assertSame($jadwal->foto_laporan[0], $jadwal->bukti_foto);
        $this->assertSame($jadwal->foto_laporan, $jadwal->bukti_fotos);
        foreach ($jadwal->foto_laporan as $photoPath) {
            Storage::disk('public')->assertExists($photoPath);
        }

        Storage::disk('public')->put('bukti_pakan/legacy.jpg', 'legacy photo');
        $legacyTask = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->subDay()->toDateString(),
            'status' => 'Selesai',
            'bukti_foto' => 'bukti_pakan/legacy.jpg',
        ]);

        $this->actingAs($this->createUser('admin'))
            ->get(route('riwayat'))
            ->assertOk()
            ->assertSee('Dilaporkan')
            ->assertSee('Bukti foto (5)')
            ->assertSee('aria-label="Perbesar foto 5 dari 5"', false)
            ->assertSee('Bukti foto (1)')
            ->assertSee(asset('storage/bukti_pakan/legacy.jpg'), false)
            ->assertSee('Foto sebelumnya')
            ->assertSee('Pratinjau bukti foto laporan');

        $this->assertSame(['bukti_pakan/legacy.jpg'], $legacyTask->fresh()->foto_laporan);
    }

    public function test_report_upload_rejects_more_than_five_or_non_image_photos(): void
    {
        Storage::fake('public');

        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        $this->actingAs($petugas);
        $this->scanCheckpoint($jadwal, $satwa);

        $this->post(route('petugas.laporan', $jadwal), [
            'catatan_petugas' => 'Laporan.',
            'bukti_fotos' => collect(range(1, 6))
                ->map(fn (int $number) => UploadedFile::fake()->image("bukti-{$number}.jpg"))
                ->all(),
        ])->assertSessionHasErrors('bukti_fotos');

        $this->post(route('petugas.laporan', $jadwal), [
            'catatan_petugas' => 'Laporan.',
            'bukti_fotos' => [UploadedFile::fake()->create('catatan.txt', 10, 'text/plain')],
        ])->assertSessionHasErrors('bukti_fotos.0');

        $this->assertSame('Pending', $jadwal->fresh()->status);
        Storage::disk('public')->assertDirectoryEmpty('bukti_pakan');
    }

    public function test_report_rejects_coordinates_outside_valid_ranges(): void
    {
        Storage::fake('public');

        $petugas = $this->createUser('petugas');
        $this->actingAs($petugas);
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        $this->scanCheckpoint($jadwal, $satwa);

        $this->post(route('petugas.laporan', $jadwal), [
            'catatan_petugas' => 'Pakan sudah diberikan.',
            'bukti_fotos' => [UploadedFile::fake()->image('bukti.jpg')],
            'latitude' => '91',
            'longitude' => '181',
        ])->assertSessionHasErrors(['latitude', 'longitude']);

        $this->assertSame('Pending', $jadwal->fresh()->status);
        Storage::disk('public')->assertDirectoryEmpty('bukti_pakan');
    }

    public function test_report_rejects_non_pending_or_non_today_tasks(): void
    {
        Storage::fake('public');

        $petugas = $this->createUser('petugas');
        $this->actingAs($petugas);
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => 'Petugas A',
            'tanggal_tugas' => now()->subDay()->toDateString(),
            'status' => 'Pending',
        ]);

        $this->post(route('petugas.laporan', $jadwal->id), [
            'catatan_petugas' => 'Laporan terlambat.',
            'bukti_fotos' => [UploadedFile::fake()->image('bukti.jpg')],
        ])->assertNotFound();

        $this->assertSame('Pending', $jadwal->fresh()->status);
        Storage::disk('public')->assertDirectoryEmpty('bukti_pakan');
    }

    public function test_checkpoint_requires_a_valid_qr_and_the_assigned_todays_task(): void
    {
        $petugas = $this->createUser('petugas');
        $petugasLain = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        $qrPayload = app(SatwaCheckpointQr::class)->payloadFor($satwa);
        $forgedPayload = json_decode($qrPayload, true);
        $forgedPayload['signature'] = str_repeat('0', 64);

        $this->actingAs($petugas)
            ->postJson(route('petugas.checkpoint'), [
                'task_id' => $jadwal->id,
                'qr_payload' => json_encode($forgedPayload),
            ])
            ->assertUnprocessable();
        $this->assertEmpty(session("petugas_checkpoint_scans_{$petugas->id}", []));

        $this->actingAs($petugasLain)
            ->postJson(route('petugas.checkpoint'), [
                'task_id' => $jadwal->id,
                'qr_payload' => $qrPayload,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Jadwal pakan untuk satwa ini belum didistribusikan hari ini.')
            ->assertJsonPath('errors.task_id.0', 'Jadwal pakan untuk satwa ini belum didistribusikan hari ini.');
        $this->assertEmpty(session("petugas_checkpoint_scans_{$petugasLain->id}", []));

        $this->actingAs($petugas)
            ->postJson(route('petugas.checkpoint'), [
                'task_id' => $jadwal->id,
                'qr_payload' => $qrPayload,
            ])
            ->assertOk()
            ->assertJsonPath('task_id', $jadwal->id)
            ->assertJsonPath('scanned_at', session("petugas_checkpoint_scans_{$petugas->id}.{$jadwal->id}"));

        $scannedAt = session("petugas_checkpoint_scans_{$petugas->id}.{$jadwal->id}");
        $this->assertNotEmpty($scannedAt);

        $this->postJson(route('petugas.checkpoint'), [
            'task_id' => $jadwal->id,
            'qr_payload' => $qrPayload,
        ])->assertOk()->assertJsonPath('scanned_at', $scannedAt);

        $this->assertSame($scannedAt, session("petugas_checkpoint_scans_{$petugas->id}.{$jadwal->id}"));
    }

    public function test_checkpoint_uses_the_local_calendar_date_for_today_tasks(): void
    {
        $this->travelTo(Carbon::parse('2026-11-16 17:00:00', 'UTC'));
        $this->assertSame('2026-11-17', now()->toDateString());

        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        DB::table('jadwal_pakan')
            ->where('id', $jadwal->id)
            ->update(['updated_at' => now()->subMinute()]);
        $qrPayload = app(SatwaCheckpointQr::class)->payloadFor($satwa);

        $this->actingAs($petugas)
            ->postJson(route('petugas.checkpoint'), [
                'task_id' => $jadwal->id,
                'qr_payload' => $qrPayload,
            ])
            ->assertOk()
            ->assertJsonPath('task_id', $jadwal->id);

        $this->assertTrue($jadwal->fresh()->updated_at->equalTo(now()));
        $this->assertNotEmpty(session("petugas_checkpoint_scans_{$petugas->id}.{$jadwal->id}"));
    }

    public function test_checkpoint_and_report_work_without_a_checkpoint_column(): void
    {
        Schema::table('jadwal_pakan', function (Blueprint $table) {
            $table->dropColumn('checkpoint_at');
        });
        $this->assertFalse(Schema::hasColumn('jadwal_pakan', 'checkpoint_at'));

        Storage::fake('public');
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        $qrPayload = app(SatwaCheckpointQr::class)->payloadFor($satwa);

        $this->actingAs($petugas)
            ->postJson(route('petugas.checkpoint'), [
                'task_id' => $jadwal->id,
                'qr_payload' => $qrPayload,
            ])
            ->assertOk()
            ->assertJsonPath('task_id', $jadwal->id);

        $this->assertNotNull($jadwal->fresh()->updated_at);

        $this->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Checkpoint tercatat')
            ->assertSee('Kirim Laporan & Tandai Selesai', false);

        $this->post(route('petugas.laporan', $jadwal), [
            'catatan_petugas' => 'Laporan tanpa kolom checkpoint khusus.',
            'bukti_fotos' => [UploadedFile::fake()->image('bukti.jpg')],
        ])->assertRedirect(route('petugas.dashboard', ['tab' => 'tugas']));

        $this->assertSame('Selesai', $jadwal->fresh()->status);
    }

    public function test_petugas_cannot_submit_a_report_before_scanning_checkpoint(): void
    {
        Storage::fake('public');

        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);

        $this->actingAs($petugas)->post(route('petugas.laporan', $jadwal), [
            'catatan_petugas' => 'Pakan sudah diberikan.',
            'bukti_fotos' => [UploadedFile::fake()->image('bukti.jpg')],
        ])->assertNotFound();

        $this->assertSame('Pending', $jadwal->fresh()->status);
        $this->assertEmpty(session("petugas_checkpoint_scans_{$petugas->id}", []));
        Storage::disk('public')->assertDirectoryEmpty('bukti_pakan');
    }

    public function test_checkpoint_rejects_a_qr_scan_for_a_different_assigned_date(): void
    {
        Storage::fake('public');

        $petugas = $this->createUser('petugas');
        $satwaHariIni = $this->createSatwa();
        $satwaTertunda = Satwa::create([
            'nama_satwa' => 'Satwa Tugas Tertunda',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Tertunda',
            'status' => 'Dalam pemantauan',
        ]);
        $jadwalHariIni = JadwalPakan::create([
            'satwa_id' => $satwaHariIni->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        $jadwalTertunda = JadwalPakan::create([
            'satwa_id' => $satwaTertunda->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->subDay()->toDateString(),
            'status' => 'Pending',
        ]);
        $qrPayload = app(SatwaCheckpointQr::class)->payloadFor($satwaTertunda);

        $this->actingAs($petugas)
            ->postJson(route('petugas.checkpoint'), [
                'task_id' => $jadwalHariIni->id,
                'qr_payload' => $qrPayload,
            ])
            ->assertUnprocessable();
        $this->assertEmpty(session("petugas_checkpoint_scans_{$petugas->id}.{$jadwalTertunda->id}"));

        $this->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee($satwaTertunda->nama_satwa)
            ->assertDontSee('Kirim Laporan & Tandai Selesai', false);
    }

    public function test_petugas_history_shows_completed_reports_and_excludes_pending_tasks(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('bukti_pakan/laporan.jpg', 'test-image');

        $petugas = $this->createUser('petugas');
        $this->actingAs($petugas);
        $satwa = $this->createSatwa();
        JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => 'Petugas Riwayat',
            'tanggal_tugas' => now()->subDay()->toDateString(),
            'status' => 'Selesai',
            'catatan_petugas' => 'Laporan historis selesai.',
            'bukti_foto' => 'bukti_pakan/laporan.jpg',
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => 'Petugas Riwayat',
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
            'catatan_petugas' => 'Catatan tugas pending.',
        ]);

        $this->get(route('petugas.riwayat'))
            ->assertOk()
            ->assertSee('Riwayat Laporan')
            ->assertDontSee('Kandang Uji')
            ->assertSee('Petugas Riwayat')
            ->assertSee('Laporan historis selesai.')
            ->assertSee(asset('storage/bukti_pakan/laporan.jpg'))
            ->assertSee('laporan.jpg')
            ->assertDontSee('Catatan tugas pending.');
    }

    public function test_petugas_history_filters_completed_reports_by_month_and_specific_date(): void
    {
        $petugas = $this->createUser('petugas');
        $this->actingAs($petugas);
        $satwa = $this->createSatwa();
        $selectedMonth = now()->subMonth()->startOfMonth();
        $firstDate = $selectedMonth->copy()->addDays(3)->toDateString();
        $secondDate = $selectedMonth->copy()->addDays(9)->toDateString();
        $outsideDate = now()->startOfMonth()->addDays(2)->toDateString();

        foreach ([
            [$firstDate, 'Laporan tanggal pertama'],
            [$secondDate, 'Laporan tanggal kedua'],
            [$outsideDate, 'Laporan bulan lain'],
        ] as [$date, $note]) {
            JadwalPakan::create([
                'satwa_id' => $satwa->id,
                'user_id' => $petugas->id,
                'petugas' => $petugas->name,
                'tanggal_tugas' => $date,
                'status' => 'Selesai',
                'catatan_petugas' => $note,
            ]);
        }

        $month = $selectedMonth->format('Y-m');
        $this->get(route('petugas.riwayat', ['filter_bulan' => $month]))
            ->assertOk()
            ->assertSee('Laporan tanggal pertama')
            ->assertSee('Laporan tanggal kedua')
            ->assertDontSee('Laporan bulan lain')
            ->assertSee('2 laporan');

        $this->get(route('petugas.riwayat', [
            'filter_bulan' => $month,
            'filter_tanggal' => $firstDate,
        ]))
            ->assertOk()
            ->assertSee('Laporan tanggal pertama')
            ->assertDontSee('Laporan tanggal kedua')
            ->assertDontSee('Laporan bulan lain')
            ->assertSee('1 laporan');
    }

    public function test_petugas_history_rejects_a_date_outside_the_selected_month_without_losing_month_results(): void
    {
        $petugas = $this->createUser('petugas');
        $this->actingAs($petugas);
        $satwa = $this->createSatwa();
        $selectedDate = now()->subMonth()->startOfMonth()->addDays(4)->toDateString();
        JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => $selectedDate,
            'status' => 'Selesai',
            'catatan_petugas' => 'Laporan dalam bulan terpilih',
        ]);

        $this->get(route('petugas.riwayat', [
            'filter_bulan' => now()->subMonth()->format('Y-m'),
            'filter_tanggal' => now()->format('Y-m-d'),
        ]))
            ->assertOk()
            ->assertSee('Tanggal yang dipilih harus berada dalam bulan yang sama')
            ->assertSee('Laporan dalam bulan terpilih')
            ->assertSee('Reset filter');
    }

    public function test_petugas_history_stacks_notes_above_the_five_photo_gallery(): void
    {
        $petugas = $this->createUser('petugas');
        $this->actingAs($petugas);
        $satwa = $this->createSatwa();
        $photos = collect(range(1, 5))
            ->map(fn ($index) => "bukti_pakan/riwayat-{$index}.jpg")
            ->all();

        JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->subDay()->toDateString(),
            'status' => 'Selesai',
            'catatan_petugas' => 'Catatan untuk laporan dengan lima foto.',
            'bukti_fotos' => $photos,
        ]);

        $this->get(route('petugas.riwayat'))
            ->assertOk()
            ->assertSee('Catatan untuk laporan dengan lima foto.')
            ->assertSee('Bukti foto (5)')
            ->assertSee('space-y-3 border-t border-slate-100 pt-3', false)
            ->assertSee('grid w-full min-w-0 grid-cols-2 gap-2.5 sm:grid-cols-3', false)
            ->assertSee('aria-label="Perbesar foto 5 dari 5"', false)
            ->assertDontSee('min-[390px]:flex-row', false);
    }

    public function test_petugas_profile_and_navigation_use_petugas_routes(): void
    {
        $this->actingAs($this->createUser('petugas'));

        $this->get(route('petugas.profil'))
            ->assertOk()
            ->assertSee('Sektor Pemeliharaan Satwa')
            ->assertSee('Siap digunakan')
            ->assertSee(route('petugas.dashboard', ['tab' => 'home']), false)
            ->assertSee(route('petugas.dashboard', ['tab' => 'tugas']), false)
            ->assertSee(route('petugas.riwayat'), false)
            ->assertSee(route('petugas.profil'), false)
            ->assertDontSee(route('profil'), false);
    }

    public function test_petugas_can_view_active_satwa_but_not_inactive_satwa(): void
    {
        $this->actingAs($this->createUser('petugas'));
        $activeSatwa = $this->createSatwa();
        $inactiveSatwa = Satwa::create([
            'nama_satwa' => 'Satwa Arsip',
            'kategori' => 'Aves',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Arsip',
            'status' => 'Dalam pemantauan',
            'is_active' => false,
        ]);

        $this->get(route('petugas.satwa'))
            ->assertOk()
            ->assertSee('Satwa Aktif')
            ->assertSee($activeSatwa->nama_satwa)
            ->assertDontSee('Kandang:')
            ->assertDontSee('Dalam pemantauan')
            ->assertDontSee($inactiveSatwa->nama_satwa);
    }

    public function test_admin_satwa_changes_are_reflected_and_deleting_satwa_preserves_completed_history(): void
    {
        Storage::fake('public');
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $this->actingAs($admin);

        $this->post(route('satwa.store'), [
            'nama_satwa' => 'Satwa Baru',
            'kategori' => 'Reptil',
            'jumlah_ekor' => 2,
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('satwa', [
            'nama_satwa' => 'Satwa Baru',
            'kandang' => null,
            'status' => null,
        ]);
        $this->get(route('satwa.index'))
            ->assertOk()
            ->assertDontSee('Kandang / Lokasi')
            ->assertDontSee('name="status"', false)
            ->assertDontSee('Status</label>');

        $satwa = $this->createSatwa();
        Storage::disk('public')->put('bukti_pakan/laporan.jpg', 'test-image');
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => 'Petugas A',
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Selesai',
            'catatan_petugas' => 'Laporan untuk satwa ini.',
            'bukti_foto' => 'bukti_pakan/laporan.jpg',
        ]);

        $this->put(route('satwa.update', $satwa), [
            'nama_satwa' => 'Satwa Diperbarui',
            'kategori' => 'Aves',
            'jumlah_ekor' => 3,
        ])->assertRedirect();

        $this->actingAs($petugas)->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Satwa Diperbarui')
            ->assertDontSee('Kandang Uji')
            ->assertSee('Persediaan pakan')
            ->assertSee('3 ekor');

        $this->actingAs($admin)->delete(route('satwa.destroy', $satwa))
            ->assertRedirect();

        $this->assertDatabaseHas('satwa', ['id' => $satwa->id, 'is_active' => 0]);
        $this->assertDatabaseHas('jadwal_pakan', ['id' => $jadwal->id, 'status' => 'Selesai']);
        Storage::disk('public')->assertExists('bukti_pakan/laporan.jpg');
        $this->actingAs($petugas)->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Laporan untuk satwa ini.');
    }

    public function test_randomizer_preserves_completed_tasks_and_schedules_remaining_satwa(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('bukti_pakan/selesai.jpg', 'bukti');

        $admin = $this->createUser('admin');
        $petugasPertama = $this->createUser('petugas');
        $petugasKedua = $this->createUser('petugas');
        $this->actingAs($admin);
        $satwaPertama = $this->createSatwa();
        $satwaKedua = Satwa::create([
            'nama_satwa' => 'Satwa Uji Dua',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Uji Dua',
            'status' => 'Dalam pemantauan',
        ]);

        $jadwalSelesai = JadwalPakan::create([
            'satwa_id' => $satwaPertama->id,
            'user_id' => $petugasPertama->id,
            'petugas' => $petugasPertama->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Selesai',
            'catatan_petugas' => 'Jadwal lama.',
            'bukti_foto' => 'bukti_pakan/selesai.jpg',
        ]);
        $jadwalKemarin = JadwalPakan::create([
            'satwa_id' => $satwaPertama->id,
            'user_id' => $petugasPertama->id,
            'petugas' => 'Petugas Kemarin',
            'tanggal_tugas' => now()->subDay()->toDateString(),
            'status' => 'Pending',
        ]);

        $this->post(route('jadwal.acak'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $jadwalHariIni = JadwalPakan::whereDate('tanggal_tugas', now()->toDateString())->get();
        $this->assertCount(4, $jadwalHariIni);
        $this->assertEqualsCanonicalizing(
            [$satwaPertama->id, $satwaKedua->id],
            $jadwalHariIni->pluck('satwa_id')->unique()->all()
        );
        $this->assertSame('Selesai', $jadwalSelesai->fresh()->status);
        $this->assertSame('bukti_pakan/selesai.jpg', $jadwalSelesai->fresh()->bukti_foto);
        $this->assertCount(3, $jadwalHariIni->where('status', 'Pending'));
        $this->assertContains($jadwalHariIni->firstWhere('status', 'Pending')->user_id, [
            $petugasPertama->id,
            $petugasKedua->id,
        ]);
        Storage::disk('public')->assertExists('bukti_pakan/selesai.jpg');
        if ($jadwalKemarin->tanggal_tugas >= now()->startOfMonth()->toDateString()) {
            $this->assertDatabaseHas('jadwal_pakan', ['id' => $jadwalKemarin->id, 'status' => 'Pending']);
            $this->assertDatabaseHas('jadwal_pakan', [
                'satwa_id' => $satwaPertama->id,
                'tanggal_tugas' => $jadwalKemarin->tanggal_tugas,
                'status' => 'Pending',
            ]);
        } else {
            $this->assertDatabaseHas('jadwal_pakan', ['id' => $jadwalKemarin->id]);
        }
    }

    public function test_randomizer_keeps_existing_tasks_if_no_petugas_account_is_available(): void
    {
        $this->actingAs($this->createUser('admin'));
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'petugas' => 'Petugas Lama',
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);

        $this->post(route('jadwal.acak'))
            ->assertRedirect()
            ->assertSessionHas('error', 'Belum ada akun Petugas aktif dan terverifikasi untuk menerima jadwal.');

        $this->assertDatabaseHas('jadwal_pakan', [
            'id' => $jadwal->id,
            'status' => 'Pending',
        ]);
    }

    public function test_randomizer_assigns_active_satwa_fairly_only_to_approved_active_petugas(): void
    {
        $this->actingAs($this->createUser('admin'));
        $approvedPetugas = [
            $this->createUser('petugas'),
            $this->createUser('petugas'),
        ];
        $unapprovedPetugas = $this->createUser('petugas');
        $unapprovedPetugas->forceFill(['approved_at' => null])->save();

        foreach (range(1, 5) as $number) {
            Satwa::create([
                'nama_satwa' => "Satwa Uji {$number}",
                'kategori' => 'Mamalia',
                'jumlah_ekor' => 1,
                'kandang' => 'Kandang Uji',
                'status' => 'Dalam pemantauan',
            ]);
        }

        $this->post(route('jadwal.acak'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $jadwalHariIni = JadwalPakan::whereDate('tanggal_tugas', now()->toDateString())->get();
        $this->assertCount(10, $jadwalHariIni);
        $this->assertEmpty($jadwalHariIni->where('user_id', $unapprovedPetugas->id));
        $this->assertEqualsCanonicalizing(
            collect($approvedPetugas)->pluck('id')->all(),
            $jadwalHariIni->pluck('user_id')->unique()->all()
        );
        $this->assertTrue($jadwalHariIni
            ->groupBy('satwa_id')
            ->every(fn ($animalSchedules) => $animalSchedules->pluck('sesi')->unique()->count() === 2
                && $animalSchedules->pluck('user_id')->unique()->count() === 1
                && $animalSchedules->pluck('petugas')->unique()->count() === 1));

        $jumlahPerPetugas = $jadwalHariIni->countBy('user_id');
        $this->assertLessThanOrEqual(
            2,
            abs($jumlahPerPetugas->get($approvedPetugas[0]->id) - $jumlahPerPetugas->get($approvedPetugas[1]->id))
        );
    }

    public function test_randomizer_assigns_only_active_satwa_to_active_petugas(): void
    {
        $this->actingAs($this->createUser('admin'));
        $activePetugas = $this->createUser('petugas');
        $inactivePetugas = $this->createUser('petugas');
        $inactivePetugas->is_active = false;
        $inactivePetugas->save();

        $activeSatwa = $this->createSatwa();
        $inactiveSatwa = Satwa::create([
            'nama_satwa' => 'Satwa Tidak Aktif',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Nonaktif',
            'status' => 'Dalam pemantauan',
            'is_active' => false,
        ]);

        $this->post(route('jadwal.acak'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $jadwalHariIni = JadwalPakan::whereDate('tanggal_tugas', now()->toDateString())->get();
        $this->assertCount(2, $jadwalHariIni);
        $this->assertSame($activeSatwa->id, $jadwalHariIni->first()->satwa_id);
        $this->assertSame($activePetugas->id, $jadwalHariIni->first()->user_id);
        $this->assertDatabaseMissing('jadwal_pakan', [
            'satwa_id' => $inactiveSatwa->id,
            'tanggal_tugas' => now()->toDateString(),
        ]);
    }

    public function test_randomized_assignment_report_updates_petugas_and_admin_views(): void
    {
        Storage::fake('public');

        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();

        $this->actingAs($admin)
            ->post(route('jadwal.acak'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $jadwal = JadwalPakan::whereDate('tanggal_tugas', now()->toDateString())->firstOrFail();
        $this->actingAs($admin)
            ->get(route('satwa.index'))
            ->assertOk()
            ->assertSee("qr-code-{$satwa->id}")
            ->assertSee('Cetak QR');

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Penugasan Hari Ini')
            ->assertSee($satwa->nama_satwa)
            ->assertSee('Scan QR Satwa')
            ->assertDontSee('Kirim Laporan & Tandai Selesai');

        $this->scanCheckpoint($jadwal, $satwa);
        $this->assertNotEmpty(session("petugas_checkpoint_scans_{$petugas->id}.{$jadwal->id}"));

        $this->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Checkpoint tercatat')
            ->assertSee('Kirim Laporan & Tandai Selesai', false);

        $this->post(route('petugas.laporan', $jadwal), [
            'catatan_petugas' => 'Satwa terpantau sehat dan pakan sudah diberikan.',
            'bukti_fotos' => [UploadedFile::fake()->image('bukti.jpg')],
        ])
            ->assertRedirect(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertSessionHas('success');

        $jadwal->refresh();
        $this->assertSame('Selesai', $jadwal->status);
        $this->assertSame($petugas->id, $jadwal->user_id);
        Storage::disk('public')->assertExists($jadwal->bukti_foto);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee(asset('storage/'.$jadwal->bukti_foto));

        $this->actingAs($admin)
            ->get(route('dwh.index'))
            ->assertOk()
            ->assertSee('2%')
            ->assertSee('1 / '.(now()->daysInMonth * 2).' tugas selesai');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('jadwalHariIni', function ($jadwalHariIni) {
                return $jadwalHariIni->where('status', 'Selesai')->count() === 1;
            });

        $this->get(route('jadwal.index'))
            ->assertOk()
            ->assertSee($petugas->name)
            ->assertSee(asset('storage/'.$jadwal->bukti_foto))
            ->assertSee($jadwal->updated_at->format('d M Y, H:i'))
            ->assertSee('Satwa terpantau sehat dan pakan sudah diberikan.');
    }

    public function test_admin_jadwal_filters_by_month_and_renders_printable_report_summary(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $satwaSelesai = $this->createSatwa();
        $satwaPending = Satwa::create([
            'nama_satwa' => 'Satwa Bulan Berjalan',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Bulanan',
            'status' => 'Dalam pemantauan',
        ]);
        $satwaLama = Satwa::create([
            'nama_satwa' => 'Satwa Bulan Sebelumnya',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Lama',
            'status' => 'Dalam pemantauan',
        ]);
        $bulanIni = now()->startOfMonth()->toDateString();

        JadwalPakan::create([
            'satwa_id' => $satwaSelesai->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => $bulanIni,
            'status' => 'Selesai',
            'catatan_petugas' => 'Pakan diberikan sesuai jadwal.',
            'bukti_foto' => 'bukti_pakan/laporan-bulanan.jpg',
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwaPending->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwaLama->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->subMonth()->startOfMonth()->toDateString(),
            'status' => 'Selesai',
        ]);

        $this->actingAs($admin)
            ->get(route('jadwal.index', ['filter_bulan' => now()->format('Y-m')]))
            ->assertOk()
            ->assertViewHas('jadwal', fn ($jadwal) => $jadwal->count() === 2)
            ->assertViewHas('totalTugas', 2)
            ->assertViewHas('totalSelesai', 1)
            ->assertViewHas('totalPending', 1)
            ->assertViewHas('persentaseSelesai', 50)
            ->assertSee('BKSDA Sulteng')
            ->assertSee('Cetak Laporan Bulanan')
            ->assertSee('Unduh Laporan PDF')
            ->assertSee(route('admin.reports.pdf'), false)
            ->assertSee('Sudah Diberi Makan')
            ->assertSee('Belum Diberi Makan')
            ->assertSee(asset('storage/bukti_pakan/laporan-bulanan.jpg'));
    }

    public function test_randomizer_generates_admin_and_per_task_whatsapp_reminder_links(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $petugas->forceFill(['name' => 'Fadil'])->save();
        $satwa = Satwa::create([
            'nama_satwa' => 'Harimau Malaya',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Timur',
            'status' => 'Dalam pemantauan',
        ]);
        $tanggal = now()->toDateString();

        $this->actingAs($admin)
            ->patch(route('admin.petugas.phone', $petugas), [
                'nomor_hp' => '0812-3456-7890',
            ])
            ->assertRedirect(route('admin.petugas.index'));

        $this->from(route('jadwal.index'))
            ->post(route('jadwal.acak'))
            ->assertRedirect(route('jadwal.index'))
            ->assertSessionHas('waDistributionLinks', function ($links) use ($petugas, $satwa) {
                return count($links) === 2
                    && collect($links)->every(fn ($link) => $link['petugas'] === $petugas->name
                        && $link['satwa'] === $satwa->nama_satwa
                        && str_starts_with($link['url'], 'https://wa.me/6281234567890?text='));
            });

        $message = "Halo Fadil, Anda mendapat tugas memberi makan satwa Harimau Malaya pada tanggal {$tanggal}. Mohon lakukan scan QR Satwa untuk membuka formulir laporan. Terima kasih.";
        $whatsAppUrl = 'https://wa.me/6281234567890?text='.rawurlencode($message);

        $this->get(route('jadwal.index'))
            ->assertOk()
            ->assertSee('Jadwal berhasil dibagikan')
            ->assertSee('Kirim WA ke Petugas')
            ->assertSee($whatsAppUrl, false);
    }

    public function test_petugas_cannot_submit_a_report_for_another_officers_task(): void
    {
        Storage::fake('public');

        $pemilikTugas = $this->createUser('petugas');
        $petugasLain = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $pemilikTugas->id,
            'petugas' => $pemilikTugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);

        $this->actingAs($petugasLain)->post(route('petugas.laporan', $jadwal), [
            'catatan_petugas' => 'Laporan melalui halaman jadwal Admin.',
            'bukti_fotos' => [UploadedFile::fake()->image('bukti.jpg')],
        ])
            ->assertNotFound();

        $this->assertSame('Pending', $jadwal->fresh()->status);
        Storage::disk('public')->assertDirectoryEmpty('bukti_pakan');
    }

    private function createSatwa(): Satwa
    {
        return Satwa::create([
            'nama_satwa' => 'Satwa Uji',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
        ]);
    }

    private function scanCheckpoint(JadwalPakan $jadwal, Satwa $satwa): void
    {
        $this->postJson(route('petugas.checkpoint'), [
            'task_id' => $jadwal->id,
            'qr_payload' => app(SatwaCheckpointQr::class)->payloadFor($satwa),
        ])
            ->assertOk()
            ->assertJsonPath('task_id', $jadwal->id);
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }
}
