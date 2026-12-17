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
use Illuminate\Support\Carbon;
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
        $this->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Stok tersedia')
        ->assertSee('3 kg')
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
            'bukti_fotos' => [UploadedFile::fake()->image('bukti.jpg')],
            'pakan_id' => $pakan->id,
            'jumlah_pakan' => '3.25',
        ])->assertRedirect(route('petugas.dashboard', ['tab' => 'tugas']));

        $this->assertSame('2.25', $pakan->fresh()->jumlah_stok);
        $this->assertSame('Selesai', $jadwal->fresh()->status);
        $this->assertSame($pakan->id, $jadwal->fresh()->pakan_id);
        $this->assertSame('3.25', $jadwal->fresh()->jumlah_pakan);
        $this->assertDatabaseHas('pakan_logs', [
            'pakan_id' => $pakan->id,
            'user_id' => $petugas->id,
            'jadwal_pakan_id' => $jadwal->id,
            'jenis_transaksi' => 'pengurangan',
            'nama_pakan' => 'Pelet',
            'satuan' => 'kg',
            'jumlah_berkurang' => '3.25',
            'jumlah_masuk' => '0.00',
            'sisa_stok_setelah' => '2.25',
            'nama_petugas' => $petugas->name,
            'nama_satwa' => $satwa->nama_satwa,
        ]);

        $admin = $this->createUser('admin');
        $this->actingAs($admin)
            ->get(route('admin.pakan.index', ['tab' => 'aktivitas-persediaan']))
            ->assertOk()
            ->assertSee('Riwayat Persediaan')
            ->assertSee('Tanggal &amp; Waktu', false)
            ->assertSee('Perubahan Stok')
            ->assertSee($petugas->name)
            ->assertSee('Satwa Uji')
            ->assertDontSee('Kandang Uji')
            ->assertSee('-3,25 kg')
            ->assertSee('2,25 kg');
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
            'bukti_fotos' => [UploadedFile::fake()->image('bukti.jpg')],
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
        ])->assertRedirect(route('admin.pakan.index', ['tab' => 'daftar-persediaan']));

        $this->assertSame('7.50', $pakan->fresh()->jumlah_stok);
        $this->assertDatabaseHas('pakan_logs', [
            'pakan_id' => $pakan->id,
            'jenis_transaksi' => 'penambahan',
            'jumlah_berkurang' => '0.00',
            'jumlah_masuk' => '5.50',
            'sisa_stok_setelah' => '7.50',
        ]);
        $this->get(route('admin.pakan.index'))
            ->assertOk()
            ->assertSee('Tidak ada stok pakan yang menipis')
            ->assertSee('Stok aman');
        $this->actingAs($petugas)
            ->get(route('admin.pakan.index'))
            ->assertForbidden();
    }

    public function test_stock_pages_format_legacy_package_units_without_changing_stock_values(): void
    {
        $admin = $this->createUser('admin');
        $pakan = Pakan::create([
        'nama_pakan' => 'Jagung',
        'satuan' => '5kg',
        'jumlah_stok' => 9,
        'batas_minimum' => 0,
        ]);
        PakanLog::create([
        'pakan_id' => $pakan->id,
        'nama_pakan' => 'Jagung',
        'satuan' => '5kg',
        'jumlah_berkurang' => 0.5,
        'sisa_stok_setelah' => 9,
        'nama_petugas' => 'Petugas Uji',
        'nama_satwa' => 'Satwa Uji',
        'nama_kandang' => 'Kandang Uji',
        ]);
        $migration = require base_path('database/migrations/2026_11_27_000001_normalize_pakan_units.php');
        $migration->up();

        $this->assertDatabaseHas('pakans', [
        'id' => $pakan->id,
        'satuan' => 'kg',
        'jumlah_stok' => '9.00',
        'batas_minimum' => '0.00',
        ]);
        $this->assertDatabaseHas('pakan_logs', [
        'pakan_id' => $pakan->id,
        'satuan' => 'kg',
        'jumlah_berkurang' => '0.50',
        'sisa_stok_setelah' => '9.00',
        ]);

        $this->actingAs($admin)
        ->get(route('admin.pakan.index', ['tab' => 'daftar-persediaan']))
        ->assertOk()
        ->assertSee('9 kg')
        ->assertSee('0 kg')
        ->assertDontSee('9.00')
        ->assertDontSee('5kg');

        $this->get(route('admin.pakan.index', ['tab' => 'aktivitas-persediaan']))
        ->assertOk()
        ->assertSee('0,5 kg')
        ->assertDontSee('9.00')
        ->assertDontSee('5kg');

        $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('9 kg')
        ->assertSee('Stok aman');

        $this->assertSame('9.00', $pakan->fresh()->jumlah_stok);
        $this->assertSame('kg', $pakan->fresh()->satuan);
    }

    public function test_banana_units_convert_legacy_stock_to_fruit_and_reject_non_unit_text(): void
    {
        $admin = $this->createUser('admin');
        $pakan = Pakan::create([
            'nama_pakan' => 'Pisang',
            'satuan' => 'sisir',
            'jumlah_stok' => 12,
            'batas_minimum' => 2,
        ]);
        PakanLog::create([
            'pakan_id' => $pakan->id,
            'nama_pakan' => 'Pisang',
            'satuan' => 'sisir',
            'jenis_transaksi' => 'penambahan',
            'jumlah_berkurang' => 0,
            'jumlah_masuk' => 12,
            'sisa_stok_setelah' => 12,
            'nama_petugas' => 'Petugas Uji',
        ]);
        $migration = require base_path('database/migrations/2026_12_18_000002_convert_banana_stock_to_fruit.php');
        $migration->up();
        $migration->up();

        $this->assertDatabaseHas('pakans', [
            'id' => $pakan->id,
            'satuan' => 'buah',
            'jumlah_stok' => '120.00',
            'batas_minimum' => '20.00',
        ]);
        $this->assertDatabaseHas('pakan_logs', [
            'pakan_id' => $pakan->id,
            'satuan' => 'buah',
            'jumlah_masuk' => '120.00',
            'sisa_stok_setelah' => '120.00',
        ]);
        $this->assertStringContainsString('1 sisir = 10 buah', $pakan->logs()->first()->fresh()->catatan ?? '');

        $this->actingAs($admin)
            ->post(route('admin.pakan.store'), [
                'nama_pakan' => 'Pisang Raja',
                'satuan' => 'sisir',
                'jumlah_stok' => '3',
                'batas_minimum' => '1',
            ])
            ->assertRedirect(route('admin.pakan.index', ['tab' => 'persediaan-baru']));

        $this->assertDatabaseHas('pakans', [
            'nama_pakan' => 'Pisang Raja',
            'satuan' => 'buah',
            'jumlah_stok' => '30.00',
            'batas_minimum' => '10.00',
        ]);

        $this->actingAs($admin)
        ->post(route('admin.pakan.store'), [
            'nama_pakan' => 'Jagung',
            'satuan' => '5KG',
            'jumlah_stok' => '9.00',
            'batas_minimum' => '1.00',
        ])
        ->assertRedirect(route('admin.pakan.index', ['tab' => 'persediaan-baru']));

        $this->assertDatabaseHas('pakans', [
        'nama_pakan' => 'Jagung',
        'satuan' => 'kg',
        'jumlah_stok' => '9.00',
        ]);

        $this->patch(route('admin.pakan.update', $pakan), [
        'nama_pakan' => 'Pisang',
        'satuan' => 'kg/buah',
        'batas_minimum' => '2.00',
        ])->assertSessionHasErrors('satuan');

        $this->patch(route('admin.pakan.update', $pakan), [
        'nama_pakan' => 'Pisang',
        'satuan' => 'SISIR',
        'batas_minimum' => '2.00',
        ])->assertRedirect(route('admin.pakan.index', ['tab' => 'daftar-persediaan']));

        $this->assertDatabaseHas('pakans', [
        'id' => $pakan->id,
        'satuan' => 'buah',
        'jumlah_stok' => '120.00',
        ]);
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
            ->get(route('admin.pakan.index', ['tab' => 'aktivitas-persediaan']))
            ->assertOk()
            ->assertSee('Pakan 00')
            ->assertViewHas('pakanLogs', function ($logs) {
                return $logs->total() === 16
                    && $logs->count() === 15
                    && $logs->first()->nama_pakan === 'Pakan 00'
                    && $logs->getCollection()->doesntContain(fn (PakanLog $log) => $log->nama_pakan === 'Pakan 15');
            });
    }

    public function test_admin_can_record_and_filter_manual_stock_outgoing_adjustments(): void
    {
        $admin = $this->createUser('admin');
        $pakan = Pakan::create([
            'nama_pakan' => 'Rumput',
            'satuan' => 'ikat',
            'jumlah_stok' => 5,
            'batas_minimum' => 1,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pakan.keluar', $pakan), [
                'jumlah_keluar' => '2.50',
                'alasan' => 'Koreksi hasil stok fisik.',
            ])
            ->assertRedirect(route('admin.pakan.index', ['tab' => 'daftar-persediaan']))
            ->assertSessionHas('success');

        $this->assertSame('2.50', $pakan->fresh()->jumlah_stok);
        $this->assertDatabaseHas('pakan_logs', [
            'pakan_id' => $pakan->id,
            'user_id' => $admin->id,
            'jenis_transaksi' => 'penyesuaian',
            'jumlah_berkurang' => '2.50',
            'sisa_stok_setelah' => '2.50',
            'sumber' => 'Penyesuaian stok manual',
            'catatan' => 'Koreksi hasil stok fisik.',
        ]);

        $this->get(route('admin.pakan.index', [
            'tab' => 'aktivitas-persediaan',
            'filter_pakan_id' => $pakan->id,
            'filter_mutasi' => 'keluar',
            'filter_dari' => Carbon::now('Asia/Makassar')->toDateString(),
            'filter_sampai' => Carbon::now('Asia/Makassar')->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Keluar · Penyesuaian')
            ->assertSee('Koreksi hasil stok fisik.')
            ->assertSee('-2,5 ikat');
    }

    public function test_zero_stock_is_a_critical_alert_for_admin_and_petugas(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        Pakan::create([
            'nama_pakan' => 'Pakan Kritis',
            'satuan' => 'kg',
            'jumlah_stok' => 0,
            'batas_minimum' => 3,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pakan.index', ['tab' => 'daftar-persediaan']))
            ->assertOk()
            ->assertSee('Kritis · restock segera');
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('kritis');

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Stok kritis · restock segera');
    }

    public function test_duplicate_session_reports_are_rejected_and_optional_photo_and_location_still_work(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-30 09:00:00', 'Asia/Makassar'));
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $pakan = Pakan::create([
            'nama_pakan' => 'Pelet',
            'satuan' => 'kg',
            'jumlah_stok' => 5,
            'batas_minimum' => 1,
        ]);
        $jadwal = $this->createTask($petugas, $satwa);

        $this->actingAs($petugas);
        $this->scanCheckpoint($jadwal, $satwa);
        $this->post(route('petugas.laporan', $jadwal), [
            'catatan_petugas' => 'Pakan diberikan tanpa metadata tambahan.',
            'pakan_id' => $pakan->id,
            'jumlah_pakan' => '1.00',
        ])->assertRedirect(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertSessionHas('success');

        $reportedAt = $jadwal->fresh()->reported_at;
        $this->assertNotNull($reportedAt);
        $this->assertSame(
            '2026-11-30 09:00:00',
            $reportedAt->copy()->timezone('Asia/Makassar')->format('Y-m-d H:i:s')
        );
        $this->assertNull($jadwal->fresh()->bukti_foto);
        $this->assertSame([], $jadwal->fresh()->bukti_fotos);
        $this->assertDatabaseHas('pakan_logs', [
            'jadwal_pakan_id' => $jadwal->id,
            'jenis_transaksi' => 'pengurangan',
            'sesi' => 'Pagi',
            'sumber' => 'Laporan pemberian pakan',
            'verified_at' => $reportedAt->format('Y-m-d H:i:s'),
        ]);

        $duplicate = $this->createTask($petugas, $satwa);
        $this->post(route('petugas.laporan', $duplicate), [])
            ->assertRedirect(route('petugas.dashboard', ['tab' => 'tugas']))
            ->assertSessionHasErrors('laporan');
        $this->assertSame('Pending', $duplicate->fresh()->status);
        $this->assertSame('4.00', $pakan->fresh()->jumlah_stok);
        $this->assertDatabaseMissing('pakan_logs', ['jadwal_pakan_id' => $duplicate->id]);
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
