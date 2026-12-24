<?php

use App\Models\Pengumuman;
use App\Models\TitikSumberAir;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('water point API clamps per_page to the supported range', function () {
    for ($index = 1; $index <= 55; $index++) {
        TitikSumberAir::query()->create([
            'kode_titik' => sprintf('PG-%03d', $index),
            'nama' => "Titik Pagination {$index}",
            'jenis' => 'Sumur Bor',
            'alamat' => "Alamat {$index}",
            'wilayah' => 'RW 01',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'status_terkini' => 'Layak',
        ]);
    }

    $cases = [
        'default' => [[], 10],
        'normal' => [['per_page' => 3], 3],
        'zero' => [['per_page' => 0], 1],
        'negative' => [['per_page' => -4], 1],
        'text' => [['per_page' => 'invalid'], 1],
        'over maximum' => [['per_page' => 75], 50],
    ];

    foreach ($cases as $query => [$parameters, $expectedCount]) {
        $response = $this->getJson('/api/water-points?' . http_build_query($parameters));

        $response->assertOk()
            ->assertJsonCount($expectedCount, 'data');
    }
});

test('announcement API clamps per_page to the supported range', function () {
    $adminId = App\Models\User::factory()->admin()->create(['is_active' => true])->id;

    for ($index = 1; $index <= 55; $index++) {
        Pengumuman::query()->create([
            'admin_id' => $adminId,
            'judul' => "Pengumuman Pagination {$index}",
            'isi' => "Isi pengumuman {$index}.",
            'kategori' => 'edukasi',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now()->subMinutes($index),
        ]);
    }

    $cases = [
        'default' => [[], 10],
        'normal' => [['per_page' => 3], 3],
        'zero' => [['per_page' => 0], 1],
        'negative' => [['per_page' => -4], 1],
        'text' => [['per_page' => 'invalid'], 1],
        'over maximum' => [['per_page' => 75], 50],
    ];

    foreach ($cases as [$parameters, $expectedCount]) {
        $response = $this->getJson('/api/announcements?' . http_build_query($parameters));

        $response->assertOk()
            ->assertJsonCount($expectedCount, 'data');
    }
});
