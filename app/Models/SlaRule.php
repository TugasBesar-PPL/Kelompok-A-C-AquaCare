<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlaRule extends Model
{
    protected $table = 'sla_rules';

    protected $fillable = [
        'prioritas',
        'durasi_jam',
        'persentase_peringatan',
    ];

    protected $casts = [
        'durasi_jam' => 'integer',
        'persentase_peringatan' => 'integer',
    ];
}
