<?php

namespace Tests\Feature;

use App\Models\JadwalPakan;
use App\Models\Pakan;
use App\Models\PakanLog;
use App\Models\Satwa;
use App\Models\User;
use App\Services\SatwaCheckpointQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeedStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_sees_remaining_stock_and_low_stock_warning(): void
    {
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        Pakan::create([
            'nama_pakan' => 'Pelet',
            'satuan' => 'kg',
            'jumlah_stok' => 3,
            'batas_minimum' => 3,
        ]);
        $jadwal = $this->createTask($petugas, $satwa);

        $this->actingAs($petugas);
        $this->scanCheckpoint($jadwal, $satwa);
        $this->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Stok tersedia')
            ->assertSee('3.00 kg')
            ->assertSee('Stok menipis · perlu pengadaan')
            ->assertSee('Jumlah pakan digunakan');
    }

    public function test_submitting_a_feeding_report_decreases_stock_and_records_usage(): void
    {
        Storage::fake('public');

        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $pakan = Pakan::create([
            'nama_pakan' => 'Pelet',
            'satuan' => 'kg',
            'jumlah_stok' => 5.50,
            'batas_minimum' => 2,
        ]);
        $jadwal = $this->createTask($petugas, $satwa);

        $this->actingAs($petugas);
        $this->scanCheckpoint($jadwal, $satwa);
        $this->post(route('petugas.laporan', $jadwal), [
            'catatan_petugas' => 'Kondisi baik.',
            'bukti_foto' => UploadedFile::fake()->image('bukti.jpg'),
            'pakan_id' => $pakan->id,
            'jumlah_pakan' => '3.25',
        ])->assertRedirect(route('petugas.dashboard'));

        $this->assertSame('2.25', $pakan->fresh()->jumlah_stok);
        $this->assertSame('Selesai', $jadwal->fresh()->status);
        $this->assertSame($pakan->id, $jadwal->fresh()->pakan_id);
        $this->assertSame('3.25', $jadwal->fresh()->jumlah_pakan);
        $this->assertDatabaseHas('pakan_logs', [
            'pakan_id' => $pakan->id,
            'user_id' => $petugas->id,
            'jadwal_pakan_id' => $jadwal->id,
            'nama_pakan' => 'Pelet',
            'satuan' => 'kg',
            'jumlah_berkurang' => '3.25',
            'sisa_stok_setelah' => '2.25',
            'nama_petugas' => $petugas->name,
            'nama_satwa' => $satwa->nama_satwa,
            'nama_kandang' => $satwa->kandang,
        ]);

        $admin = $this->createUser('admin');
        $this->actingAs($admin)
            ->get(route('admin.pakan.index'))
            ->assertOk()
            ->assertSee('Riwayat Pengurangan Stok Pakan')
            ->assertSee('Tanggal &amp; Waktu', false)
            ->assertSee('Jumlah Terpakai')
            ->assertSee($petugas->name)
            ->assertSee('Satwa Uji')
            ->assertSee('Kandang Uji')
            ->assertSee('3.25 kg')
            ->assertSee('2.25 kg');
    }

    public function test_report_cannot_consume_more_feed_than_available(): void
    {
        Storage::fake('public');

        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $pakan = Pakan::create([
            'nama_pakan' => 'Pelet',
            'satuan' => 'kg',
            'jumlah_stok' => 1,
            'batas_minimum' => 0.5,
        ]);
        $jadwal = $this->createTask($petugas, $satwa);

        $this->actingAs($petugas);
        $this->scanCheckpoint($jadwal, $satwa);
        $this->post(route('petugas.laporan', $jadwal), [
            'catatan_petugas' => 'Kondisi baik.',
            'bukti_foto' => UploadedFile::fake()->image('bukti.jpg'),
            'pakan_id' => $pakan->id,
            'jumlah_pakan' => '1.01',
        ])->assertSessionHasErrors('jumlah_pakan');

        $this->assertSame('1.00', $pakan->fresh()->jumlah_stok);
        $this->assertSame('Pending', $jadwal->fresh()->status);
        Storage::disk('public')->assertDirectoryEmpty('bukti_pakan');
    }

    public function test_admin_can_review_low_stock_and_record_restock(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $pakan = Pakan::create([
            'nama_pakan' => 'Rumput',
            'satuan' => 'ikat',
            'jumlah_stok' => 2,
            'batas_minimum' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pakan.index'))
            ->assertOk()
            ->assertSee('1 jenis pakan perlu dibeli')
            ->assertSee('Perlu dibeli / hubungi pengadaan');

        $this->post(route('admin.pakan.restock', $pakan), [
            'jumlah_masuk' => '5.50',
        ])->assertRedirect(route('admin.pakan.index'));

        $this->assertSame('7.50', $pakan->fresh()->jumlah_stok);
        $this->get(route('admin.pakan.index'))
            ->assertOk()
            ->assertSee('Tidak ada stok pakan yang menipis')
            ->assertSee('Stok aman');
        $this->actingAs($petugas)
            ->get(route('admin.pakan.index'))
            ->assertForbidden();
    }

    public function test_admin_history_is_sorted_newest_first_and_paginated(): void
    {
        $admin = $this->createUser('admin');

        foreach (range(0, 15) as $index) {
            PakanLog::forceCreate([
                'nama_pakan' => 'Pakan ' . str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'satuan' => 'kg',
                'jumlah_berkurang' => 1,
                'sisa_stok_setelah' => 4,
                'nama_petugas' => 'Petugas Uji',
                'nama_satwa' => 'Satwa Uji',
                'nama_kandang' => 'Kandang Uji',
                'created_at' => now()->subMinutes($index),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.pakan.index'))
            ->assertOk()
            ->assertSee('Pakan 00')
            ->assertDontSee('Pakan 15')
            ->assertViewHas('pakanLogs', function ($logs) {
                return $logs->total() === 16
                    && $logs->count() === 15
                    && $logs->first()->nama_pakan === 'Pakan 00';
            });
    }

    private function createTask(User $petugas, Satwa $satwa): JadwalPakan
    {
        return JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->toDateString(),
            'status' => 'Pending',
        ]);
    }

    private function createSatwa(): Satwa
    {
        return Satwa::create([
            'nama_satwa' => 'Satwa Uji',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Uji',
            'status' => 'Dalam pemantauan',
        ]);
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function scanCheckpoint(JadwalPakan $jadwal, Satwa $satwa): void
    {
        $this->postJson(route('petugas.checkpoint'), [
            'task_id' => $jadwal->id,
            'qr_payload' => app(SatwaCheckpointQr::class)->payloadFor($satwa),
        ])->assertOk();
    }
}
