<?php

namespace App\Models;

use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_logs';
    protected $primaryKey = 'log_id';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'aksi',
        'entitas',
        'entitas_id',
        'keterangan',
        'waktu',
    ];

    protected $casts = [
        'waktu' => 'datetime',
    ];

    /**
     * Getter untuk compatibility: $log->id merujuk ke $log->log_id
     */
    public function getIdAttribute()
    {
        return $this->attributes['log_id'] ?? null;
    }

    /**
     * Relasi ke model User (pelaku aktivitas)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Helper to create audit log as specified in PBI-17 & PBI-07
     */
    public static function createAuditLog($userId, string $aksi, string $entitas, string|int $entitasId, ?string $keterangan = null): self
    {
        return AuditLogService::createAuditLog(
            user_id: $userId,
            aksi: $aksi,
            entitas: $entitas,
            entitas_id: $entitasId,
            keterangan: $keterangan
        );
    }
}
