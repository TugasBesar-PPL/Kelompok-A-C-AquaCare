<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\JadwalPemeriksaan;
use App\Models\TitikSumberAir;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class InspectionService
{
    public function getFilteredInspections(Request $request, ?User $user, bool $isPetugasOnly): Collection
    {
        $query = JadwalPemeriksaan::with(['titikAir', 'petugas']);

        if ($isPetugasOnly && $user) {
            $query->where('petugas_id', $user->id);
        } elseif ($request->filled('officer_id')) {
            $query->where('petugas_id', $request->query('officer_id'));
        }

        if ($request->filled('water_point_id')) {
            $query->where('titik_air_id', $request->query('water_point_id'));
        }

        if ($request->filled('status') && $request->query('status') !== 'all') {
            $query->where('status_pemeriksaan', $request->query('status'));
        }

        if ($request->filled('from')) {
            $query->whereDate('tanggal_jadwal', '>=', $request->query('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('tanggal_jadwal', '<=', $request->query('to'));
        }

        return $query->orderBy('tanggal_jadwal', 'asc')->get();
    }

    public function getStatusCounts(?User $user, bool $isPetugasOnly): array
    {
        $query = JadwalPemeriksaan::query();
        if ($isPetugasOnly && $user) {
            $query->where('petugas_id', $user->id);
        }

        $grouped = $query->selectRaw('status_pemeriksaan, COUNT(*) as total')
            ->groupBy('status_pemeriksaan')
            ->pluck('total', 'status_pemeriksaan');

        return [
            'dijadwalkan' => (int) ($grouped['dijadwalkan'] ?? 0),
            'selesai' => (int) ($grouped['selesai'] ?? 0),
            'dibatalkan' => (int) ($grouped['dibatalkan'] ?? 0),
            'all' => (int) $grouped->sum(),
        ];
    }

    public function getSupportData(): array
    {
        return [
            'titikAirList' => TitikSumberAir::orderBy('nama')->get(),
            'petugasAktif' => User::where('role', 'petugas')->where('is_active', true)->orderBy('name')->get(),
            'semuaPetugas' => User::where('role', 'petugas')->orderBy('name')->get(),
        ];
    }

    public function validateScheduleAndOfficer(Carbon $tanggalMulai, int|string $officerId, string $pastMessage): User
    {
        if ($tanggalMulai->isPast()) {
            throw ValidationException::withMessages([
                'tanggal_jadwal' => [$pastMessage],
            ]);
        }

        $officer = User::find($officerId);
        if (! $officer || $officer->role !== 'petugas' || ! $officer->is_active) {
            throw ValidationException::withMessages([
                'officer_id' => ['Petugas yang dipilih sedang nonaktif atau tidak valid. Silakan pilih petugas aktif.'],
            ]);
        }

        return $officer;
    }

    public function detectCollision($officerId, $waterPointId, Carbon $newStart, int $durationMinutes, $excludeId = null): ?array
    {
        $newEnd = $newStart->copy()->addMinutes($durationMinutes);

        $candidates = JadwalPemeriksaan::with(['titikAir', 'petugas'])
            ->where('status_pemeriksaan', 'dijadwalkan')
            ->where(function ($q) use ($officerId, $waterPointId) {
                $q->where('petugas_id', $officerId)
                    ->orWhere('titik_air_id', $waterPointId);
            })
            ->when($excludeId, fn ($q) => $q->where('jadwal_id', '!=', $excludeId))
            ->get();

        foreach ($candidates as $existing) {
            $existingStart = $existing->tanggal_jadwal;
            $existingEnd = $existing->waktu_selesai;

            if ($newStart->lt($existingEnd) && $newEnd->gt($existingStart)) {
                return [
                    'alasan' => $this->buildCollisionReason($existing, $officerId, $waterPointId, $existingStart, $existingEnd),
                    'conflict_schedule' => [
                        'id' => $existing->jadwal_id,
                        'petugas' => $existing->petugas->name,
                        'titik_air' => $existing->titikAir->nama,
                        'mulai' => $existingStart->toIso8601String(),
                        'selesai' => $existingEnd->toIso8601String(),
                        'durasi' => $existing->durasi_menit,
                    ],
                ];
            }
        }

        return null;
    }

    public function createInspection(array $validated, User $officer, ?User $adminUser): JadwalPemeriksaan
    {
        $tanggalMulai = Carbon::parse($validated['tanggal_jadwal']);
        $durasiMenit = (int) $validated['durasi_menit'];

        $jadwal = JadwalPemeriksaan::create([
            'titik_air_id' => $validated['water_point_id'],
            'petugas_id' => $validated['officer_id'],
            'tanggal_jadwal' => $tanggalMulai,
            'durasi_menit' => $durasiMenit,
            'status_pemeriksaan' => 'dijadwalkan',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        AuditLog::createAuditLog(
            $adminUser ? $adminUser->id : 1,
            'Membuat Jadwal Pemeriksaan',
            'jadwal_pemeriksaan',
            $jadwal->jadwal_id,
            "Jadwal pemeriksaan rutin dibuat untuk petugas {$officer->name} di {$jadwal->titikAir->nama} pada {$tanggalMulai->format('d M Y H:i')}."
        );

        return $jadwal;
    }

    public function updateInspection(JadwalPemeriksaan $jadwal, array $validated, ?User $adminUser): JadwalPemeriksaan
    {
        $tanggalMulai = Carbon::parse($validated['tanggal_jadwal']);
        $durasiMenit = (int) $validated['durasi_menit'];

        $jadwal->update([
            'petugas_id' => $validated['officer_id'],
            'tanggal_jadwal' => $tanggalMulai,
            'durasi_menit' => $durasiMenit,
            'catatan' => $validated['catatan'] ?? $jadwal->catatan,
        ]);

        AuditLog::createAuditLog(
            $adminUser ? $adminUser->id : 1,
            'Mengubah Jadwal Pemeriksaan',
            'jadwal_pemeriksaan',
            $jadwal->jadwal_id,
            "Jadwal #{$jadwal->jadwal_id} diubah/dipindahkan ke {$tanggalMulai->format('d M Y H:i')} dengan durasi {$durasiMenit} menit."
        );

        return $jadwal;
    }

    public function updateStatus(JadwalPemeriksaan $jadwal, string $status, ?User $actor): JadwalPemeriksaan
    {
        $jadwal->status_pemeriksaan = $status;
        $jadwal->save();

        AuditLog::createAuditLog(
            $actor ? $actor->id : 1,
            'Pembaruan Status Jadwal Pemeriksaan',
            'jadwal_pemeriksaan',
            $jadwal->jadwal_id,
            "Status jadwal pemeriksaan #{$jadwal->jadwal_id} diubah menjadi '{$status}' oleh {$actor->name}."
        );

        return $jadwal;
    }

    private function buildCollisionReason(
        JadwalPemeriksaan $existing,
        $officerId,
        $waterPointId,
        Carbon $start,
        Carbon $end
    ): string {
        $window = "{$start->format('H:i')} - {$end->format('H:i')} WIB";

        if ($existing->petugas_id == $officerId && $existing->titik_air_id == $waterPointId) {
            return "Jadwal bentrok: Petugas {$existing->petugas->name} dan Titik Air {$existing->titikAir->nama} sudah memiliki jadwal aktif pada jam tersebut ({$window}).";
        }

        if ($existing->petugas_id == $officerId) {
            return "Jadwal bentrok: Petugas {$existing->petugas->name} sudah memiliki jadwal lain di {$existing->titikAir->nama} pada jam {$window}.";
        }

        return "Jadwal bentrok: Titik Air {$existing->titikAir->nama} sudah dijadwalkan diperiksa oleh {$existing->petugas->name} pada jam {$window}.";
    }
}
