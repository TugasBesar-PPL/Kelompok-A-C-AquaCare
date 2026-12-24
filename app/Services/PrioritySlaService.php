<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LaporanMasalahAir;
use App\Models\SlaRule;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrioritySlaService
{
    public function ensureDefaultRules(): void
    {
        $defaults = [
            ['prioritas' => 'tinggi', 'durasi_jam' => 6, 'persentase_peringatan' => 80],
            ['prioritas' => 'sedang', 'durasi_jam' => 24, 'persentase_peringatan' => 80],
            ['prioritas' => 'rendah', 'durasi_jam' => 72, 'persentase_peringatan' => 80],
        ];

        foreach ($defaults as $rule) {
            SlaRule::firstOrCreate(
                ['prioritas' => $rule['prioritas']],
                [
                    'durasi_jam' => $rule['durasi_jam'],
                    'persentase_peringatan' => $rule['persentase_peringatan'],
                ]
            );
        }
    }

    public function getRules(): Collection
    {
        $this->ensureDefaultRules();

        return SlaRule::all()->keyBy('prioritas');
    }

    public function updateRule(string $prioritas, int $durasiJam, int $persentasePeringatan, int $adminId): SlaRule
    {
        return DB::transaction(function () use ($prioritas, $durasiJam, $persentasePeringatan, $adminId): SlaRule {
            $this->ensureDefaultRules();
            $key = strtolower($prioritas);
            $rule = SlaRule::where('prioritas', $key)->firstOrFail();

            $oldDurasi = $rule->durasi_jam;
            $rule->update([
                'durasi_jam' => $durasiJam,
                'persentase_peringatan' => $persentasePeringatan,
            ]);

            AuditLog::createAuditLog(
                $adminId,
                'Ubah Aturan SLA',
                'sla_rules',
                $rule->prioritas,
                "Aturan SLA prioritas {$rule->prioritas} diubah dari {$oldDurasi} jam menjadi {$durasiJam} jam (peringatan {$persentasePeringatan}%)."
            );

            return $rule;
        });
    }

    public function syncActiveReportsSla(): void
    {
        $rules = $this->getRules();
        $activeReports = LaporanMasalahAir::with(['titikAir', 'duplicates'])
            ->whereIn('status_laporan', ['Ditugaskan', 'Diproses'])
            ->where('is_duplikat', false)
            ->get();

        foreach ($activeReports as $report) {
            $changed = false;
            $prioKey = strtolower($report->prioritas ?? 'sedang');
            $rule = $rules->get($prioKey) ?? $rules->get('sedang');

            if (! $report->batas_waktu_sla && $rule) {
                $baseTime = $report->tanggal_ditugaskan ?? $report->tanggal_laporan ?? now();
                $report->batas_waktu_sla = Carbon::parse($baseTime)->addHours($rule->durasi_jam);
                $changed = true;
            }

            $newStatusSla = $this->computeSlaStatus($report, $rule);
            if ($report->status_sla !== $newStatusSla) {
                $report->status_sla = $newStatusSla;
                $changed = true;
            }

            $newScore = $this->computeUrgencyScore($report);
            if ($report->skor_urgensi !== $newScore) {
                $report->skor_urgensi = $newScore;
                $changed = true;
            }

            if ($changed) {
                $report->save();
            }
        }
    }

    public function computeSlaStatus(LaporanMasalahAir $report, ?SlaRule $rule): string
    {
        if (! $report->batas_waktu_sla || ! $rule) {
            return 'aman';
        }

        $now = now();
        $deadline = Carbon::parse($report->batas_waktu_sla);

        if ($now->gte($deadline)) {
            return 'terlambat';
        }

        $totalMinutes = max(1, $rule->durasi_jam * 60);
        $start = $deadline->copy()->subHours($rule->durasi_jam);
        $elapsedMinutes = max(0, $start->diffInMinutes($now, false));
        $warningThreshold = ($rule->persentase_peringatan / 100) * $totalMinutes;

        return $elapsedMinutes >= $warningThreshold ? 'mendekati' : 'aman';
    }

    public function computeUrgencyScore(LaporanMasalahAir $report): int
    {
        $categoryWeights = [
            'Aliran mati' => 45,
            'Pipa bocor' => 40,
            'Air berbau' => 30,
            'Air keruh' => 25,
            'Lainnya' => 15,
        ];

        $score = $categoryWeights[$report->kategori_masalah] ?? 20;

        $similarCount = LaporanMasalahAir::where('wilayah', $report->wilayah)
            ->where('kategori_masalah', $report->kategori_masalah)
            ->whereNotIn('status_laporan', ['Selesai', 'Ditolak'])
            ->where('laporan_id', '!=', $report->laporan_id)
            ->count();

        $score += min(30, $similarCount * 10);

        if ($report->titikAir && $report->titikAir->status_terkini === 'Tidak Layak') {
            $score += 35;
        } elseif ($report->titikAir && $report->titikAir->status_terkini === 'Waspada') {
            $score += 15;
        }

        $score += ($report->duplicates()->count() * 10);

        return min(100, $score);
    }

    public function updatePriorityWithReason(LaporanMasalahAir $report, string $priority, string $reason, int $adminId): LaporanMasalahAir
    {
        return DB::transaction(function () use ($report, $priority, $reason, $adminId): LaporanMasalahAir {
            if (! in_array($report->status_laporan, ['Ditugaskan', 'Diproses'], true)) {
                throw ValidationException::withMessages([
                    'prioritas' => ['Prioritas hanya dapat diubah pada laporan berstatus Ditugaskan atau Diproses.'],
                ]);
            }

            $normalized = ucfirst(strtolower($priority));
            $oldPriority = $report->prioritas ?? 'Belum diatur';
            $rules = $this->getRules();
            $rule = $rules->get(strtolower($normalized));

            $report->prioritas = $normalized;
            if ($rule) {
                $baseTime = $report->tanggal_ditugaskan ?? $report->tanggal_laporan ?? now();
                $report->batas_waktu_sla = Carbon::parse($baseTime)->addHours($rule->durasi_jam);
                $report->status_sla = $this->computeSlaStatus($report, $rule);
            }
            $report->skor_urgensi = $this->computeUrgencyScore($report);
            $report->save();

            AuditLog::createAuditLog(
                $adminId,
                'Ubah Prioritas Laporan',
                'laporan_masalah_air',
                $report->kode_laporan,
                "Prioritas {$report->kode_laporan} diubah dari {$oldPriority} ke {$normalized}. Alasan: {$reason}"
            );

            return $report;
        });
    }

    public function runAutoEscalation(int $adminId): int
    {
        return DB::transaction(function () use ($adminId): int {
            $this->syncActiveReportsSla();
            $rules = $this->getRules();

            $overdueReports = LaporanMasalahAir::whereIn('status_laporan', ['Ditugaskan', 'Diproses'])
                ->where('is_duplikat', false)
                ->where('status_sla', 'terlambat')
                ->whereIn('prioritas', ['Rendah', 'Sedang'])
                ->get();

            $escalatedCount = 0;

            foreach ($overdueReports as $report) {
                $oldPriority = $report->prioritas;
                $newPriority = $oldPriority === 'Rendah' ? 'Sedang' : 'Tinggi';
                $rule = $rules->get(strtolower($newPriority));

                $report->prioritas = $newPriority;
                $report->alasan_eskalasi = "Eskalasi otomatis: melewati batas waktu SLA pada prioritas {$oldPriority}.";
                if ($rule) {
                    $report->batas_waktu_sla = now()->addHours($rule->durasi_jam);
                    $report->status_sla = 'aman';
                }
                $report->save();

                AuditLog::createAuditLog(
                    $adminId,
                    'Eskalasi Otomatis SLA',
                    'laporan_masalah_air',
                    $report->kode_laporan,
                    "Laporan {$report->kode_laporan} dieskalasi otomatis dari {$oldPriority} ke {$newPriority} karena melewati batas waktu SLA."
                );

                $escalatedCount++;
            }

            return $escalatedCount;
        });
    }

    public function detectDuplicateGroups(): Collection
    {
        $candidates = LaporanMasalahAir::with(['pelapor', 'titikAir'])
            ->whereNotIn('status_laporan', ['Selesai', 'Ditolak'])
            ->where('is_duplikat', false)
            ->orderBy('tanggal_laporan', 'asc')
            ->get();

        return $candidates
            ->groupBy(fn (LaporanMasalahAir $item) => $item->wilayah . '||' . $item->kategori_masalah)
            ->filter(fn (Collection $group) => $group->count() >= 2)
            ->values();
    }

    public function mergeDuplicates(int $parentId, array $duplicateIds, int $adminId): int
    {
        $parent = LaporanMasalahAir::where('laporan_id', $parentId)
            ->where('is_duplikat', false)
            ->firstOrFail();

        $mergedCount = 0;

        DB::transaction(function () use ($parent, $duplicateIds, $adminId, &$mergedCount) {
            $targets = LaporanMasalahAir::whereIn('laporan_id', $duplicateIds)
                ->where('laporan_id', '!=', $parent->laporan_id)
                ->where('is_duplikat', false)
                ->get();

            foreach ($targets as $dup) {
                $dup->parent_laporan_id = $parent->laporan_id;
                $dup->is_duplikat = true;
                $dup->save();
                $mergedCount++;
            }

            if ($mergedCount > 0) {
                $parent->skor_urgensi = $this->computeUrgencyScore($parent);
                $parent->save();

                AuditLog::createAuditLog(
                    $adminId,
                    'Penggabungan Laporan Duplikat',
                    'laporan_masalah_air',
                    $parent->kode_laporan,
                    "{$mergedCount} laporan duplikat digabungkan ke laporan induk {$parent->kode_laporan}."
                );
            }
        });

        return $mergedCount;
    }

    public function getFilteredReports(array $filters)
    {
        $this->syncActiveReportsSla();

        $query = LaporanMasalahAir::with(['pelapor', 'titikAir', 'petugas'])
            ->withCount('duplicates')
            ->whereIn('status_laporan', ['Ditugaskan', 'Diproses'])
            ->where('is_duplikat', false);

        if (! empty($filters['status_sla']) && $filters['status_sla'] !== 'all') {
            $query->where('status_sla', strtolower($filters['status_sla']));
        }

        if (! empty($filters['prioritas']) && $filters['prioritas'] !== 'all') {
            $query->where('prioritas', ucfirst(strtolower($filters['prioritas'])));
        }

        if (! empty($filters['kategori']) && $filters['kategori'] !== 'all') {
            $query->where('kategori_masalah', $filters['kategori']);
        }

        if (! empty($filters['wilayah']) && $filters['wilayah'] !== 'all') {
            $query->where('wilayah', $filters['wilayah']);
        }

        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $query->where(function ($q) use ($search) {
                $q->where('kode_laporan', 'like', "%{$search}%")
                    ->orWhere('kategori_masalah', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%")
                    ->orWhere('wilayah', 'like', "%{$search}%")
                    ->orWhereHas('pelapor', fn ($sub) => $sub->where('name', 'like', "%{$search}%"));
            });
        }

        return $query
            ->orderByRaw("CASE status_sla WHEN 'terlambat' THEN 1 WHEN 'mendekati' THEN 2 WHEN 'aman' THEN 3 ELSE 4 END ASC")
            ->orderBy('skor_urgensi', 'desc')
            ->orderBy('tanggal_laporan', 'asc')
            ->paginate(15)
            ->withQueryString();
    }

    public function getSummaryCounts(): array
    {
        $base = LaporanMasalahAir::whereIn('status_laporan', ['Ditugaskan', 'Diproses'])
            ->where('is_duplikat', false);

        return [
            'terlambat' => (clone $base)->where('status_sla', 'terlambat')->count(),
            'mendekati' => (clone $base)->where('status_sla', 'mendekati')->count(),
            'aman' => (clone $base)->where('status_sla', 'aman')->count(),
            'duplikat_groups' => $this->detectDuplicateGroups()->count(),
        ];
    }
}
