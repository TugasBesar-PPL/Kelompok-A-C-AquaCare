<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;

/**
 * Service untuk mencatat log aktivitas sistem.
 *
 * Fungsi internal createAuditLog — bukan endpoint publik.
 * Dipanggil oleh modul: FD-03, PBI-07, PBI-08, PBI-18.
 *
 * CARA PENGGUNAAN oleh PIC modul lain:
 *
 *   use App\Services\AuditLogService;
 *   // atau
 *   use App\Models\AuditLog;
 *
 *   AuditLogService::createAuditLog(
 *       user_id: auth()->id(),
 *       aksi: 'create',
 *       entitas: 'users',
 *       entitas_id: $user->id,
 *       keterangan: 'Membuat akun petugas baru'
 *   );
 */
class AuditLogService
{
    /**
     * Mencatat log aktivitas penting ke database.
     *
     * @param int|null   $user_id    ID pengguna yang melakukan aksi (dari auth()->id())
     * @param string     $aksi       Jenis aksi (create, update, delete, verify, reject, assign, status_change)
     * @param string     $entitas    Nama entitas/tabel yang terdampak (users, reports, water_standards, dll)
     * @param string|int $entitas_id ID record yang terdampak
     * @param string|null $keterangan Catatan tambahan opsional
     *
     * @return AuditLog Record log yang berhasil dibuat
     *
     * @throws \Exception Jika pencatatan gagal
     */
    public static function createAuditLog(
        ?int $user_id,
        string $aksi,
        string $entitas,
        string|int $entitas_id,
        ?string $keterangan = null
    ): AuditLog {
        try {
            return AuditLog::create([
                'user_id' => $user_id,
                'aksi' => $aksi,
                'entitas' => $entitas,
                'entitas_id' => (string) $entitas_id,
                'keterangan' => $keterangan,
                'waktu' => now(),
            ]);
        } catch (\Exception $e) {
            Log::error('Gagal mencatat audit log', [
                'user_id' => $user_id,
                'aksi' => $aksi,
                'entitas' => $entitas,
                'entitas_id' => $entitas_id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
