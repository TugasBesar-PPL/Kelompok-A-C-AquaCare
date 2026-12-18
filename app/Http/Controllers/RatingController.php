<?php

namespace App\Http\Controllers;

use App\Http\Requests\RatingFilterRequest;
use App\Http\Requests\StoreRatingRequest;
use App\Services\RatingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Controller untuk PBI-15: Penilaian Kepuasan Warga.
 *
 * Kontrak Endpoint (PRD Bagian 9 — PBI-15):
 * - POST /reports/{id}/rating
 *   Aktor: Warga (middleware ['auth', 'role:warga']).
 *   Input: rating (1-5), komentar (opsional).
 * - GET /reports/ratings
 *   Aktor: Admin (middleware ['auth', 'role:admin']).
 *   Query: from, to, page.
 *   Output: rata_rata, jumlah, data[] (laporan_id, rating, komentar, created_at) + pagination.
 */
class RatingController extends Controller
{
    public function __construct(
        private readonly RatingService $ratingService
    ) {}

    /**
     * Simpan penilaian kepuasan warga untuk laporan yang telah berstatus Selesai.
     * Endpoint: POST /reports/{id}/rating
     */
    public function store(StoreRatingRequest $request, int $id): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        try {
            $rating = $this->ratingService->submitRating(
                user: $request->user(),
                reportId: $id,
                rating: (int) $validated['rating'],
                komentar: $validated['komentar'] ?? null,
            );
        } catch (ModelNotFoundException) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Laporan tidak ditemukan.',
                ], 404);
            }

            abort(404, 'Laporan tidak ditemukan.');
        } catch (AuthorizationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                ], 403);
            }

            abort(403, $exception->getMessage());
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                    'errors'  => $exception->errors(),
                ], 422);
            }

            throw $exception;
        } catch (HttpException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                ], $exception->getStatusCode());
            }

            return redirect()
                ->route('reports.show', $id)
                ->with('error', $exception->getMessage());
        }

        $message = 'Terima kasih! Penilaian kepuasan Anda berhasil disimpan.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data'    => $this->ratingService->formatRatingRow($rating),
            ], 201);
        }

        return redirect()
            ->route('reports.show', $id)
            ->with('success', $message);
    }

    /**
     * Tampilkan ringkasan dan daftar penilaian kepuasan warga untuk Admin.
     * Endpoint: GET /reports/ratings
     */
    public function index(RatingFilterRequest $request): JsonResponse|View
    {
        $summary = $this->ratingService->getAdminSummary($request->filters());

        if ($request->expectsJson()) {
            $paginator = $summary['paginator'];

            return response()->json([
                'success'    => true,
                'message'    => $summary['empty_message'] ?? 'Ringkasan penilaian kepuasan warga berhasil diambil.',
                'rata_rata'  => $summary['rata_rata'],
                'jumlah'     => $summary['jumlah'],
                'distribusi' => $summary['distribusi'],
                'filters'    => $summary['filters'],
                'data'       => $summary['data'],
                'meta'       => [
                    'current_page' => $paginator->currentPage(),
                    'per_page'     => $paginator->perPage(),
                    'total'        => $paginator->total(),
                    'last_page'    => $paginator->lastPage(),
                    'from'         => $paginator->firstItem(),
                    'to'           => $paginator->lastItem(),
                    'is_empty'     => $summary['jumlah'] === 0,
                ],
            ]);
        }

        return view('admin.ratings.index', [
            'summary' => $summary,
        ]);
    }
}
