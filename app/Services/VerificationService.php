<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LaporanMasalahAir;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VerificationService
{
    public function extractFilters(Request $request, string $defaultStatus): array
    {
        $allowedStatuses = ['all', 'Menunggu', 'Ditugaskan', 'Diproses', 'Selesai', 'Ditolak'];
        $status = (string) $request->query('status', $defaultStatus);
        if (! in_array($status, $allowedStatuses, true)) {
            $status = $defaultStatus;
        }

        $allowedPriorities = ['all', 'Tinggi', 'Sedang', 'Rendah'];
        $rawPriority = (string) $request->query('prioritas', 'all');
        $normalizedPriority = $rawPriority === 'all' ? 'all' : ucfirst(strtolower($rawPriority));
        if (! in_array($normalizedPriority, $allowedPriorities, true)) {
            $normalizedPriority = 'all';
        }

        return [
            'status' => $status,
            'kategori' => (string) $request->query('kategori', 'all'),
            'prioritas' => $normalizedPriority,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'q' => trim((string) $request->query('q', '')),
        ];
    }

    public function getFilteredReports(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = LaporanMasalahAir::with(['pelapor', 'titikAir', 'petugas', 'adminVerifikator']);

        if ($filters['status'] !== 'all') {
            $query->where('status_laporan', $filters['status']);
        }

        if ($filters['kategori'] !== '' && $filters['kategori'] !== 'all') {
            $query->where('kategori_masalah', $filters['kategori']);
        }

        if ($filters['prioritas'] !== 'all') {
            $query->where('prioritas', $filters['prioritas']);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('tanggal_laporan', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('tanggal_laporan', '<=', $filters['to']);
        }

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($q) use ($search) {
                $q->where('kode_laporan', 'like', "%{$search}%")
                    ->orWhere('kategori_masalah', 'like', "%{$search}%")
                    ->orWhere('wilayah', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhereHas('pelapor', function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%");
                    });
            });
        }

        return $query->orderBy('tanggal_laporan', 'desc')->paginate($perPage)->withQueryString();
    }

    public function getStatusCounts(): array
    {
        $grouped = LaporanMasalahAir::selectRaw('status_laporan, COUNT(*) as total')
            ->groupBy('status_laporan')
            ->pluck('total', 'status_laporan');

        return [
            'Menunggu' => (int) ($grouped['Menunggu'] ?? 0),
            'Ditugaskan' => (int) ($grouped['Ditugaskan'] ?? 0),
            'Diproses' => (int) ($grouped['Diproses'] ?? 0),
            'Selesai' => (int) ($grouped['Selesai'] ?? 0),
            'Ditolak' => (int) ($grouped['Ditolak'] ?? 0),
            'all' => (int) $grouped->sum(),
        ];
    }

    public function getOfficerSupportData(): array
    {
        return [
            'petugasAktif' => User::where('role', 'petugas')->where('is_active', true)->orderBy('name')->get(),
            'semuaPetugas' => User::where('role', 'petugas')->orderBy('name')->get(),
        ];
    }

    public function verifyReport(LaporanMasalahAir $report, array $validated, int $adminId): string
    {
        if ($validated['keputusan'] === 'diterima') {
            $officer = User::find($validated['officer_id']);
            if (! $officer || $officer->role !== 'petugas' || ! $officer->is_active) {
                throw ValidationException::withMessages([
                    'officer_id' => ['Petugas yang dipilih sedang nonaktif atau tidak valid. Pilih petugas dengan status aktif.'],
                ]);
            }

            $prioritas = $validated['prioritas'] ?? 'Sedang';
            $report->status_laporan = 'Ditugaskan';
            $report->prioritas = $prioritas;
            $report->admin_verifikator_id = $adminId;
            $report->petugas_id = $officer->id;
            $report->catatan_verifikasi = $validated['catatan_verifikasi'] ?? $validated['catatan'] ?? null;
            $report->tanggal_ditugaskan = now();
            $report->save();

            AuditLog::createAuditLog(
                $adminId,
                'Verifikasi Laporan Diterima',
                'laporan_masalah_air',
                $report->kode_laporan,
                "Laporan {$report->kode_laporan} diverifikasi dan ditugaskan kepada {$officer->name} dengan prioritas {$prioritas}."
            );

            return "Laporan {$report->kode_laporan} berhasil diterima dan ditugaskan ke {$officer->name}.";
        }

        $report->status_laporan = 'Ditolak';
        $report->prioritas = null;
        $report->admin_verifikator_id = $adminId;
        $report->petugas_id = null;
        $report->catatan_verifikasi = $validated['alasan_penolakan'];
        $report->save();

        AuditLog::createAuditLog(
            $adminId,
            'Verifikasi Laporan Ditolak',
            'laporan_masalah_air',
            $report->kode_laporan,
            "Laporan {$report->kode_laporan} ditolak. Alasan: {$validated['alasan_penolakan']}"
        );

        return "Laporan {$report->kode_laporan} telah ditolak. Alasan penolakan telah tercatat.";
    }

    public function updatePriority(LaporanMasalahAir $report, string $priority, int $adminId): string
    {
        if (! in_array($report->status_laporan, ['Ditugaskan', 'Diproses'], true)) {
            throw ValidationException::withMessages([
                'prioritas' => ['Prioritas hanya dapat diberikan pada laporan yang sudah diterima dan belum selesai.'],
            ]);
        }

        $normalizedPriority = ucfirst(strtolower($priority));
        $oldPriority = $report->prioritas ?? 'Belum diatur';

        $report->prioritas = $normalizedPriority;
        $report->save();

        AuditLog::createAuditLog(
            $adminId,
            'Ubah Prioritas Laporan',
            'laporan_masalah_air',
            $report->kode_laporan,
            "Prioritas laporan {$report->kode_laporan} diubah dari {$oldPriority} menjadi {$normalizedPriority}."
        );

        return "Prioritas laporan {$report->kode_laporan} berhasil diperbarui menjadi {$normalizedPriority}.";
    }
}
