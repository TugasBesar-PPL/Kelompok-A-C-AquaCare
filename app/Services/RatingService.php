<?php

namespace App\Services;

use App\Models\LaporanMasalahAir;
use App\Models\Rating;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Service bisnis untuk PBI-15: Penilaian Kepuasan Warga.
 *
 * Menangani:
 * 1. Aturan pengisian rating oleh Warga (kepemilikan laporan, status Selesai, anti-duplikasi).
 * 2. Agregasi ringkasan kepuasan Admin terfilter periode (rata-rata, jumlah, distribusi bintang, pagination).
 */
class RatingService
{
    public const DEFAULT_PER_PAGE = 15;

    /**
     * Simpan penilaian kepuasan warga untuk laporan yang telah selesai.
     *
     * @throws AuthorizationException Jika laporan bukan milik warga yang login (403).
     * @throws ValidationException    Jika status laporan belum Selesai (422).
     * @throws HttpException          Jika laporan sudah pernah dinilai (409).
     */
    public function submitRating(User $user, int $reportId, int $rating, ?string $komentar = null): Rating
    {
        return DB::transaction(function () use ($user, $reportId, $rating, $komentar): Rating {
            /** @var LaporanMasalahAir $report */
            $report = LaporanMasalahAir::query()
                ->where('laporan_id', $reportId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $report->user_id !== (int) $user->id) {
                throw new AuthorizationException('Anda hanya dapat memberi penilaian pada laporan milik Anda sendiri.');
            }

            if ($report->status_laporan !== 'Selesai') {
                throw ValidationException::withMessages([
                    'rating' => ['Penilaian hanya dapat diberikan pada laporan yang berstatus Selesai.'],
                ]);
            }

            if ($report->rating()->exists()) {
                throw new HttpException(409, 'Laporan ini sudah pernah dinilai.');
            }

            $normalizedComment = $komentar !== null ? trim($komentar) : null;
            if ($normalizedComment === '') {
                $normalizedComment = null;
            }

            try {
                $created = Rating::query()->create([
                    'laporan_id' => $report->laporan_id,
                    'user_id'    => $user->id,
                    'rating'     => $rating,
                    'komentar'   => $normalizedComment,
                ]);
            } catch (QueryException $exception) {
                if ($this->isUniqueConstraintViolation($exception)) {
                    throw new HttpException(409, 'Laporan ini sudah pernah dinilai.');
                }

                throw $exception;
            }

            return $created->load([
                'laporan:laporan_id,kode_laporan,kategori_masalah,wilayah,status_laporan,tanggal_selesai',
                'user:id,name',
            ]);
        });
    }

    /**
     * Cek apakah warga berhak mengirim penilaian baru untuk laporan tertentu.
     */
    public function canRateReport(User $user, LaporanMasalahAir $report): bool
    {
        if (! $user->isWarga()) {
            return false;
        }

        if ((int) $report->user_id !== (int) $user->id) {
            return false;
        }

        if ($report->status_laporan !== 'Selesai') {
            return false;
        }

        if ($report->relationLoaded('rating')) {
            return $report->getRelation('rating') === null;
        }

        return ! $report->rating()->exists();
    }

    /**
     * Susun query terfilter pada tabel ratings dengan eager loading laporan & warga.
     *
     * @param  array{from?: string|null, to?: string|null, page?: int}  $filters
     */
    public function buildFilteredQuery(array $filters): Builder
    {
        $query = Rating::query()->with([
            'laporan:laporan_id,kode_laporan,kategori_masalah,wilayah,status_laporan,tanggal_selesai',
            'user:id,name',
        ]);

        return $this->applyDateFilters($query, $filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Ambil ringkasan kepuasan warga untuk Admin sesuai periode filter beserta pagination.
     *
     * @param  array{from?: string|null, to?: string|null, page?: int}  $filters
     * @return array{
     *     rata_rata: float,
     *     jumlah: int,
     *     distribusi: array<int, int>,
     *     paginator: LengthAwarePaginator,
     *     data: array<int, array<string, mixed>>,
     *     filters: array{from: string|null, to: string|null},
     *     has_active_filter: bool,
     *     empty_message: string|null
     * }
     */
    public function getAdminSummary(array $filters, int $perPage = self::DEFAULT_PER_PAGE): array
    {
        $normalizedFilters = [
            'from' => ! empty($filters['from']) ? Carbon::parse((string) $filters['from'])->toDateString() : null,
            'to'   => ! empty($filters['to']) ? Carbon::parse((string) $filters['to'])->toDateString() : null,
        ];

        $page = max(1, (int) ($filters['page'] ?? 1));

        $baseQuery = $this->applyDateFilters(Rating::query(), $normalizedFilters);

        $aggregate = (clone $baseQuery)
            ->selectRaw('COUNT(*) as jumlah, AVG(rating) as rata_rata')
            ->first();

        $jumlah = (int) ($aggregate->jumlah ?? 0);
        $rataRata = $jumlah > 0 ? round((float) $aggregate->rata_rata, 2) : 0.0;

        $distributionRaw = (clone $baseQuery)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating')
            ->all();

        $distribusi = [];
        for ($star = 5; $star >= 1; $star--) {
            $distribusi[$star] = (int) ($distributionRaw[$star] ?? 0);
        }

        $paginator = $this->buildFilteredQuery($normalizedFilters)
            ->paginate($perPage, ['*'], 'page', $page)
            ->withQueryString();

        $formattedRows = collect($paginator->items())
            ->map(fn (Rating $item): array => $this->formatRatingRow($item))
            ->values()
            ->all();

        $hasActiveFilter = $normalizedFilters['from'] !== null || $normalizedFilters['to'] !== null;

        $emptyMessage = null;
        if ($jumlah === 0) {
            $emptyMessage = $hasActiveFilter
                ? 'Tidak ada penilaian kepuasan warga pada periode yang dipilih.'
                : 'Belum ada penilaian kepuasan warga yang tercatat.';
        }

        return [
            'rata_rata'         => $rataRata,
            'jumlah'            => $jumlah,
            'distribusi'        => $distribusi,
            'paginator'         => $paginator,
            'data'              => $formattedRows,
            'filters'           => $normalizedFilters,
            'has_active_filter' => $hasActiveFilter,
            'empty_message'     => $emptyMessage,
        ];
    }

    /**
     * Petakan satu record Rating ke payload standar PRD PBI-15.
     *
     * @return array<string, mixed>
     */
    public function formatRatingRow(Rating $rating): array
    {
        return [
            'id'               => (int) $rating->id,
            'laporan_id'       => (int) $rating->laporan_id,
            'kode_laporan'     => $rating->laporan?->kode_laporan,
            'kategori_masalah' => $rating->laporan?->kategori_masalah,
            'wilayah'          => $rating->laporan?->wilayah,
            'warga'            => [
                'id'   => $rating->user?->id !== null ? (int) $rating->user->id : null,
                'name' => $rating->user?->name,
            ],
            'rating'           => (int) $rating->rating,
            'komentar'         => $rating->komentar,
            'created_at'       => $rating->created_at?->toIso8601String(),
            'created_at_date'  => $rating->created_at?->copy()->locale('id')->translatedFormat('d M Y'),
            'created_at_time'  => $rating->created_at?->format('H:i'),
        ];
    }

    /**
     * Terapkan filter periode inklusif (from–to) pada kolom created_at.
     *
     * @param  array{from?: string|null, to?: string|null}  $filters
     */
    private function applyDateFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['from'])) {
            $query->where('created_at', '>=', Carbon::parse((string) $filters['from'])->startOfDay());
        }

        if (! empty($filters['to'])) {
            $query->where('created_at', '<=', Carbon::parse((string) $filters['to'])->endOfDay());
        }

        return $query;
    }

    /**
     * Deteksi pelanggaran unique constraint lintas driver (SQLite / MySQL / PostgreSQL).
     */
    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $message = strtolower($exception->getMessage());

        return in_array($sqlState, ['23000', '23505'], true)
            || str_contains($message, 'unique constraint')
            || str_contains($message, 'duplicate entry');
    }
}
