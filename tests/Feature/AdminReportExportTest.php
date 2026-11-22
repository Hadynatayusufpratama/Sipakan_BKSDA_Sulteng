<?php

namespace Tests\Feature;

use App\Models\JadwalPakan;
use App\Models\Satwa;
use App\Models\User;
use Barryvdh\DomPDF\PDF as DomPdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AdminReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_a_monthly_pdf_report(): void
    {
        $admin = $this->createAdmin();
        $this->createReport('Selesai', now()->toDateString());

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.pdf', [
                'filter_bulan' => now()->format('Y-m'),
                'status' => 'completed',
            ]));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('laporan-sipakan-' . now()->format('Y-m') . '-completed.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_export_filters_reports_by_month_and_completion_status(): void
    {
        $admin = $this->createAdmin();
        $completed = $this->createReport('Selesai', now()->startOfMonth()->toDateString());
        $this->createReport('Pending', now()->toDateString());
        $this->createReport('Selesai', now()->subMonth()->toDateString());
        $pdf = Mockery::mock(DomPdf::class);
        $pdf->shouldReceive('setPaper')->once()->with('a4', 'landscape')->andReturnSelf();
        $pdf->shouldReceive('download')
            ->once()
            ->with('laporan-sipakan-' . now()->format('Y-m') . '-completed.pdf')
            ->andReturn(response('pdf'));

        Pdf::shouldReceive('loadView')
            ->once()
            ->with('admin.reports.pdf', Mockery::on(function (array $data) use ($completed): bool {
                return $data['reports']->pluck('id')->all() === [$completed->id]
                    && $data['reports']->first()->satwa !== null
                    && $data['reports']->first()->user !== null
                    && round((float) $data['reports']->first()->latitude, 7) === 0.1234567
                    && round((float) $data['reports']->first()->longitude, 7) === 120.1234567;
            }))
            ->andReturn($pdf);

        $this->actingAs($admin)
            ->get(route('admin.reports.pdf', [
                'filter_bulan' => now()->format('Y-m'),
                'status' => 'completed',
            ]))
            ->assertOk();
    }

    public function test_all_status_export_includes_pending_reports_for_the_selected_month(): void
    {
        $admin = $this->createAdmin();
        $completed = $this->createReport('Selesai', now()->toDateString());
        $pending = $this->createReport('Pending', now()->toDateString());
        $this->createReport('Selesai', now()->subMonth()->toDateString());
        $pdf = Mockery::mock(DomPdf::class);
        $pdf->shouldReceive('setPaper')->once()->with('a4', 'landscape')->andReturnSelf();
        $pdf->shouldReceive('download')
            ->once()
            ->with('laporan-sipakan-' . now()->format('Y-m') . '-all.pdf')
            ->andReturn(response('pdf'));

        Pdf::shouldReceive('loadView')
            ->once()
            ->with('admin.reports.pdf', Mockery::on(function (array $data) use ($completed, $pending): bool {
                return $data['reports']->pluck('id')->all() === [$completed->id, $pending->id]
                    && $data['scopeLabel'] === 'Semua status';
            }))
            ->andReturn($pdf);

        $this->actingAs($admin)
            ->get(route('admin.reports.pdf', [
                'filter_bulan' => now()->format('Y-m'),
                'status' => 'all',
            ]))
            ->assertOk();
    }

    private function createReport(string $status, string $date): JadwalPakan
    {
        $petugas = User::factory()->create(['role' => 'petugas']);
        $satwa = Satwa::create([
            'nama_satwa' => 'Satwa Laporan',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
            'kandang' => 'Kandang Utama',
            'status' => 'Dalam pemantauan',
        ]);

        return JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => $date,
            'status' => $status,
            'latitude' => '0.1234567',
            'longitude' => '120.1234567',
        ]);
    }

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }
}
