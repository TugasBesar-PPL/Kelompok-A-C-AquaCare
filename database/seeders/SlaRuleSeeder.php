<?php

namespace Database\Seeders;

use App\Models\SlaRule;
use Illuminate\Database\Seeder;

class SlaRuleSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['prioritas' => 'tinggi', 'durasi_jam' => 6, 'persentase_peringatan' => 80],
            ['prioritas' => 'sedang', 'durasi_jam' => 24, 'persentase_peringatan' => 80],
            ['prioritas' => 'rendah', 'durasi_jam' => 72, 'persentase_peringatan' => 80],
        ];

        foreach ($defaults as $rule) {
            SlaRule::updateOrCreate(
                ['prioritas' => $rule['prioritas']],
                [
                    'durasi_jam' => $rule['durasi_jam'],
                    'persentase_peringatan' => $rule['persentase_peringatan'],
                ]
            );
        }
    }
}
