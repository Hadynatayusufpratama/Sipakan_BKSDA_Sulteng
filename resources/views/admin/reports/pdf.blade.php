<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Resmi Kegiatan Pemberian Pakan Satwa</title>
    <style>
        @page {
            margin: 30px 34px;
        }

        body {
            color: #1f2937;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
        }

        .letterhead {
            border-bottom: 3px double #064e3b;
            margin-bottom: 20px;
            padding: 0 0 12px;
            text-align: center;
        }

        .letterhead h1 {
            color: #064e3b;
            font-size: 15px;
            margin: 0 0 4px;
        }

        .letterhead p {
            font-size: 9px;
            margin: 0;
        }

        .title {
            margin: 18px 0 5px;
            text-align: center;
        }

        .title h2 {
            font-size: 14px;
            margin: 0 0 5px;
            text-transform: uppercase;
        }

        .title p {
            color: #4b5563;
            margin: 0 0 3px;
        }

        .report-table {
            border-collapse: collapse;
            margin-top: 18px;
            width: 100%;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #9ca3af;
            padding: 7px 6px;
            text-align: left;
            vertical-align: top;
        }

        .report-table th {
            background: #e8f3ee;
            color: #064e3b;
            font-size: 9px;
            text-align: center;
        }

        .report-table td.center {
            text-align: center;
        }

        .signature {
            margin-top: 34px;
            page-break-inside: avoid;
            text-align: center;
            width: 260px;
            float: right;
        }

        .signature .space {
            height: 58px;
        }

        .signature .name {
            border-top: 1px solid #374151;
            display: inline-block;
            min-width: 220px;
            padding-top: 5px;
        }

        .empty {
            color: #6b7280;
            text-align: center !important;
        }
    </style>
</head>
<body>
    <header class="letterhead">
        <h1>BALAI KONSERVASI SUMBER DAYA ALAM SULAWESI TENGAH</h1>
        <p>BKSDA SULTENG</p>
    </header>

    <section class="title">
        <h2>Laporan Resmi Kegiatan Pemberian Pakan Satwa (SIPAKAN)</h2>
        <p>Periode: {{ $periodLabel }}</p>
        <p>Cakupan: {{ $scopeLabel }}</p>
        <p>Dicetak pada: {{ $generatedAt }} WITA</p>
    </section>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 14%;">Nama Petugas</th>
                <th style="width: 20%;">Nama Satwa</th>
                <th style="width: 16%;">Asal-usul</th>
                <th style="width: 10%;">Berat / porsi</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 16%;">Koordinat GPS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $index => $report)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($report->tanggal_tugas)->format('d/m/Y') }}</td>
                    <td>{{ $report->user?->name ?? $report->petugas ?? '-' }}</td>
                    <td>{{ $report->satwa?->nama_satwa ?? 'Tidak diketahui' }}</td>
                    <td>{{ $report->satwa?->asal_usul_satwa ?? '-' }}</td>
                    <td>
                        @if($report->berat_satwa_kg !== null)
                            {{ \App\Models\Pakan::formatQuantityForUnit($report->berat_satwa_kg, 'kg') }} / ekor
                            @if($report->porsi_rekomendasi !== null && $report->pakan)
                                <br>Porsi {{ \App\Models\Pakan::formatQuantityForUnit($report->porsi_rekomendasi, $report->pakan->satuan) }}
                            @endif
                            @if($report->bukti_dokumen)
                                <br><a href="{{ asset('storage/' . $report->bukti_dokumen) }}">Dokumen pendukung</a>
                            @endif
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $report->display_status }}</td>
                    <td>
                        @if($report->latitude !== null && $report->longitude !== null)
                            {{ number_format((float) $report->latitude, 6, '.', '') }}, {{ number_format((float) $report->longitude, 6, '.', '') }}
                        @else
                            Tidak tersedia
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty">Tidak ada data laporan untuk periode dan cakupan yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <section class="signature">
        <p>Palu, {{ $generatedDate }}</p>
        <p>Kepala BKSDA / Pengawas Admin,</p>
        <div class="space"></div>
        <p class="name">( ........................................ )</p>
    </section>
</body>
</html>
