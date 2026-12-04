<?php

namespace App\Http\Controllers;

use App\Models\LaporanMasalahAir;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    /**
     * Tampilan utama Dashboard Admin (PBI-02)
     */
    public function index(): View
    {
        $summary = $this->dashboardService->summary();

        $totalLayak = $summary['total_layak'];
        $totalWaspada = $summary['total_waspada'];
        $totalTidakLayak = $summary['total_tidak_layak'];
        $totalTitik = $summary['total_titik'];
        $persenLayak = $summary['persen_layak'];
        $persenWaspada = $summary['persen_waspada'];
        $persenTidakLayak = $summary['persen_tidak_layak'];

        $laporanMasuk = $summary['laporan_masuk'];
        $laporanDiproses = $summary['laporan_diproses'];
        $laporanAktif = $summary['laporan_aktif'];
        $laporanSelesai = $summary['laporan_selesai'];

        $laporanTerbaru = LaporanMasalahAir::with(['pelapor', 'titikAir', 'petugas'])
            ->orderByDesc('tanggal_laporan')
            ->orderByDesc('laporan_id')
            ->take(10)
            ->get();

        $pengukuranTerbaru = $this->dashboardService->latestMeasurements(5);

        $petugasAktif = User::where('role', 'petugas')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('dashboard.index', compact(
            'totalLayak',
            'totalWaspada',
            'totalTidakLayak',
            'totalTitik',
            'persenLayak',
            'persenWaspada',
            'persenTidakLayak',
            'laporanMasuk',
            'laporanDiproses',
            'laporanAktif',
            'laporanSelesai',
            'laporanTerbaru',
            'pengukuranTerbaru',
            'petugasAktif'
        ));
    }

    /**
     * Endpoint API: GET /dashboard/summary (PBI-02)
     */
    public function summary(): JsonResponse
    {
        $summary = $this->dashboardService->summary();

        return response()->json([
            'total_titik' => $summary['total_titik'],
            'total_layak' => $summary['total_layak'],
            'total_waspada' => $summary['total_waspada'],
            'total_tidak_layak' => $summary['total_tidak_layak'],
            'persentase' => [
                'layak' => $summary['persen_layak'],
                'waspada' => $summary['persen_waspada'],
                'tidak_layak' => $summary['persen_tidak_layak'],
            ],
            'laporan_masuk' => $summary['laporan_masuk'],
            'laporan_diproses' => $summary['laporan_diproses'],
            'laporan_aktif' => $summary['laporan_aktif'],
            'laporan_selesai' => $summary['laporan_selesai'],
            'notifikasi_belum_dibaca' => $summary['notifikasi_belum_dibaca'],
        ]);
    }

    /**
     * Endpoint API: GET /dashboard/latest-measurements (PBI-02)
     */
    public function latestMeasurements(Request $request): JsonResponse
    {
        $limit = (int) $request->query('limit', 10);

        $data = $this->dashboardService->latestMeasurements($limit)
            ->map(function ($item) {
                return [
                    'water_point_id' => $item->titik_air_id,
                    'kode_titik' => $item->titikAir->kode_titik ?? null,
                    'nama_titik' => $item->titikAir->nama ?? '-',
                    'wilayah' => $item->titikAir->wilayah ?? '-',
                    'tanggal_ukur' => $item->tanggal_pengukuran?->toIso8601String(),
                    'ph' => $item->ph,
                    'kekeruhan' => $item->kekeruhan,
                    'tds' => $item->tds,
                    'suhu' => $item->suhu,
                    'sisa_klor' => $item->sisa_klor,
                    'status' => $item->status_kelayakan,
                    'petugas' => $item->petugas->name ?? '-',
                ];
            });

        return response()->json([
            'data' => $data,
        ]);
    }
}
