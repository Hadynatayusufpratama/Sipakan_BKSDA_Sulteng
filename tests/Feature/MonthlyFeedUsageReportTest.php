<?php

namespace Tests\Feature;

use App\Models\Pakan;
use App\Models\PakanLog;
use App\Models\JadwalPakan;
use App\Models\Satwa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyFeedUsageReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_monthly_feed_usage_and_view_animal_breakdown_without_legacy_locations(): void
    {
        $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));
        $admin = User::factory()->create(['role' => 'admin']);
        $jagung = Pakan::create([
            'nama_pakan' => 'Jagung',
            'satuan' => 'kg',
            'jumlah_stok' => 9,
            'batas_minimum' => 2,
        ]);
        $pisang = Pakan::create([
            'nama_pakan' => 'Pisang',
            'satuan' => 'buah',
            'jumlah_stok' => 2,
            'batas_minimum' => 2,
        ]);

        $this->recordUsage($jagung, 0.75, 'Satwa A', 'Kandang A', '2026-11-02');
        $this->recordUsage($jagung, 0.75, 'Satwa B', 'Kandang B', '2026-11-10');
        $this->recordUsage($pisang, 3.25, 'Satwa A', 'Kandang A', '2026-11-12');
        PakanLog::forceCreate([
            'pakan_id' => $jagung->id,
            'nama_pakan' => 'Jagung',
            'satuan' => 'kg',
            'jenis_transaksi' => 'penambahan',
            'jumlah_berkurang' => 0,
            'jumlah_masuk' => 20,
            'sisa_stok_setelah' => 29,
            'nama_petugas' => 'Admin Uji',
            'created_at' => Carbon::parse('2026-11-14'),
        ]);
        $this->recordUsage($jagung, 50, 'Satwa C', 'Kandang C', '2026-10-31');
        $this->recordUsage($jagung, 50, 'Satwa C', 'Kandang C', '2026-12-01');
        PakanLog::forceCreate([
            'pakan_id' => null,
            'nama_pakan' => 'Pakan lama',
            'satuan' => 'ikat',
            'jumlah_berkurang' => 1,
            'sisa_stok_setelah' => 0,
            'nama_petugas' => 'Petugas Uji',
            'nama_satwa' => 'Satwa lama',
            'nama_kandang' => 'Kandang lama',
            'created_at' => Carbon::parse('2026-11-13'),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.pakan.index', ['tab' => 'laporan-bulanan', 'bulan' => 11, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Laporan Penggunaan Pakan Bulanan')
            ->assertSee('Rekap Penggunaan Pakan · November 2026')
            ->assertSee('Januari')
            ->assertSee('November')
            ->assertSee('2026')
            ->assertSee('Download PDF')
            ->assertSee('Download Excel')
            ->assertSee('(CSV)')
            ->assertSee('1,5 kg')
            ->assertSee('0,1 kg / hari')
            ->assertSee('9 kg')
            ->assertSee('Stok aman')
            ->assertSee('3,25 buah')
            ->assertSee('0,22 buah / hari')
            ->assertSee('Stok menipis')
            ->assertSee('Satwa A')
            ->assertSee('Penggunaan per Satwa')
            ->assertSee('Pakan lama')
            ->assertDontSee('Kandang lama')
            ->assertDontSee('100 kg');

        $response->assertViewHas('bulan', 11)
            ->assertViewHas('tahun', 2026)
            ->assertViewHas('laporanPenggunaanPakan', function ($laporan) use ($jagung, $pisang) {
                $this->assertSame(3, $laporan->count());
                $jagungRow = $laporan->firstWhere('nama', $jagung->nama_pakan);
                $pisangRow = $laporan->firstWhere('nama', $pisang->nama_pakan);

                return (float) $jagungRow['jumlah'] === 1.5
                    && $jagungRow['rincian']->count() === 2
                    && (float) $pisangRow['jumlah'] === 3.25;
            });
    }

    public function test_monthly_usage_filter_defaults_to_current_period_and_rejects_invalid_month(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.pakan.index'))
            ->assertOk()
            ->assertSee('Daftar Persediaan')
            ->assertSee('aria-current="page"', false)
            ->assertViewHas('bulan', 11)
            ->assertViewHas('tahun', 2026)
            ->assertViewHas('tab', 'daftar-persediaan');

        $this->get(route('admin.pakan.index', ['tab' => 'persediaan-baru']))
            ->assertOk()
            ->assertSee('Tambah jenis pakan')
            ->assertDontSee('Stok pakan saat ini');

        $this->get(route('admin.pakan.index', ['bulan' => 13, 'tahun' => 2026]))
            ->assertSessionHasErrors('bulan');
    }

    public function test_admin_can_download_a_pdf_for_the_selected_month(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $admin = User::factory()->create(['role' => 'admin']);
        $pakan = Pakan::create([
            'nama_pakan' => 'Jagung',
            'satuan' => 'kg',
            'jumlah_stok' => 9,
            'batas_minimum' => 2,
        ]);
        $this->recordUsage($pakan, 1.5, 'Satwa PDF', 'Kandang PDF', '2026-11-12');

        $response = $this->actingAs($admin)
            ->get(route('admin.pakan.export.pdf', ['bulan' => 11, 'tahun' => 2026]));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('laporan-penggunaan-pakan-2026-11.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_admin_can_download_an_excel_compatible_csv_for_the_selected_month(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $admin = User::factory()->create(['role' => 'admin']);
        $pakan = Pakan::create([
            'nama_pakan' => 'Jagung',
            'satuan' => 'kg',
            'jumlah_stok' => 9,
            'batas_minimum' => 2,
        ]);
        $this->recordUsage($pakan, 1.5, 'Satwa CSV', 'Kandang CSV', '2026-11-12');

        $response = $this->actingAs($admin)
            ->get(route('admin.pakan.export.excel', ['bulan' => 11, 'tahun' => 2026]));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertDownload('laporan-penggunaan-pakan-2026-11.csv');

        $contents = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contents);
        $this->assertStringContainsString('LAPORAN PENGGUNAAN PAKAN BULANAN', $contents);
        $this->assertStringContainsString('November 2026', $contents);
        $this->assertStringContainsString('Jagung', $contents);
        $this->assertStringContainsString('1,5 kg', $contents);
        $this->assertStringContainsString('Satwa CSV: 1,5 kg', $contents);
        $this->assertStringNotContainsString('Kandang CSV', $contents);
        $this->assertStringContainsString('Kepala Balai', $contents);
    }

    public function test_petugas_cannot_download_admin_feed_reports(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);

        $this->actingAs($petugas)
            ->get(route('admin.pakan.export.pdf'))
            ->assertForbidden();

        $this->get(route('admin.pakan.export.excel'))
            ->assertForbidden();
    }

    public function test_activity_tab_filters_deductions_and_restock_entries_by_month(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $admin = User::factory()->create(['role' => 'admin']);
        $pakan = Pakan::create([
            'nama_pakan' => 'Jagung',
            'satuan' => 'kg',
            'jumlah_stok' => 8,
            'batas_minimum' => 2,
        ]);
        $petugas = User::factory()->create(['role' => 'petugas']);
        $satwa = Satwa::create([
            'nama_satwa' => 'Satwa November',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
        ]);
        $task = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-11-12',
            'status' => 'Selesai',
        ]);
        PakanLog::forceCreate([
            'pakan_id' => $pakan->id,
            'jadwal_pakan_id' => $task->id,
            'nama_pakan' => 'Jagung',
            'satuan' => 'kg',
            'jenis_transaksi' => 'pengurangan',
            'jumlah_berkurang' => 1.5,
            'jumlah_masuk' => 0,
            'sisa_stok_setelah' => 8,
            'nama_petugas' => 'Petugas Uji',
            'nama_satwa' => 'Satwa November',
            'nama_kandang' => 'Kandang November',
            'created_at' => Carbon::parse('2026-11-12 08:30:00'),
        ]);
        PakanLog::forceCreate([
            'pakan_id' => $pakan->id,
            'nama_pakan' => 'Jagung',
            'satuan' => 'kg',
            'jenis_transaksi' => 'penambahan',
            'jumlah_berkurang' => 0,
            'jumlah_masuk' => 3,
            'sisa_stok_setelah' => 11,
            'nama_petugas' => 'Admin Uji',
            'created_at' => Carbon::parse('2026-11-20 09:00:00'),
        ]);
        PakanLog::forceCreate([
            'pakan_id' => $pakan->id,
            'nama_pakan' => 'Jagung',
            'satuan' => 'kg',
            'jenis_transaksi' => 'pengurangan',
            'jumlah_berkurang' => 9,
            'jumlah_masuk' => 0,
            'sisa_stok_setelah' => 9,
            'nama_petugas' => 'Petugas Uji',
            'created_at' => Carbon::parse('2026-10-31 08:30:00'),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pakan.index', [
                'tab' => 'aktivitas-persediaan',
                'bulan' => 11,
                'tahun' => 2026,
            ]))
            ->assertOk()
            ->assertSee('Riwayat Persediaan · November 2026')
            ->assertSee('Pengurangan')
            ->assertSee('Tugas #'.$task->id)
            ->assertSee('-1,5 kg')
            ->assertSee('Penambahan')
            ->assertSee('+3 kg')
            ->assertSee('Restock')
            ->assertDontSee('Kandang November')
            ->assertDontSee('-9 kg')
            ->assertViewHas('pakanLogs', function ($logs) {
                return $logs->total() === 2;
            });
    }

    private function recordUsage(Pakan $pakan, float $amount, string $satwa, string $kandang, string $date): void
    {
        PakanLog::forceCreate([
            'pakan_id' => $pakan->id,
            'nama_pakan' => $pakan->nama_pakan,
            'satuan' => $pakan->satuan,
            'jumlah_berkurang' => $amount,
            'sisa_stok_setelah' => $pakan->jumlah_stok,
            'nama_petugas' => 'Petugas Uji',
            'nama_satwa' => $satwa,
            'nama_kandang' => $kandang,
            'created_at' => Carbon::parse($date),
        ]);
    }
}
