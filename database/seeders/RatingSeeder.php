<?php

namespace Database\Seeders;

use App\Models\LaporanMasalahAir;
use App\Models\Rating;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class RatingSeeder extends Seeder
{
    /**
     * Seed data penilaian kepuasan warga demo secara idempotent
     * untuk laporan yang telah berstatus Selesai.
     */
    public function run(): void
    {
        if (! Schema::hasTable('ratings') || ! Schema::hasTable('laporan_masalah_air')) {
            return;
        }

        $samples = [
            'LP-0117' => [
                'rating'     => 5,
                'komentar'   => 'Penanganan kebocoran pipa sangat cepat dan rapi. Aliran air di RW 04 kembali normal pada hari yang sama.',
                'created_at' => Carbon::parse('2026-10-12 18:20:00'),
            ],
            'LP-0109' => [
                'rating'     => 4,
                'komentar'   => 'Air sudah kembali jernih setelah petugas melakukan flushing kran hidran. Terima kasih atas responsnya.',
                'created_at' => Carbon::parse('2026-10-08 16:10:00'),
            ],
        ];

        $reports = LaporanMasalahAir::query()
            ->whereIn('kode_laporan', array_keys($samples))
            ->where('status_laporan', 'Selesai')
            ->get()
            ->keyBy('kode_laporan');

        foreach ($samples as $kodeLaporan => $payload) {
            /** @var LaporanMasalahAir|null $report */
            $report = $reports->get($kodeLaporan);
            if (! $report) {
                continue;
            }

            $rating = Rating::query()->firstOrCreate(
                ['laporan_id' => $report->laporan_id],
                [
                    'user_id'  => $report->user_id,
                    'rating'   => $payload['rating'],
                    'komentar' => $payload['komentar'],
                ]
            );

            if ($rating->wasRecentlyCreated) {
                $rating->created_at = $payload['created_at'];
                $rating->updated_at = $payload['created_at'];
                $rating->saveQuietly();
            }
        }
    }
}
