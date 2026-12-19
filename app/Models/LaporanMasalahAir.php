<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Model;

class LaporanMasalahAir extends Model
{
    use HasFactory;

    protected $table = 'laporan_masalah_air';

    protected $primaryKey = 'laporan_id';

    protected $fillable = [
        'kode_laporan',
        'user_id',
        'titik_air_id',
        'kategori_masalah',
        'wilayah',
        'lokasi',
        'latitude',
        'longitude',
        'deskripsi',
        'foto_laporan',
        'tanggal_laporan',
        'status_laporan',
        'prioritas',
        'admin_verifikator_id',
        'petugas_id',
        'catatan_verifikasi',
        'tanggal_ditugaskan',
        'tanggal_selesai',
        'batas_waktu_sla',
        'status_sla',
        'skor_urgensi',
        'alasan_eskalasi',
        'parent_laporan_id',
        'is_duplikat',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $report): void {
            $report->tanggal_laporan ??= now();

            if (blank($report->kode_laporan)) {
                $nextId = (int) (static::query()->max('laporan_id') ?? 0) + 1;
                do {
                    $code = 'LP-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
                    $nextId++;
                } while (static::query()->where('kode_laporan', $code)->exists());

                $report->kode_laporan = $code;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'lokasi' => 'array',
            'tanggal_laporan' => 'datetime',
            'tanggal_ditugaskan' => 'datetime',
            'tanggal_selesai' => 'datetime',
            'batas_waktu_sla' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'skor_urgensi' => 'integer',
            'is_duplikat' => 'boolean',
        ];
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_laporan_id', 'laporan_id');
    }

    public function duplicates()
    {
        return $this->hasMany(self::class, 'parent_laporan_id', 'laporan_id');
    }

    /**
     * Return a readable location for HTML while preserving the original value
     * in storage and the structured location cast used by report details.
     */
    public function getLokasiTeksAttribute(): string
    {
        $value = $this->attributes['lokasi'] ?? null;

        if (is_string($value)) {
            if (trim($value) === '') {
                return '-';
            }

            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $value = $decoded;
            }
        }

        if (is_string($value)) {
            return trim($value) !== '' ? trim($value) : '-';
        }

        if (! is_array($value) || $value === []) {
            return '-';
        }

        foreach (['alamat', 'address', 'alamat_lengkap', 'formatted_address'] as $key) {
            if (isset($value[$key]) && is_scalar($value[$key]) && trim((string) $value[$key]) !== '') {
                return trim((string) $value[$key]);
            }
        }

        $parts = [];
        foreach ($value as $key => $part) {
            if (in_array(strtolower((string) $key), ['latitude', 'longitude', 'lat', 'lng', 'long'], true)) {
                continue;
            }

            if (is_scalar($part) && trim((string) $part) !== '') {
                $label = is_string($key) ? ucfirst(str_replace(['_', '-'], ' ', $key)).': ' : '';
                $parts[] = $label.trim((string) $part);
            } elseif (is_array($part)) {
                $nested = implode(', ', array_filter(array_map(
                    static fn ($item): string => is_scalar($item) ? trim((string) $item) : '',
                    $part,
                )));
                if ($nested !== '') {
                    $parts[] = $nested;
                }
            }
        }

        return $parts !== [] ? implode(', ', $parts) : '-';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function pelapor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function titikAir()
    {
        return $this->belongsTo(TitikSumberAir::class, 'titik_air_id', 'titik_air_id');
    }

    public function adminVerifikator()
    {
        return $this->belongsTo(User::class, 'admin_verifikator_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function riwayatPenanganan()
    {
        return $this->hasMany(RiwayatPenanganan::class, 'laporan_id', 'laporan_id');
    }

    public function rating(): HasOne
    {
        return $this->hasOne(Rating::class, 'laporan_id', 'laporan_id');
    }

    public function scopeMenunggu($query)
    {
        return $query->where('status_laporan', 'Menunggu');
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status_laporan) {
            'Menunggu' => 'bg-amber-100 text-amber-800 border-amber-200',
            'Ditugaskan' => 'bg-blue-100 text-blue-800 border-blue-200',
            'Diproses' => 'bg-cyan-100 text-cyan-800 border-cyan-200',
            'Selesai' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'Ditolak' => 'bg-rose-100 text-rose-800 border-rose-200',
            default => 'bg-gray-100 text-gray-800 border-gray-200',
        };
    }

    public function getPrioritasColorAttribute(): string
    {
        return match ($this->prioritas) {
            'Tinggi' => 'bg-red-100 text-red-700 border-red-200',
            'Sedang' => 'bg-orange-100 text-orange-700 border-orange-200',
            'Rendah' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
            default => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    }
}
