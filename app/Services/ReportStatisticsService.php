<?php

namespace App\Services;

use App\Models\LaporanMasalahAir;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class ReportStatisticsService
{
    /**
     * @param array{from?: string|null, to?: string|null, group_by?: string} $filters
     * @return array<string, mixed>
     */
    public function getStatistics(array $filters): array
    {
        $groupBy = in_array($filters['group_by'] ?? null, ['kategori_masalah', 'wilayah'], true)
            ? $filters['group_by']
            : 'kategori_masalah';

        $query = $this->applyDateFilters(LaporanMasalahAir::query(), $filters);
        $jumlah = (clone $query)->count();

        $grouped = (clone $query)
            ->selectRaw("{$groupBy} as label, COUNT(*) as jumlah")
            ->groupBy($groupBy)
            ->orderByDesc('jumlah')
            ->orderBy('label')
            ->get()
            ->map(fn ($row): array => [
                'label' => $row->label ?? 'Tidak ditentukan',
                'jumlah' => (int) $row->jumlah,
            ])
            ->values()
            ->all();

        $completedQuery = (clone $query)
            ->where('status_laporan', 'Selesai')
            ->whereNotNull('tanggal_laporan')
            ->whereNotNull('tanggal_selesai')
            ->whereColumn('tanggal_selesai', '>=', 'tanggal_laporan')
            ->select(['laporan_id', 'tanggal_laporan', 'tanggal_selesai']);

        $completedCount = (clone $completedQuery)->count();
        $durationSeconds = 0;
        $completedQuery->orderBy('laporan_id')->chunk(500, function ($reports) use (&$durationSeconds): void {
            foreach ($reports as $report) {
                $start = CarbonImmutable::parse($report->tanggal_laporan);
                $end = CarbonImmutable::parse($report->tanggal_selesai);
                $durationSeconds += $start->diffInSeconds($end, false);
            }
        });

        return [
            'filters' => [
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
                'group_by' => $groupBy,
            ],
            'jumlah' => $jumlah,
            'rata_rata_durasi_jam' => $completedCount > 0
                ? round($durationSeconds / $completedCount / 3600, 2)
                : null,
            'laporan_selesai_dihitung' => $completedCount,
            'grouped' => $grouped,
            'is_empty' => $jumlah === 0,
        ];
    }

    /**
     * Filter tanggal inklusif berdasarkan tanggal laporan.
     *
     * @param array{from?: string|null, to?: string|null} $filters
     */
    private function applyDateFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['from'])) {
            $query->where('tanggal_laporan', '>=', CarbonImmutable::parse($filters['from'])->startOfDay());
        }

        if (! empty($filters['to'])) {
            $query->where('tanggal_laporan', '<=', CarbonImmutable::parse($filters['to'])->endOfDay());
        }

        return $query;
    }
}
