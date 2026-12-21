<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rating extends Model
{
    use HasFactory;

    protected $table = 'ratings';

    protected $fillable = [
        'laporan_id',
        'user_id',
        'rating',
        'komentar',
    ];

    protected function casts(): array
    {
        return [
            'laporan_id' => 'integer',
            'user_id' => 'integer',
            'rating' => 'integer',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanMasalahAir::class, 'laporan_id', 'laporan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
