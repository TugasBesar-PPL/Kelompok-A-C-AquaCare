<?php

namespace App\Services\Exports;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;

/**
 * Generator berkas PDF untuk PBI-13: Ekspor Laporan Kualitas Air.
 *
 * Menerima dataset hasil filter dari WaterQualityExportService / WaterQualityExportController
 * dan merendernya ke dokumen PDF sesuai kebutuhan kolom PRD.
 */
class WaterQualityPdfGenerator
{
    /**
     * Siapkan data view untuk template PDF berdasarkan dataset terfilter.
     *
     * @param  array{
     *     rows: \Illuminate\Support\Collection<int, array<string, mixed>>,
     *     filters: array{from: string|null, to: string|null, water_point_id: int|null},
     *     selected_water_point: array<string, mixed>|null,
     *     meta: array{total: int, is_empty: bool},
     *     empty_message: string|null
     * }  $dataset
     * @return array<string, mixed>
     */
    public function prepareViewData(array $dataset): array
    {
        $rows               = $dataset['rows'];
        $filters            = $dataset['filters'];
        $selectedWaterPoint = $dataset['selected_water_point'];

        return [
            'rows'               => $rows,
            'filters'            => $filters,
            'selectedWaterPoint' => $selectedWaterPoint,
            'periodeLabel'       => $this->formatPeriodeLabel($filters),
            'titikLabel'         => $this->formatTitikLabel($selectedWaterPoint),
            'total'              => $dataset['meta']['total'] ?? $rows->count(),
            'summary'            => [
                'layak'       => $rows->where('status', 'Layak')->count(),
                'waspada'     => $rows->where('status', 'Waspada')->count(),
                'tidak_layak' => $rows->where('status', 'Tidak Layak')->count(),
            ],
            'generatedAt'        => now()->translatedFormat('d M Y, H:i') . ' WIB',
        ];
    }

    /**
     * Render HTML template PDF (berguna untuk pengujian isi dokumen).
     *
     * @param  array<string, mixed>  $dataset
     */
    public function renderHtml(array $dataset): string
    {
        return view('exports.water-quality-pdf', $this->prepareViewData($dataset))->render();
    }

    /**
     * Hasilkan binary PDF dari dataset terfilter.
     *
     * @param  array<string, mixed>  $dataset
     */
    public function output(array $dataset): string
    {
        return $this->buildPdf($dataset)->output();
    }

    /**
     * Hasilkan HTTP download response berkas PDF.
     *
     * @param  array<string, mixed>  $dataset
     */
    public function download(array $dataset, string $filename): Response
    {
        return $this->buildPdf($dataset)->download($filename);
    }

    /**
     * Konfigurasi terpusat instance DomPDF (A4 landscape, font DejaVu Sans, tanpa remote fetch).
     *
     * @param  array<string, mixed>  $dataset
     */
    protected function buildPdf(array $dataset): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('exports.water-quality-pdf', $this->prepareViewData($dataset))
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', false);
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
