<?php

namespace App\Http\Controllers;

use App\Http\Requests\WaterQualityExportFilterRequest;
use App\Http\Requests\WaterQualityExportRequest;
use App\Services\Exports\WaterQualityExcelGenerator;
use App\Services\Exports\WaterQualityPdfGenerator;
use App\Services\WaterQualityExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller untuk PBI-13: Ekspor Laporan Kualitas Air.
 *
 * Aktor / Hak Akses:
 * - Hanya Admin (dilindungi middleware ['auth', 'role:admin']).
 *
 * Kontrak Endpoint (PRD Bagian 9 — PBI-13):
 * - GET /exports/water-quality/preview
 *   Query: from, to, water_point_id
 *   Output: pratinjau titik, tanggal_ukur, lima parameter (pH, kekeruhan, TDS, suhu, sisa klor), dan status.
 * - GET /exports/water-quality
 *   Query: format (pdf|xlsx), from, to, water_point_id
 *   Output: berkas unduhan PDF atau Excel.
 */
class WaterQualityExportController extends Controller
{
    public function __construct(
        private readonly WaterQualityExportService $exportService,
        private readonly WaterQualityPdfGenerator $pdfGenerator,
        private readonly WaterQualityExcelGenerator $excelGenerator
    ) {}

    /**
     * Pratinjau data pengukuran kualitas air sebelum diekspor.
     * Endpoint: GET /exports/water-quality/preview
     * Mengembalikan JSON untuk request API/AJAX, atau Blade view untuk akses browser Admin.
     */
    public function preview(WaterQualityExportFilterRequest $request): JsonResponse|View
    {
        $dataset = $this->exportService->getFilteredDataset($request->filters());

        if ($request->expectsJson()) {
            return response()->json([
                'success'              => true,
                'message'              => $dataset['empty_message'] ?? 'Pratinjau data laporan kualitas air berhasil diambil.',
                'data'                 => $dataset['rows'],
                'filters'              => $dataset['filters'],
                'selected_water_point' => $dataset['selected_water_point'],
                'meta'                 => $dataset['meta'],
            ]);
        }

        return view('exports.water-quality', [
            'waterPoints' => $this->exportService->getWaterPointOptions(),
            'dataset'     => $dataset,
        ]);
    }

    /**
     * Ekspor data pengukuran kualitas air ke format PDF atau Excel (XLSX).
     * Endpoint: GET /exports/water-quality
     */
    public function export(WaterQualityExportRequest $request): Response
    {
        $filters = $request->filters();
        $format  = $request->exportFormat();
        $dataset = $this->exportService->getFilteredDataset($filters);

        if ($dataset['meta']['is_empty']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success'              => false,
                    'message'              => $dataset['empty_message'],
                    'filters'              => $dataset['filters'],
                    'selected_water_point' => $dataset['selected_water_point'],
                    'meta'                 => $dataset['meta'],
                ], 404);
            }

            return redirect()
                ->route('exports.water-quality.preview', array_filter(
                    $filters,
                    static fn ($value): bool => $value !== null
                ))
                ->with('error', $dataset['empty_message']);
        }

        $filename = $this->exportService->buildFilename($format, $filters);

        return match ($format) {
            'pdf'  => $this->generatePdfResponse($dataset, $filename),
            'xlsx' => $this->generateExcelResponse($dataset, $filename),
        };
    }

    /**
     * Hasilkan berkas PDF menggunakan WaterQualityPdfGenerator.
     *
     * @param  array<string, mixed>  $dataset
     */
    protected function generatePdfResponse(array $dataset, string $filename): Response
    {
        return $this->pdfGenerator->download($dataset, $filename);
    }

    /**
     * Hasilkan berkas Excel (XLSX) menggunakan WaterQualityExcelGenerator.
     *
     * @param  array<string, mixed>  $dataset
     */
    protected function generateExcelResponse(array $dataset, string $filename): Response
    {
        return $this->excelGenerator->download($dataset, $filename);
    }
}
