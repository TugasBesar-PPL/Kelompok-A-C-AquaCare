<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportStatisticsFilterRequest;
use App\Services\ReportStatisticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ReportStatisticsController extends Controller
{
    public function __construct(private readonly ReportStatisticsService $reportStatisticsService) {}

    public function page(): View
    {
        return view('admin.report-statistics.index');
    }

    public function index(ReportStatisticsFilterRequest $request): JsonResponse
    {
        $statistics = $this->reportStatisticsService->getStatistics($request->filters());

        return response()->json([
            'success' => true,
            'message' => $statistics['is_empty']
                ? 'Tidak ada laporan pada periode yang dipilih.'
                : 'Statistik laporan warga berhasil diambil.',
            'data' => $statistics,
        ]);
    }
}
