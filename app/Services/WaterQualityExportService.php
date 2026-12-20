<?php

namespace App\Services;

use App\Models\PengukuranKualitasAir;
use App\Models\TitikSumberAir;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Service modular untuk PBI-13: Ekspor Laporan Kualitas Air.
 *
 * Memusatkan query filter, pengurutan, pemetaan baris, dan penanganan
 * kondisi data kosong agar pratinjau (preview) dan ekspor (PDF / Excel)
 * selalu memproses dataset yang konsisten.
 */
class WaterQualityExportService
{
    /**
     * Query builder terfilter atas tabel pengukuran_kualitas_air
     * dengan eager loading relasi titikSumberAir dan petugas.
     *
     * @param  array{from: string|null, to: string|null, water_point_id: int|null}  $filters
     */
    public function buildQuery(array $filters): Builder
    {
        $query = PengukuranKualitasAir::query()
            ->with([
                'titikSumberAir:titik_air_id,kode_titik,nama,jenis,wilayah,status_terkini',
                'petugas:id,name',
            ]);

        if (! empty($filters['from'])) {
            $query->where('tanggal_pengukuran', '>=', Carbon::parse($filters['from'])->startOfDay());
        }

        if (! empty($filters['to'])) {
            $query->where('tanggal_pengukuran', '<=', Carbon::parse($filters['to'])->endOfDay());
        }

        if (! empty($filters['water_point_id'])) {
            $query->where('titik_air_id', (int) $filters['water_point_id']);
        }

        return $query
            ->orderByDesc('tanggal_pengukuran')
            ->orderByDesc('pengukuran_id');
    }

    /**
     * Ambil koleksi model PengukuranKualitasAir terfilter dari database.
     *
     * @param  array{from: string|null, to: string|null, water_point_id: int|null}  $filters
     * @return Collection<int, PengukuranKualitasAir>
     */
    public function getMeasurements(array $filters): Collection
    {
        return $this->buildQuery($filters)->get();
    }

    /**
     * Ambil baris data terformat sesuai kontrak PRD PBI-13
     * (titik, tanggal_ukur, lima parameter kualitas air, dan status).
     *
     * @param  array{from: string|null, to: string|null, water_point_id: int|null}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getFormattedRows(array $filters): Collection
    {
        return $this->getMeasurements($filters)
            ->map(fn (PengukuranKualitasAir $measurement): array => $this->formatRow($measurement))
            ->values();
    }

    /**
     * Ambil paket data lengkap (rows, metadata filter, titik terpilih, status kosong)
     * secara seragam untuk endpoint pratinjau maupun ekspor.
     *
     * @param  array{from: string|null, to: string|null, water_point_id: int|null}  $filters
     * @return array{
     *     rows: Collection<int, array<string, mixed>>,
     *     filters: array{from: string|null, to: string|null, water_point_id: int|null},
     *     selected_water_point: array<string, mixed>|null,
     *     meta: array{total: int, is_empty: bool},
     *     empty_message: string|null
     * }
     */
    public function getFilteredDataset(array $filters): array
    {
        $rows = $this->getFormattedRows($filters);
        $isEmpty = $rows->isEmpty();

        $selectedWaterPoint = null;
        if (! empty($filters['water_point_id'])) {
            $point = TitikSumberAir::query()
                ->select(['titik_air_id', 'kode_titik', 'nama', 'wilayah'])
                ->find((int) $filters['water_point_id']);

            if ($point) {
                $selectedWaterPoint = [
                    'id'         => $point->titik_air_id,
                    'kode_titik' => $point->kode_titik,
                    'nama'       => $point->nama,
                    'wilayah'    => $point->wilayah,
                ];
            }
        }

        $hasActiveFilter = ! empty($filters['from'])
            || ! empty($filters['to'])
            || ! empty($filters['water_point_id']);

        $emptyMessage = null;
        if ($isEmpty) {
            $emptyMessage = $hasActiveFilter
                ? 'Tidak ada data pengukuran kualitas air yang sesuai dengan filter yang dipilih.'
                : 'Belum ada data pengukuran kualitas air yang tersedia.';
        }

        return [
            'rows'                 => $rows,
            'filters'              => $filters,
            'selected_water_point' => $selectedWaterPoint,
            'meta'                 => [
                'total'    => $rows->count(),
                'is_empty' => $isEmpty,
            ],
            'empty_message'        => $emptyMessage,
        ];
    }

    /**
     * Petakan satu record PengukuranKualitasAir ke struktur kolom laporan PBI-13.
     *
     * @return array<string, mixed>
     */
    public function formatRow(PengukuranKualitasAir $measurement): array
    {
        $namaTitik = $measurement->titikSumberAir?->nama ?? '-';

        return [
            'id'             => $measurement->pengukuran_id,
            'water_point_id' => $measurement->titik_air_id,
            'kode_titik'     => $measurement->titikSumberAir?->kode_titik,
            'titik'          => $namaTitik,
            'nama_titik'     => $namaTitik,
            'wilayah'        => $measurement->titikSumberAir?->wilayah,
            'petugas'        => $measurement->petugas?->name,
            'tanggal_ukur'      => $measurement->tanggal_pengukuran?->toIso8601String(),
            'tanggal_ukur_date' => $measurement->tanggal_pengukuran?->translatedFormat('d M Y'),
            'tanggal_ukur_time' => $measurement->tanggal_pengukuran?->format('H:i'),
            'ph'             => $measurement->ph,
            'kekeruhan'      => $measurement->kekeruhan,
            'tds'            => $measurement->tds,
            'suhu'           => $measurement->suhu,
            'sisa_klor'      => $measurement->sisa_klor,
            'status'         => $measurement->status_kelayakan,
        ];
    }

    /**
     * Daftar titik sumber air untuk opsi filter pada antarmuka pratinjau/ekspor.
     *
     * @return Collection<int, TitikSumberAir>
     */
    public function getWaterPointOptions(): Collection
    {
        return TitikSumberAir::query()
            ->select(['titik_air_id', 'kode_titik', 'nama', 'wilayah'])
            ->orderBy('kode_titik')
            ->get();
    }

    /**
     * Susun nama berkas unduhan secara konsisten berdasarkan filter & format.
     *
     * @param  array{from: string|null, to: string|null, water_point_id: int|null}  $filters
     */
    public function buildFilename(string $format, array $filters): string
    {
        $parts = ['laporan-kualitas-air'];

        if (! empty($filters['water_point_id'])) {
            $parts[] = 'titik-' . (int) $filters['water_point_id'];
        }

        if (! empty($filters['from']) || ! empty($filters['to'])) {
            $fromPart = $filters['from'] ?? 'awal';
            $toPart   = $filters['to'] ?? 'terbaru';
            $parts[]  = "{$fromPart}-sd-{$toPart}";
        } else {
            $parts[] = now()->format('Y-m-d');
        }

        return implode('-', $parts) . '.' . $format;
    }
}
