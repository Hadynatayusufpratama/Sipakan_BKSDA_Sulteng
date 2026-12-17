<?php

namespace App\Http\Controllers;

use App\Models\JadwalPakan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AdminReportController extends Controller
{
    public function exportPdf(Request $request)
    {
        $validated = $request->validate([
            'filter_bulan' => 'nullable|date_format:Y-m',
            'status' => 'sometimes|in:all,completed',
        ]);

        $filterBulan = $validated['filter_bulan'] ?? now()->format('Y-m');
        $statusFilter = $validated['status'] ?? 'all';
        $awalBulan = Carbon::createFromFormat('!Y-m', $filterBulan)->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();

        $reportsQuery = JadwalPakan::with(['satwa', 'user', 'pakan', 'izinPetugas'])
            ->whereBetween('tanggal_tugas', [$awalBulan->toDateString(), $akhirBulan->toDateString()]);

        if ($statusFilter === 'completed') {
            $reportsQuery->where('status', 'Selesai');
        }

        $reports = $reportsQuery
            ->orderBy('tanggal_tugas')
            ->orderBy('id')
            ->get();

        $periodLabel = $awalBulan->locale('id')->translatedFormat('F Y');
        $generatedAt = now('Asia/Makassar')->locale('id')->translatedFormat('d F Y H:i');
        $generatedDate = now('Asia/Makassar')->locale('id')->translatedFormat('d F Y');
        $scopeLabel = $statusFilter === 'completed' ? 'Laporan selesai' : 'Semua status';

        return Pdf::loadView('admin.reports.pdf', compact(
            'reports',
            'periodLabel',
            'filterBulan',
            'generatedAt',
            'generatedDate',
            'scopeLabel'
        ))
            ->setPaper('a4', 'landscape')
            ->download("laporan-sipakan-{$filterBulan}-{$statusFilter}.pdf");
    }
}
