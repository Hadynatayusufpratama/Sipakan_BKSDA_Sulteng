<?php

namespace Tests\Feature;

use App\Models\IzinPetugas;
use App\Models\JadwalPakan;
use App\Models\Pakan;
use App\Models\PorsiStandar;
use App\Models\Satwa;
use App\Models\SatwaKematian;
use App\Models\User;
use App\Services\SatwaCheckpointQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SIPAKANEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_satwa_origin_and_weight_are_saved_and_death_keeps_schedule_history(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-18 10:00:00', 'Asia/Makassar'));
        $admin = $this->createUser('admin');
        $satwa = $this->createSatwa(['jumlah_ekor' => 2]);
        $schedule = $this->createSchedule($this->createUser('petugas'), $satwa);

        $this->actingAs($admin)
            ->put(route('satwa.update', $satwa), [
                'nama_satwa' => 'Harimau Uji',
                'asal_usul_satwa' => 'Hasil sitaan',
                'kategori' => 'Mamalia',
                'jumlah_ekor' => 2,
                'berat_kg' => '82.50',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertSame('Hasil sitaan', $satwa->fresh()->asal_usul_satwa);
        $this->assertSame('82.50', $satwa->fresh()->berat_kg);

        $this->post(route('satwa.kematian.store', $satwa), [
            'terjadi_at' => Carbon::now('Asia/Makassar')->subHour()->format('Y-m-d\TH:i'),
            'jumlah_ekor' => 1,
            'penyebab' => 'Keterangan pemeriksaan dokter hewan.',
            'dokumentasi' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('satwa.index'));

        $kematian = SatwaKematian::query()->firstOrFail();
        Storage::disk('local')->assertExists($kematian->dokumentasi);
        $this->assertSame(1, $satwa->fresh()->jumlah_ekor);
        $this->assertTrue($satwa->fresh()->is_active);
        $this->assertDatabaseHas('jadwal_pakan', ['id' => $schedule->id]);
        $this->get(route('admin.kematian.dokumentasi', $kematian))->assertOk();

        $this->delete(route('satwa.destroy', $satwa))->assertRedirect();
        $this->assertDatabaseHas('satwa', ['id' => $satwa->id, 'is_active' => 0]);
        $this->assertDatabaseHas('jadwal_pakan', ['id' => $schedule->id]);
    }

    public function test_approved_leave_blocks_checkpoint_and_report_but_keeps_schedule_record(): void
    {
        Storage::fake('local');
        $petugas = $this->createUser('petugas');
        $admin = $this->createUser('admin');
        $satwa = $this->createSatwa();
        $schedule = $this->createSchedule($petugas, $satwa);

        $this->actingAs($petugas)
            ->post(route('petugas.izin.store'), [
                'jadwal_pakan_id' => $schedule->id,
                'jenis_izin' => 'sakit',
                'alasan' => 'Sakit dan telah menghubungi pengelola.',
                'bukti_dokumen' => UploadedFile::fake()->create('surat.pdf', 40, 'application/pdf'),
            ])
            ->assertRedirect(route('petugas.dashboard', ['tab' => 'tugas']));

        $izin = IzinPetugas::query()->firstOrFail();
        Storage::disk('local')->assertExists($izin->bukti_dokumen);
        $this->actingAs($admin)
            ->patch(route('admin.izin.review', $izin), [
                'status' => 'disetujui',
                'catatan_admin' => 'Disetujui.',
            ])
            ->assertRedirect(route('admin.izin.index'));

        $this->assertSame('Berhalangan', $schedule->fresh()->display_status);
        $this->assertDatabaseHas('jadwal_pakan', ['id' => $schedule->id, 'status' => 'Pending']);

        $this->actingAs($petugas)
            ->postJson(route('petugas.checkpoint'), [
                'task_id' => $schedule->id,
                'qr_payload' => app(SatwaCheckpointQr::class)->payloadFor($satwa),
            ])
            ->assertStatus(422);

        $this->post(route('petugas.laporan', $schedule), [])
            ->assertRedirect(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertSessionHasErrors('laporan');
        $this->assertDatabaseHas('jadwal_pakan', ['id' => $schedule->id, 'status' => 'Pending']);
        $this->assertDatabaseHas('izin_petugas', ['id' => $izin->id, 'status' => 'disetujui']);

        $this->actingAs($admin)
            ->get(route('admin.izin.index'))
            ->assertOk()
            ->assertSee('Sakit')
            ->assertSee('Disetujui');
    }

    public function test_feeding_recommendation_uses_weight_per_animal_and_report_stores_snapshot_and_document(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-12-18 09:00:00', 'Asia/Makassar'));
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa(['jumlah_ekor' => 2, 'berat_kg' => '4.50']);
        $pakan = Pakan::create([
            'nama_pakan' => 'Pelet',
            'satuan' => 'kg',
            'jumlah_stok' => 10,
            'batas_minimum' => 1,
        ]);
        PorsiStandar::create([
            'satwa_id' => $satwa->id,
            'pakan_id' => $pakan->id,
            'sesi' => JadwalPakan::SESSION_PAGI,
            'jumlah' => '0.10',
        ]);
        $schedule = $this->createSchedule($petugas, $satwa);

        $this->actingAs($petugas);
        $this->scan($schedule, $satwa);
        $this->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('data-recommended-quantity="0.90"', false);

        $this->post(route('petugas.laporan', $schedule), [
            'catatan_petugas' => 'Pakan diberikan sesuai rekomendasi.',
            'pakan_id' => $pakan->id,
            'jumlah_pakan' => '1.00',
            'bukti_dokumen' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('petugas.dashboard', ['tab' => 'tugas']));

        $schedule->refresh();
        Storage::disk('public')->assertExists($schedule->bukti_dokumen);
        $this->assertSame('4.50', $schedule->berat_satwa_kg);
        $this->assertSame('0.90', $schedule->porsi_rekomendasi);
        $this->assertSame('9.00', $pakan->fresh()->jumlah_stok);
        $this->assertDatabaseHas('pakan_logs', [
            'jadwal_pakan_id' => $schedule->id,
            'berat_satwa_kg' => '4.50',
            'porsi_rekomendasi' => '0.90',
        ]);

        $this->get(route('petugas.riwayat'))
            ->assertOk()
            ->assertSee('Berat saat perhitungan')
            ->assertSee('Lihat / unduh dokumen laporan');
    }

    private function createSatwa(array $attributes = []): Satwa
    {
        return Satwa::create(array_merge([
            'nama_satwa' => 'Satwa Revisi',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'berat_kg' => null,
            'is_active' => true,
        ], $attributes));
    }

    private function createSchedule(User $petugas, Satwa $satwa): JadwalPakan
    {
        return JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::now('Asia/Makassar')->toDateString(),
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
        ]);
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function scan(JadwalPakan $schedule, Satwa $satwa): void
    {
        $this->postJson(route('petugas.checkpoint'), [
            'task_id' => $schedule->id,
            'qr_payload' => app(SatwaCheckpointQr::class)->payloadFor($satwa),
        ])->assertOk();
    }
}
