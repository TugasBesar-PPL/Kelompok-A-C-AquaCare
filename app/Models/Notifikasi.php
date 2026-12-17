<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use HasFactory;

    protected $table = 'notifikasi';

    protected $fillable = [
        'titik_air_id',
        'pengukuran_id',
        'status',
        'pesan',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    /**
     * Titik sumber air terkait notifikasi peringatan.
     */
    public function titikAir(): BelongsTo
    {
        return $this->belongsTo(TitikSumberAir::class, 'titik_air_id', 'titik_air_id');
    }

    /**
     * Pengukuran kualitas air pemicu notifikasi.
     */
    public function pengukuran(): BelongsTo
    {
        return $this->belongsTo(PengukuranKualitasAir::class, 'pengukuran_id', 'pengukuran_id');
    }

    /**
     * Filter notifikasi yang belum dibaca.
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }

    /**
     * Filter notifikasi yang sudah dibaca.
     */
    public function scopeRead(Builder $query): Builder
    {
        return $query->where('is_read', true);
    }

    /**
     * Filter dinamis berdasarkan status baca (query is_read).
     */
    public function scopeFilterReadStatus(Builder $query, mixed $isRead): Builder
    {
        if ($isRead === null || $isRead === '') {
            return $query;
        }

        $parsed = filter_var($isRead, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsed === null) {
            return $query;
        }

        return $query->where('is_read', $parsed);
    }

    /**
     * Tandai notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(): self
    {
        if (! $this->is_read) {
            $this->forceFill([
                'is_read' => true,
                'read_at' => now(),
            ])->save();
        }

        return $this;
    }
}
