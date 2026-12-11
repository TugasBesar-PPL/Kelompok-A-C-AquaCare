<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kualitas Air — AquaCare</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 16mm 12mm 19mm 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        /* Header Laporan */
        .report-header {
            width: 100%;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 9px;
            margin-bottom: 12px;
        }

        .report-header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .brand-eyebrow {
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: #0891b2;
            margin: 0 0 2px 0;
        }

        .report-title {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }

        .report-subtitle {
            font-size: 9px;
            color: #475569;
            margin: 3px 0 0 0;
        }

        .header-right {
            text-align: right;
            vertical-align: bottom;
            font-size: 8.5px;
            color: #64748b;
        }

        .header-right strong {
            color: #0f172a;
        }

        /* Ringkasan Metadata Periode & Cakupan */
        .meta-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
        }

        .meta-box td {
            padding: 6px 9px;
            font-size: 9px;
            vertical-align: middle;
            border-bottom: 1px solid #e2e8f0;
        }

        .meta-box tr:last-child td {
            border-bottom: none;
        }

        .meta-label {
            width: 15%;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
            font-size: 8px;
            letter-spacing: 0.3px;
        }

        .meta-value {
            width: 35%;
            color: #0f172a;
            font-weight: normal;
        }

        .summary-pill {
            display: inline-block;
            padding: 1.5px 6px;
            border-radius: 8px;
            font-size: 8px;
            font-weight: bold;
            margin-right: 4px;
        }

        /* Tabel Data Pengukuran (Mendukung Multi-Halaman) */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10px;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tbody tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            padding: 7px 6px;
            border: 1px solid #0f172a;
            text-align: left;
            vertical-align: middle;
        }

        .data-table th.num,
        .data-table td.num {
            text-align: right;
        }

        .data-table th.center,
        .data-table td.center {
            text-align: center;
        }

        .data-table td {
            padding: 6px;
            border: 1px solid #cbd5e1;
            font-size: 9px;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .point-name {
            font-weight: bold;
            color: #0f172a;
            display: block;
        }

        .point-meta {
            font-size: 8px;
            color: #64748b;
            display: block;
            margin-top: 1px;
        }

        .date-main {
            font-weight: bold;
            color: #0f172a;
            display: block;
        }

        .date-time {
            font-size: 8px;
            color: #64748b;
            display: block;
        }

        /* Badge Status Kelayakan (Konsisten dengan UI AquaCare) */
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 8px;
            font-weight: bold;
            white-space: nowrap;
        }

        .badge-layak {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .badge-waspada {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .badge-tidak-layak {
            background-color: #ffe4e6;
            color: #9f1239;
            border: 1px solid #fecdd3;
        }

        .empty-cell {
            text-align: center;
            padding: 22px 10px;
            color: #64748b;
            font-style: italic;
        }

        /* Footer Berulang di Setiap Halaman */
        .page-footer {
            position: fixed;
            bottom: -12mm;
            left: 0;
            right: 0;
            height: 10mm;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 8px;
            color: #64748b;
        }

        .page-footer-table {
            width: 100%;
            border-collapse: collapse;
        }

        .page-number {
            text-align: right;
            font-weight: bold;
            color: #475569;
            white-space: nowrap;
        }

        .page-number::after {
            content: "Halaman " counter(page);
        }
    </style>
</head>
<body>
    {{-- Footer Tetap di Setiap Halaman --}}
    <div class="page-footer">
        <table class="page-footer-table">
            <tr>
                <td>
                    AquaCare &copy; 2026 &mdash; Catatan: Status kelayakan bersifat indikatif untuk kebutuhan monitoring kualitas air dan tidak menggantikan hasil pengujian laboratorium resmi.
                </td>
                <td class="page-number" style="width: 18%;"></td>
            </tr>
        </table>
    </div>

    {{-- Header Judul Laporan --}}
    <div class="report-header">
        <table class="report-header-table">
            <tr>
                <td style="width: 70%;">
                    <p class="brand-eyebrow">AquaCare &middot; Platform Monitoring dan Pelaporan Air Bersih</p>
                    <h1 class="report-title">Laporan Hasil Pengukuran Kualitas Air</h1>
                    <p class="report-subtitle">Rekapitulasi data monitoring lima parameter kualitas air dan status kelayakan berdasarkan filter terpilih.</p>
                </td>
                <td class="header-right" style="width: 30%;">
                    <div>Tanggal Cetak</div>
                    <strong>{{ $generatedAt }}</strong>
                </td>
            </tr>
        </table>
    </div>

    {{-- Informasi Periode & Ringkasan --}}
    <table class="meta-box">
        <tr>
            <td class="meta-label">Periode Pengukuran</td>
            <td class="meta-value"><strong>{{ $periodeLabel }}</strong></td>
            <td class="meta-label">Total Pengukuran</td>
            <td class="meta-value"><strong>{{ $total }}</strong> data pengukuran</td>
        </tr>
        <tr>
            <td class="meta-label">Titik Sumber Air</td>
            <td class="meta-value"><strong>{{ $titikLabel }}</strong></td>
            <td class="meta-label">Ringkasan Status</td>
            <td class="meta-value">
                <span class="summary-pill badge-layak">Layak: {{ $summary['layak'] }}</span>
                <span class="summary-pill badge-waspada">Waspada: {{ $summary['waspada'] }}</span>
                <span class="summary-pill badge-tidak-layak">Tidak Layak: {{ $summary['tidak_layak'] }}</span>
            </td>
        </tr>
    </table>

    {{-- Tabel Data Pengukuran Kualitas Air --}}
    <table class="data-table">
        <thead>
            <tr>
                <th class="center" style="width: 4%;">No</th>
                <th style="width: 24%;">Nama Titik Sumber Air</th>
                <th style="width: 14%;">Tanggal Pengukuran</th>
                <th class="num" style="width: 7%;">pH</th>
                <th class="num" style="width: 11%;">Kekeruhan (NTU)</th>
                <th class="num" style="width: 10%;">TDS (mg/L)</th>
                <th class="num" style="width: 8%;">Suhu (°C)</th>
                <th class="num" style="width: 10%;">Sisa Klor (mg/L)</th>
                <th class="center" style="width: 12%;">Status Kelayakan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                @php
                    $badgeClass = match($row['status']) {
                        'Layak' => 'badge-layak',
                        'Waspada' => 'badge-waspada',
                        default => 'badge-tidak-layak',
                    };
                    $tanggalCarbon = ! empty($row['tanggal_ukur'])
                        ? \Carbon\Carbon::parse($row['tanggal_ukur'])
                        : null;
                @endphp
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>
                        <span class="point-name">{{ $row['kode_titik'] ? $row['kode_titik'] . ' · ' : '' }}{{ $row['nama_titik'] ?? $row['titik'] ?? '-' }}</span>
                        @if (! empty($row['wilayah']))
                            <span class="point-meta">{{ $row['wilayah'] }}</span>
                        @endif
                    </td>
                    <td>
                        @if ($tanggalCarbon)
                            <span class="date-main">{{ $tanggalCarbon->translatedFormat('d M Y') }}</span>
                            <span class="date-time">{{ $tanggalCarbon->format('H:i') }} WIB</span>
                        @else
                            -
                        @endif
                    </td>
                    <td class="num">{{ $row['ph'] !== null ? number_format((float) $row['ph'], 2) : '-' }}</td>
                    <td class="num">{{ $row['kekeruhan'] !== null ? number_format((float) $row['kekeruhan'], 2) : '-' }}</td>
                    <td class="num">{{ $row['tds'] !== null ? number_format((float) $row['tds'], 1) : '-' }}</td>
                    <td class="num">{{ $row['suhu'] !== null ? number_format((float) $row['suhu'], 1) : '-' }}</td>
                    <td class="num">{{ $row['sisa_klor'] !== null ? number_format((float) $row['sisa_klor'], 2) : '-' }}</td>
                    <td class="center">
                        <span class="badge {{ $badgeClass }}">{{ $row['status'] ?? '-' }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-cell">
                        Tidak ada data pengukuran kualitas air untuk periode dan filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
