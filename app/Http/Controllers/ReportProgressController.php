<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateReportProgressRequest;
use App\Models\AuditLog;
use App\Models\LaporanMasalahAir;
use App\Models\RiwayatPenanganan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReportProgressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reports = LaporanMasalahAir::query()
            ->where('petugas_id', $request->user()->id)
            ->with(['pelapor:id,name', 'titikAir:titik_air_id,nama'])
            ->orderByDesc('tanggal_ditugaskan')
            ->orderByDesc('laporan_id')
            ->get()
            ->map(fn (LaporanMasalahAir $report): array => $this->reportSummary($report));

        return response()->json(['data' => $reports]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $report = $this->assignedReport($request, $id)
            ->load(['pelapor:id,name,email', 'petugas:id,name', 'titikAir:titik_air_id,nama', 'riwayatPenanganan.petugas:id,name']);

        return response()->json([
            'data' => array_merge($this->reportSummary($report), [
                'lokasi' => $report->lokasi,
                'deskripsi' => $report->deskripsi,
                'tanggal_laporan' => $report->tanggal_laporan,
                'tanggal_ditugaskan' => $report->tanggal_ditugaskan,
                'tanggal_selesai' => $report->tanggal_selesai,
                'pelapor' => $report->pelapor,
                'petugas' => $report->petugas,
                'foto_pelapor_url' => route('petugas.reports.photo', $report->laporan_id),
                'riwayat_penanganan' => $report->riwayatPenanganan
                    ->sortByDesc('penanganan_id')
                    ->values()
                    ->map(fn (RiwayatPenanganan $item): array => [
                        'penanganan_id' => $item->penanganan_id,
                        'petugas' => $item->petugas?->name,
                        'tanggal_pembaruan' => $item->tanggal_pembaruan,
                        'status_penanganan' => $item->status_penanganan,
                        'catatan' => $item->catatan,
                        'foto_bukti_url' => $item->foto_bukti
                            ? route('petugas.reports.history-photo', [$report->laporan_id, $item->penanganan_id])
                            : null,
                    ]),
            ]),
        ]);
    }

    public function update(UpdateReportProgressRequest $request, int $id): JsonResponse
    {
        $status = $request->validated('status');

        $photoPath = null;
        if ($request->hasFile('foto_bukti')) {
            try {
                $photoPath = $request->file('foto_bukti')->store('bukti-penanganan', 'local');
            } catch (Throwable $exception) {
                report($exception);

                return response()->json(['message' => 'Foto bukti gagal disimpan. Silakan coba kembali.'], 500);
            }

            if (! is_string($photoPath) || $photoPath === '') {
                return response()->json(['message' => 'Foto bukti gagal disimpan. Silakan coba kembali.'], 500);
            }
        }

        try {
            $result = DB::transaction(function () use ($request, $id, $status, $photoPath): array {
                // Use a locking read and repeat the assignee predicate while holding
                // the row lock, so a stale assignment or status cannot authorize writes.
                $report = LaporanMasalahAir::query()
                    ->where('petugas_id', $request->user()->id)
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($report->status_laporan, ['Ditugaskan', 'Diproses'], true)) {
                    throw ValidationException::withMessages([
                        'status' => ['Laporan yang sudah selesai atau tidak berada dalam penanganan tidak dapat diperbarui.'],
                    ]);
                }

                $history = RiwayatPenanganan::query()->create([
                    'laporan_id' => $report->laporan_id,
                    'petugas_id' => $request->user()->id,
                    'tanggal_pembaruan' => now(),
                    'status_penanganan' => $status,
                    'catatan' => $request->validated('catatan'),
                    'foto_bukti' => $photoPath,
                ]);

                $updatedAt = now();
                $reportUpdates = [
                    'status_laporan' => $status,
                    'updated_at' => $updatedAt,
                ];
                if ($status === 'Selesai') {
                    $reportUpdates['tanggal_selesai'] = $updatedAt;
                }

                // Conditional update also protects engines (including SQLite)
                // where lockForUpdate does not provide row-level locking.
                $updatedRows = LaporanMasalahAir::query()
                    ->whereKey($report->laporan_id)
                    ->where('petugas_id', $request->user()->id)
                    ->whereIn('status_laporan', ['Ditugaskan', 'Diproses'])
                    ->update($reportUpdates);

                if ($updatedRows !== 1) {
                    $stillAssigned = LaporanMasalahAir::query()
                        ->whereKey($report->laporan_id)
                        ->where('petugas_id', $request->user()->id)
                        ->exists();

                    if (! $stillAssigned) {
                        throw (new ModelNotFoundException())->setModel(LaporanMasalahAir::class, [$report->laporan_id]);
                    }

                    throw ValidationException::withMessages([
                        'status' => ['Laporan telah diperbarui oleh proses lain. Muat ulang detail dan coba kembali.'],
                    ]);
                }

                $report->refresh();

                AuditLog::createAuditLog(
                    $request->user()->id,
                    'Pembaruan Progres Laporan',
                    'laporan_masalah_air',
                    $report->kode_laporan ?? $report->laporan_id,
                    "Laporan {$report->kode_laporan} diperbarui menjadi {$status}. Catatan: {$request->validated('catatan')}"
                );

                return ['report' => $report, 'history' => $history];
            });
        } catch (ValidationException $exception) {
            $this->cleanupEvidence($photoPath);

            throw $exception;
        } catch (ModelNotFoundException $exception) {
            $this->cleanupEvidence($photoPath);

            throw $exception;
        } catch (Throwable $exception) {
            $this->cleanupEvidence($photoPath);

            report($exception);

            return response()->json(['message' => 'Pembaruan laporan gagal disimpan. Silakan coba kembali.'], 500);
        }

        /** @var LaporanMasalahAir $report */
        $report = $result['report'];
        /** @var RiwayatPenanganan $history */
        $history = $result['history'];

        return response()->json([
            'message' => 'Progres laporan berhasil diperbarui.',
            'data' => [
                'laporan_id' => $report->laporan_id,
                'status_laporan' => $report->status_laporan,
                'tanggal_selesai' => $report->tanggal_selesai,
                'riwayat_terbaru' => [
                    'penanganan_id' => $history->penanganan_id,
                    'tanggal_pembaruan' => $history->tanggal_pembaruan,
                    'status_penanganan' => $status,
                    'catatan' => $request->validated('catatan'),
                    'foto_bukti_url' => $photoPath
                        ? route('petugas.reports.history-photo', [
                            $report->laporan_id,
                            $history->penanganan_id,
                        ])
                        : null,
                ],
            ],
        ]);
    }

    private function cleanupEvidence(?string $photoPath): void
    {
        if ($photoPath === null) {
            return;
        }

        try {
            if (! Storage::disk('local')->delete($photoPath)) {
                logger()->error('Failed to remove uploaded report evidence after progress transaction failed.', [
                    'photo_path' => $photoPath,
                ]);
            }
        } catch (Throwable $cleanupException) {
            logger()->error('Error while removing uploaded report evidence after progress transaction failed.', [
                'photo_path' => $photoPath,
                'cleanup_exception' => $cleanupException->getMessage(),
            ]);
        }
    }

    public function photo(Request $request, int $id): StreamedResponse
    {
        $report = $this->assignedReport($request, $id);

        return $this->privatePhotoResponse($report->foto_laporan);
    }

    public function historyPhoto(Request $request, int $id, int $penangananId): StreamedResponse
    {
        $report = $this->assignedReport($request, $id);
        $photoPath = RiwayatPenanganan::query()
            ->where('laporan_id', $report->laporan_id)
            ->where('penanganan_id', $penangananId)
            ->value('foto_bukti');

        return $this->privatePhotoResponse($photoPath);
    }

    private function assignedReport(Request $request, int $id): LaporanMasalahAir
    {
        return LaporanMasalahAir::query()
            ->where('petugas_id', $request->user()->id)
            ->whereKey($id)
            ->firstOrFail();
    }

    private function reportSummary(LaporanMasalahAir $report): array
    {
        return [
            'laporan_id' => $report->laporan_id,
            'kode_laporan' => $report->kode_laporan,
            'kategori_masalah' => $report->kategori_masalah,
            'wilayah' => $report->wilayah,
            'status_laporan' => $report->status_laporan,
            'prioritas' => $report->prioritas,
            'tanggal_laporan' => $report->tanggal_laporan,
            'pelapor' => $report->pelapor?->name,
            'titik_air' => $report->titikAir?->nama,
        ];
    }

    private function privatePhotoResponse(?string $path): StreamedResponse
    {
        abort_if(
            ! is_string($path)
                || $path === ''
                || str_contains($path, '..')
                || str_starts_with($path, '/')
                || str_contains($path, '\\'),
            404,
        );

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $mimeType = $disk->mimeType($path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
