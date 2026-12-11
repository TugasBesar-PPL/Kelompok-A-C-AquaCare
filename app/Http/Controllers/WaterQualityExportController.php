<?php

namespace App\Http\Controllers;

use App\Models\PengukuranKualitasAir;
use App\Models\TitikSumberAir;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Controller persiapan untuk PBI-13: Ekspor Laporan Kualitas Air.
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
    /**
     * Pratinjau data pengukuran kualitas air sebelum diekspor.
     * Endpoint target: GET /exports/water-quality/preview
     */
    public function preview(Request $request)
    {
        // TODO (Tahap Preview PBI-13):
        // 1. Validasi filter menggunakan $this->validateFilters($request)
        // 2. Ambil data menggunakan $this->buildMeasurementQuery($filters)
        // 3. Kembalikan JSON (untuk API) atau Blade view pratinjau Admin (menggunakan layouts.app)
        return response()->json([
            'message' => 'Endpoint pratinjau ekspor kualitas air (PBI-13) belum diimplementasikan.',
        ], 501);
    }

    /**
     * Ekspor data pengukuran kualitas air ke format PDF atau Excel (XLSX).
     * Endpoint target: GET /exports/water-quality
     */
    public function export(Request $request)
    {
        // TODO (Tahap Ekspor PDF/Excel PBI-13):
        // 1. Validasi filter + query format (in:pdf,xlsx)
        // 2. Ambil data menggunakan $this->buildMeasurementQuery($filters)
        // 3. Generate file sesuai format (PDF atau XLSX) dan kembalikan download response
        return response()->json([
            'message' => 'Endpoint ekspor PDF/Excel kualitas air (PBI-13) belum diimplementasikan.',
        ], 501);
    }

    /**
     * Validasi parameter filter umum untuk pratinjau dan ekspor.
     *
     * @return array{from?: string|null, to?: string|null, water_point_id?: int|string|null}
     */
    protected function validateFilters(Request $request): array
    {
        return $request->validate([
            'from'           => ['nullable', 'date'],
            'to'             => ['nullable', 'date', 'after_or_equal:from'],
            'water_point_id' => ['nullable', 'integer', 'exists:titik_sumber_air,titik_air_id'],
        ]);
    }

    /**
     * Query builder terpusat untuk mengambil data pengukuran kualitas air terfilter,
     * agar data pratinjau dan hasil ekspor PDF/Excel selalu konsisten.
     */
    protected function buildMeasurementQuery(array $filters): Builder
    {
        $query = PengukuranKualitasAir::query()
            ->with('titikSumberAir:titik_air_id,kode_titik,nama,jenis,wilayah,status_terkini')
            ->orderByDesc('tanggal_pengukuran');

        if (! empty($filters['from'])) {
            $query->whereDate('tanggal_pengukuran', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('tanggal_pengukuran', '<=', $filters['to']);
        }

        if (! empty($filters['water_point_id'])) {
            $query->where('titik_air_id', $filters['water_point_id']);
        }

        return $query;
    }

    /**
     * Daftar titik sumber air untuk opsi filter dropdown pada halaman pratinjau.
     */
    protected function getWaterPointOptions()
    {
        return TitikSumberAir::query()
            ->select(['titik_air_id', 'kode_titik', 'nama', 'wilayah'])
            ->orderBy('kode_titik')
            ->get();
    }
}
