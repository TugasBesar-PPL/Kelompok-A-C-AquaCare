<?php

namespace App\Services\Exports;

use Carbon\Carbon;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Generator berkas Excel (.xlsx) untuk PBI-13: Ekspor Laporan Kualitas Air.
 *
 * Menerima dataset hasil filter dari WaterQualityExportService / WaterQualityExportController
 * dan menghasilkan workbook XLSX terformat rapi sesuai kebutuhan PRD.
 */
class WaterQualityExcelGenerator
{
    public const CONTENT_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public const DATE_TIME_FORMAT = 'dd/mm/yyyy hh:mm';

    /**
     * Bangun objek PhpSpreadsheet dari dataset hasil filter.
     *
     * @param  array{
     *     rows: \Illuminate\Support\Collection<int, array<string, mixed>>,
     *     filters: array{from: string|null, to: string|null, water_point_id: int|null},
     *     selected_water_point: array<string, mixed>|null,
     *     meta: array{total: int, is_empty: bool},
     *     empty_message: string|null
     * }  $dataset
     */
    public function buildSpreadsheet(array $dataset): Spreadsheet
    {
        $rows               = $dataset['rows'];
        $filters            = $dataset['filters'];
        $selectedWaterPoint = $dataset['selected_water_point'];
        $total              = $dataset['meta']['total'] ?? $rows->count();

        $layakCount      = $rows->where('status', 'Layak')->count();
        $waspadaCount    = $rows->where('status', 'Waspada')->count();
        $tidakLayakCount = $rows->where('status', 'Tidak Layak')->count();

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('AquaCare')
            ->setTitle('Laporan Hasil Pengukuran Kualitas Air')
            ->setSubject('Ekspor Laporan Kualitas Air Bersih');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Kualitas Air');

        // ── 1. Judul & Informasi Periode ────────────────────────────────────
        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'AquaCare — Laporan Hasil Pengukuran Kualitas Air');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 14,
                'color' => ['rgb' => '0F172A'],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells('A2:K2');
        $sheet->setCellValue(
            'A2',
            'Periode: ' . $this->formatPeriodeLabel($filters)
            . '  |  Titik Sumber Air: ' . $this->formatTitikLabel($selectedWaterPoint)
        );
        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'size'  => 10,
                'color' => ['rgb' => '334155'],
            ],
        ]);

        $sheet->mergeCells('A3:K3');
        $sheet->setCellValue(
            'A3',
            "Total: {$total} pengukuran (Layak: {$layakCount}, Waspada: {$waspadaCount}, Tidak Layak: {$tidakLayakCount})"
            . '  |  Dicetak: ' . now()->translatedFormat('d M Y, H:i') . ' WIB'
        );
        $sheet->getStyle('A3')->applyFromArray([
            'font' => [
                'size'  => 9.5,
                'color' => ['rgb' => '475569'],
            ],
        ]);

        // ── 2. Header Tabel (Baris 5) ───────────────────────────────────────
        $headerRow = 5;
        $headers = [
            'A' => 'No',
            'B' => 'Kode Titik',
            'C' => 'Nama Titik Sumber Air',
            'D' => 'Wilayah',
            'E' => 'Tanggal Pengukuran',
            'F' => 'pH',
            'G' => 'Kekeruhan (NTU)',
            'H' => 'TDS (mg/L)',
            'I' => 'Suhu (°C)',
            'J' => 'Sisa Klor (mg/L)',
            'K' => 'Status Kelayakan',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}{$headerRow}", $label);
        }

        $sheet->getStyle("A{$headerRow}:K{$headerRow}")->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 10,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F172A'],
            ],
            'alignment' => [
                'vertical'   => Alignment::VERTICAL_CENTER,
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'wrapText'   => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => '0F172A'],
                ],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        // ── 3. Baris Data Pengukuran (Baris 6..N) ───────────────────────────
        $currentRow = $headerRow + 1;

        foreach ($rows as $index => $row) {
            $sheet->setCellValueExplicit("A{$currentRow}", $index + 1, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("B{$currentRow}", (string) ($row['kode_titik'] ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$currentRow}", (string) ($row['nama_titik'] ?? $row['titik'] ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$currentRow}", (string) ($row['wilayah'] ?? '-'), DataType::TYPE_STRING);

            $this->setDateTimeOrDash($sheet, "E{$currentRow}", $row['tanggal_ukur'] ?? null);

            $this->setNumericOrDash($sheet, "F{$currentRow}", $row['ph'] ?? null, '0.00');
            $this->setNumericOrDash($sheet, "G{$currentRow}", $row['kekeruhan'] ?? null, '0.00');
            $this->setNumericOrDash($sheet, "H{$currentRow}", $row['tds'] ?? null, '#,##0.0');
            $this->setNumericOrDash($sheet, "I{$currentRow}", $row['suhu'] ?? null, '0.0');
            $this->setNumericOrDash($sheet, "J{$currentRow}", $row['sisa_klor'] ?? null, '0.00');

            $status = (string) ($row['status'] ?? '-');
            $sheet->setCellValueExplicit("K{$currentRow}", $status, DataType::TYPE_STRING);

            // Zebra striping untuk keterbacaan banyak baris
            if ($index % 2 === 1) {
                $sheet->getStyle("A{$currentRow}:J{$currentRow}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8FAFC');
            }

            // Warna status kelayakan konsisten dengan UI AquaCare
            [$bgHex, $textHex] = match ($status) {
                'Layak'   => ['D1FAE5', '065F46'],
                'Waspada' => ['FEF3C7', '92400E'],
                default   => ['FFE4E6', '9F1239'],
            };

            $sheet->getStyle("K{$currentRow}")->applyFromArray([
                'font' => [
                    'bold'  => true,
                    'color' => ['rgb' => $textHex],
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $bgHex],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ]);

            $sheet->getRowDimension($currentRow)->setRowHeight(20);
            $currentRow++;
        }

        $lastDataRow = max($headerRow, $currentRow - 1);

        if ($lastDataRow > $headerRow) {
            $firstDataRow = $headerRow + 1;

            $sheet->getStyle("A{$firstDataRow}:K{$lastDataRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'CBD5E1'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->getStyle("A{$firstDataRow}:B{$lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$firstDataRow}:E{$lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$firstDataRow}:J{$lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            // Aktifkan AutoFilter pada tabel data
            $sheet->setAutoFilter("A{$headerRow}:K{$lastDataRow}");
        }

        // ── 4. Catatan Indikatif (PRD NFR-15) ───────────────────────────────
        $noteRow = $lastDataRow + 2;
        $sheet->mergeCells("A{$noteRow}:K{$noteRow}");
        $sheet->setCellValue(
            "A{$noteRow}",
            'Catatan: Status kelayakan bersifat indikatif untuk kebutuhan monitoring kualitas air dan tidak menggantikan hasil pengujian laboratorium resmi.'
        );
        $sheet->getStyle("A{$noteRow}")->applyFromArray([
            'font' => [
                'italic' => true,
                'size'   => 9,
                'color'  => ['rgb' => '64748B'],
            ],
        ]);

        // Freeze header & konfigurasi cetak A4 landscape
        $sheet->freezePane('A6');
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);

        // Lebar kolom rapi
        $columnWidths = [
            'A' => 6,
            'B' => 13,
            'C' => 28,
            'D' => 14,
            'E' => 21,
            'F' => 10,
            'G' => 18,
            'H' => 14,
            'I' => 12,
            'J' => 18,
            'K' => 18,
        ];
        foreach ($columnWidths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        return $spreadsheet;
    }

    /**
     * Hasilkan binary XLSX dari dataset terfilter di memori tanpa file sementara tersisa.
     *
     * @param  array<string, mixed>  $dataset
     */
    public function output(array $dataset): string
    {
        $spreadsheet = $this->buildSpreadsheet($dataset);
        $writer      = new Xlsx($spreadsheet);

        $stream = fopen('php://temp', 'r+b');
        try {
            $writer->save($stream);
            rewind($stream);
            $binary = stream_get_contents($stream);
        } finally {
            fclose($stream);
            $spreadsheet->disconnectWorksheets();
        }

        return $binary === false ? '' : $binary;
    }

    /**
     * Hasilkan HTTP download response berkas XLSX.
     *
     * @param  array<string, mixed>  $dataset
     */
    public function download(array $dataset, string $filename): Response
    {
        $binary = $this->output($dataset);

        return response($binary, 200, [
            'Content-Type'        => self::CONTENT_TYPE,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0, no-cache, must-revalidate',
        ]);
    }

    private function setDateTimeOrDash(Worksheet $sheet, string $cell, mixed $isoValue): void
    {
        if (empty($isoValue)) {
            $sheet->setCellValueExplicit($cell, '-', DataType::TYPE_STRING);
            return;
        }

        $carbon = Carbon::parse((string) $isoValue);
        $excelTimestamp = ExcelDate::PHPToExcel($carbon->toDateTime());
        $sheet->setCellValueExplicit($cell, $excelTimestamp, DataType::TYPE_NUMERIC);
        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode(self::DATE_TIME_FORMAT);
    }

    private function setNumericOrDash(Worksheet $sheet, string $cell, mixed $value, string $numberFormat): void
    {
        if ($value === null || $value === '') {
            $sheet->setCellValueExplicit($cell, '-', DataType::TYPE_STRING);
            return;
        }

        $sheet->setCellValueExplicit($cell, (float) $value, DataType::TYPE_NUMERIC);
        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode($numberFormat);
    }

    /**
     * @param  array{from: string|null, to: string|null, water_point_id: int|null}  $filters
     */
    protected function formatPeriodeLabel(array $filters): string
    {
        if (! empty($filters['from']) && ! empty($filters['to'])) {
            return Carbon::parse($filters['from'])->translatedFormat('d M Y')
                . ' – '
                . Carbon::parse($filters['to'])->translatedFormat('d M Y');
        }

        if (! empty($filters['from'])) {
            return 'Mulai ' . Carbon::parse($filters['from'])->translatedFormat('d M Y');
        }

        if (! empty($filters['to'])) {
            return 'Sampai ' . Carbon::parse($filters['to'])->translatedFormat('d M Y');
        }

        return 'Semua Periode';
    }

    /**
     * @param  array<string, mixed>|null  $selectedWaterPoint
     */
    protected function formatTitikLabel(?array $selectedWaterPoint): string
    {
        if (! $selectedWaterPoint) {
            return 'Semua Titik Sumber Air';
        }

        $prefix = ! empty($selectedWaterPoint['kode_titik'])
            ? $selectedWaterPoint['kode_titik'] . ' — '
            : '';
        $suffix = ! empty($selectedWaterPoint['wilayah'])
            ? ' (' . $selectedWaterPoint['wilayah'] . ')'
            : '';

        return $prefix . ($selectedWaterPoint['nama'] ?? '-') . $suffix;
    }
}
