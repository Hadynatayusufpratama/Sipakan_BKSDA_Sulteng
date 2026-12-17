<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penggunaan Pakan Bulanan - SIPAKAN</title>
    <style>
        @page {
            margin: 28px 32px;
        }

        body {
            color: #1f2937;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        .letterhead {
            border-bottom: 3px double #064e3b;
            margin-bottom: 16px;
            padding: 0 0 10px;
            text-align: center;
        }

        .letterhead table {
            border: 0;
            margin: 0 auto;
            width: auto;
        }

        .letterhead td {
            border: 0;
            padding: 0 8px;
            vertical-align: middle;
        }

        .letterhead img {
            height: 58px;
            width: 58px;
        }

        .letterhead h1 {
            color: #064e3b;
            font-size: 14px;
            margin: 0 0 4px;
        }

        .letterhead p {
            font-size: 9px;
            margin: 0;
        }

        .title {
            margin: 15px 0 5px;
            text-align: center;
        }

        .title h2 {
            font-size: 13px;
            margin: 0 0 5px;
            text-transform: uppercase;
        }

        .title p {
            color: #4b5563;
            margin: 0 0 3px;
        }

        .report-table {
            border-collapse: collapse;
            margin-top: 16px;
            width: 100%;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #9ca3af;
            padding: 6px;
            text-align: left;
            vertical-align: top;
        }

        .report-table th {
            background: #e8f3ee;
            color: #064e3b;
            font-size: 8px;
            text-align: center;
        }

        .animal {
            margin-bottom: 3px;
        }

        .muted {
            color: #6b7280;
        }

        .status-low {
            color: #92400e;
            font-weight: bold;
        }

        .status-critical {
            color: #be123c;
            font-weight: bold;
        }

        .status-safe {
            color: #065f46;
            font-weight: bold;
        }

        .signature {
            margin-top: 30px;
            page-break-inside: avoid;
            text-align: center;
            width: 44%;
        }

        .signature-table {
            border: 0;
            width: 100%;
        }

        .signature-table td {
            border: 0;
            padding: 0 16px;
            text-align: center;
            vertical-align: top;
            width: 50%;
        }

        .signature-space {
            height: 58px;
        }

        .signature-name {
            border-top: 1px solid #374151;
            display: inline-block;
            min-width: 180px;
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
        <table>
            <tr>
                <td><img src="{{ public_path('images/bksda-sulteng-logo.jpg') }}" alt="Logo BKSDA Sulteng"></td>
                <td>
                    <h1>BALAI KONSERVASI SUMBER DAYA ALAM SULAWESI TENGAH</h1>
                    <p>SIPAKAN · Sistem Informasi Pakan Satwa</p>
                </td>
            </tr>
        </table>
    </header>

    <section class="title">
        <h2>Laporan Penggunaan Pakan Bulanan</h2>
        <p>Periode: {{ $periodLabel }}</p>
        <p>Rata-rata penggunaan dihitung dari {{ $labelRataRata }}.</p>
        <p>Dibuat: {{ $generatedAt }} WITA</p>
    </section>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 18%;">Nama Pakan</th>
                <th style="width: 14%;">Total Penggunaan</th>
                <th style="width: 15%;">Rata-rata / Hari</th>
                <th style="width: 18%;">Stok Saat Ini &amp; Status</th>
                <th style="width: 35%;">Rincian per Satwa</th>
            </tr>
        </thead>
        <tbody>
            @forelse($laporanPenggunaanPakan as $baris)
                <tr>
                    <td><strong>{{ $baris['nama'] }}</strong></td>
                    <td>{{ \App\Models\Pakan::formatQuantityForUnit($baris['jumlah'], $baris['satuan']) }}</td>
                    <td>{{ \App\Models\Pakan::formatQuantityForUnit($baris['rata_rata'], $baris['satuan']) }} / hari</td>
                    <td>
                        @if($baris['terdaftar'])
                            <div>Sisa {{ \App\Models\Pakan::formatQuantityForUnit($baris['stok'], $baris['satuan']) }}</div>
                            <div class="{{ $baris['status'] === 'Stok kritis' ? 'status-critical' : ($baris['status'] === 'Stok menipis' ? 'status-low' : 'status-safe') }}">{{ $baris['status'] }}</div>
                        @else
                            <span class="muted">{{ $baris['status'] }}</span>
                        @endif
                    </td>
                    <td>
                        @forelse($baris['rincian'] as $lokasi)
                            <div class="animal">
                                {{ $lokasi['satwa'] }}:
                                {{ \App\Models\Pakan::formatQuantityForUnit($lokasi['jumlah'], $baris['satuan']) }}
                            </div>
                        @empty
                            <span class="muted">Belum ada penggunaan pada periode ini.</span>
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="empty">Belum ada jenis pakan atau catatan penggunaan untuk periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <section class="signature">
        <table class="signature-table">
            <tr>
                <td>
                    <p>Mengetahui,</p>
                    <p><strong>Kepala Balai</strong></p>
                    <div class="signature-space"></div>
                    <p class="signature-name">(........................................)</p>
                </td>
                <td>
                    <p>Palu, {{ $generatedDate }}</p>
                    <p><strong>Admin / Pengelola Pakan</strong></p>
                    <div class="signature-space"></div>
                    <p class="signature-name">(........................................)</p>
                </td>
            </tr>
        </table>
    </section>
</body>
</html>
