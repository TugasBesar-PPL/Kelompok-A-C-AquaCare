<?php

namespace App\Services;

use App\Models\LaporanMasalahAir;
use App\Models\PengukuranKualitasAir;
use App\Models\TitikSumberAir;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(private readonly NotificationService $notificationService) {}

    /**
     * Hitung ringkasan kondisi kualitas air terkini per titik sumber air
     * berdasarkan data pengukuran terakhir (fallback ke status_terkini).
     */
    public function waterQualitySummary(): array
    {
        $waterPoints = TitikSumberAir::query()
            ->get(['titik_air_id', 'status_terkini']);

        $latestStatuses = PengukuranKualitasAir::query()
            ->orderByDesc('tanggal_pengukuran')
            ->orderByDesc('pengukuran_id')
            ->get(['titik_air_id', 'status_kelayakan'])
            ->unique('titik_air_id')
            ->pluck('status_kelayakan', 'titik_air_id');

        $counts = [
            'Layak' => 0,
            'Waspada' => 0,
            'Tidak Layak' => 0,
        ];

        foreach ($waterPoints as $point) {
            $status = $latestStatuses->get($point->titik_air_id) ?? $point->status_terkini;
            if (array_key_exists($status, $counts)) {
                $counts[$status]++;
            }
        }

        $totalTitik = $waterPoints->count();

        return [
            'total_titik' => $totalTitik,
            'total_layak' => $counts['Layak'],
            'total_waspada' => $counts['Waspada'],
            'total_tidak_layak' => $counts['Tidak Layak'],
            'persen_layak' => $this->percentage($counts['Layak'], $totalTitik),
            'persen_waspada' => $this->percentage($counts['Waspada'], $totalTitik),
            'persen_tidak_layak' => $this->percentage($counts['Tidak Layak'], $totalTitik),
        ];
    }

    /**
     * Hitung ringkasan status laporan masalah air warga.
     */
    public function reportSummary(): array
    {
        $byStatus = LaporanMasalahAir::query()
            ->selectRaw('status_laporan, COUNT(*) as total')
            ->groupBy('status_laporan')
            ->pluck('total', 'status_laporan');

        $menunggu = (int) ($byStatus['Menunggu'] ?? 0);
        $ditugaskan = (int) ($byStatus['Ditugaskan'] ?? 0);
        $diproses = (int) ($byStatus['Diproses'] ?? 0);
        $selesai = (int) ($byStatus['Selesai'] ?? 0);
        $ditolak = (int) ($byStatus['Ditolak'] ?? 0);

        return [
            'laporan_masuk' => $menunggu,
            'laporan_diproses' => $ditugaskan + $diproses,
            'laporan_aktif' => $menunggu + $ditugaskan + $diproses,
            'laporan_selesai' => $selesai,
            'laporan_ditolak' => $ditolak,
        ];
    }

    /**
     * Gabungkan metrik ringkasan dashboard operasional (PBI-02).
     */
    public function summary(): array
    {
        $water = $this->waterQualitySummary();
        $reports = $this->reportSummary();

        return [
            ...$water,
            ...$reports,
            'notifikasi_belum_dibaca' => $this->notificationService->unreadCount(),
        ];
    }

    /**
     * Ambil daftar pengukuran kualitas air terbaru secara deterministik.
     */
    public function latestMeasurements(int $limit = 10): Collection
    {
        $safeLimit = max(1, min($limit, 50));

        return PengukuranKualitasAir::with(['titikAir', 'petugas'])
            ->orderByDesc('tanggal_pengukuran')
            ->orderByDesc('pengukuran_id')
            ->limit($safeLimit)
            ->get();
    }

    private function percentage(int $part, int $total): int
    {
        if ($total <= 0) {
            return 0;
        }

        return (int) round(($part / $total) * 100);
    }
}
