<?php

use App\Models\LaporanMasalahAir;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeWarga(bool $isActive = true): User
{
    return User::factory()->create([
        'role' => 'warga',
        'is_active' => $isActive,
    ]);
}

function makeReportForRating(User $owner, array $overrides = []): LaporanMasalahAir
{
    return LaporanMasalahAir::query()->create(array_merge([
        'user_id' => $owner->id,
        'titik_air_id' => null,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 01',
        'deskripsi' => 'Air terlihat keruh sejak pagi.',
        'lokasi' => [
            'latitude' => -6.2,
            'longitude' => 106.8,
            'alamat' => 'Jl. Melati No. 1',
        ],
        'foto_laporan' => 'laporan/report.png',
        'tanggal_laporan' => now()->subDay(),
        'status_laporan' => 'Selesai',
        'tanggal_selesai' => now()->subHour(),
    ], $overrides));
}

// ── Pengiriman Rating & Validasi Input Warga (Commit #17) ────────────────

test('warga dapat mengirim rating valid melalui web dan diarahkan kembali dengan pesan sukses', function () {
    $warga = makeWarga();
    $report = makeReportForRating($warga);

    $response = $this->actingAs($warga)->post(route('reports.rating.store', $report->laporan_id), [
        'rating' => 5,
        'komentar' => 'Penanganan sangat cepat dan air kembali jernih.',
    ]);

    $response->assertRedirect(route('reports.show', $report->laporan_id))
        ->assertSessionHas('success', 'Terima kasih! Penilaian kepuasan Anda berhasil disimpan.');

    $this->assertDatabaseHas('ratings', [
        'laporan_id' => $report->laporan_id,
        'user_id' => $warga->id,
        'rating' => 5,
        'komentar' => 'Penanganan sangat cepat dan air kembali jernih.',
    ]);

    $saved = Rating::query()->where('laporan_id', $report->laporan_id)->first();
    expect($saved)->not->toBeNull();
    expect($saved->laporan->laporan_id)->toBe($report->laporan_id);
    expect($saved->user->id)->toBe($warga->id);
});

test('warga dapat mengirim rating valid melalui json dan menerima respon 201', function () {
    $warga = makeWarga();
    $report = makeReportForRating($warga, ['kode_laporan' => 'LP-9001']);

    $response = $this->actingAs($warga)->postJson(route('reports.rating.store', $report->laporan_id), [
        'rating' => 4,
        'komentar' => 'Cukup baik, petugas ramah.',
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.laporan_id', $report->laporan_id)
        ->assertJsonPath('data.kode_laporan', 'LP-9001')
        ->assertJsonPath('data.rating', 4)
        ->assertJsonPath('data.komentar', 'Cukup baik, petugas ramah.')
        ->assertJsonPath('data.warga.id', $warga->id);

    $this->assertDatabaseCount('ratings', 1);
});

test('warga dapat mengirim rating tanpa komentar dan komentar spasi dinormalisasi menjadi null', function () {
    $warga = makeWarga();
    $reportWithoutComment = makeReportForRating($warga);
    $reportBlankComment = makeReportForRating($warga);

    $this->actingAs($warga)
        ->postJson(route('reports.rating.store', $reportWithoutComment->laporan_id), [
            'rating' => 3,
        ])
        ->assertCreated()
        ->assertJsonPath('data.komentar', null);

    $this->actingAs($warga)
        ->postJson(route('reports.rating.store', $reportBlankComment->laporan_id), [
            'rating' => 4,
            'komentar' => '     ',
        ])
        ->assertCreated()
        ->assertJsonPath('data.komentar', null);

    $this->assertDatabaseHas('ratings', [
        'laporan_id' => $reportWithoutComment->laporan_id,
        'komentar' => null,
    ]);
    $this->assertDatabaseHas('ratings', [
        'laporan_id' => $reportBlankComment->laporan_id,
        'komentar' => null,
    ]);
});

test('validasi menolak rating kosong, di luar rentang 1 sampai 5, atau bukan bilangan bulat', function (mixed $invalidRating) {
    $warga = makeWarga();
    $report = makeReportForRating($warga);

    $payload = $invalidRating === '__omit__'
        ? []
        : ['rating' => $invalidRating];

    $this->actingAs($warga)
        ->postJson(route('reports.rating.store', $report->laporan_id), $payload)
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors(['rating']);

    $this->assertDatabaseCount('ratings', 0);
})->with([
    'tanpa field' => '__omit__',
    'null' => null,
    'string kosong' => '',
    'nol' => 0,
    'negatif' => -1,
    'lebih dari lima' => 6,
    'desimal' => 3.5,
    'teks' => 'bagus',
]);

test('validasi menolak komentar melebihi 1000 karakter dan menerima tepat 1000 karakter', function () {
    $warga = makeWarga();
    $report = makeReportForRating($warga);

    $this->actingAs($warga)
        ->postJson(route('reports.rating.store', $report->laporan_id), [
            'rating' => 5,
            'komentar' => str_repeat('a', 1001),
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors(['komentar']);

    $this->actingAs($warga)
        ->postJson(route('reports.rating.store', $report->laporan_id), [
            'rating' => 5,
            'komentar' => str_repeat('b', 1000),
        ])
        ->assertCreated();

    $this->assertDatabaseCount('ratings', 1);
});

test('validasi web mengarahkan kembali dengan error session untuk input rating tidak valid', function () {
    $warga = makeWarga();
    $report = makeReportForRating($warga);
    $detailUrl = route('reports.show', $report->laporan_id);

    $this->actingAs($warga)
        ->from($detailUrl)
        ->post(route('reports.rating.store', $report->laporan_id), [
            'rating' => 9,
        ])
        ->assertRedirect($detailUrl)
        ->assertSessionHasErrors(['rating']);

    $this->assertDatabaseCount('ratings', 0);
});

// ── Aturan Bisnis: Kepemilikan, Status Selesai, Duplikasi, & 404 (Commit #18) ──

test('warga ditolak memberi rating pada laporan milik warga lain', function () {
    $owner = makeWarga();
    $otherWarga = makeWarga();
    $report = makeReportForRating($owner);

    $this->actingAs($otherWarga)
        ->postJson(route('reports.rating.store', $report->laporan_id), [
            'rating' => 5,
            'komentar' => 'Mencoba menilai laporan orang lain.',
        ])
        ->assertForbidden()
        ->assertJsonPath('success', false);

    $this->actingAs($otherWarga)
        ->post(route('reports.rating.store', $report->laporan_id), [
            'rating' => 5,
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('ratings', 0);
});

test('warga ditolak memberi rating pada laporan yang belum berstatus selesai', function (string $status) {
    $warga = makeWarga();
    $report = makeReportForRating($warga, [
        'status_laporan' => $status,
        'tanggal_selesai' => null,
    ]);

    $this->actingAs($warga)
        ->postJson(route('reports.rating.store', $report->laporan_id), [
            'rating' => 4,
            'komentar' => 'Belum selesai.',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors(['rating']);

    $detailUrl = route('reports.show', $report->laporan_id);
    $this->actingAs($warga)
        ->from($detailUrl)
        ->post(route('reports.rating.store', $report->laporan_id), [
            'rating' => 4,
        ])
        ->assertRedirect($detailUrl)
        ->assertSessionHasErrors(['rating']);

    $this->assertDatabaseCount('ratings', 0);
})->with([
    'Menunggu',
    'Ditugaskan',
    'Diproses',
    'Ditolak',
]);

test('warga ditolak memberi rating ganda pada laporan yang sama', function () {
    $warga = makeWarga();
    $report = makeReportForRating($warga);

    $this->actingAs($warga)
        ->postJson(route('reports.rating.store', $report->laporan_id), [
            'rating' => 5,
            'komentar' => 'Penilaian pertama.',
        ])
        ->assertCreated();

    $this->actingAs($warga)
        ->postJson(route('reports.rating.store', $report->laporan_id), [
            'rating' => 2,
            'komentar' => 'Penilaian kedua.',
        ])
        ->assertStatus(409)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Laporan ini sudah pernah dinilai.');

    $this->actingAs($warga)
        ->post(route('reports.rating.store', $report->laporan_id), [
            'rating' => 1,
        ])
        ->assertRedirect(route('reports.show', $report->laporan_id))
        ->assertSessionHas('error', 'Laporan ini sudah pernah dinilai.');

    $this->assertDatabaseCount('ratings', 1);
    $this->assertDatabaseHas('ratings', [
        'laporan_id' => $report->laporan_id,
        'rating' => 5,
        'komentar' => 'Penilaian pertama.',
    ]);
});

test('pengiriman rating untuk laporan yang tidak ditemukan mengembalikan 404', function () {
    $warga = makeWarga();

    $this->actingAs($warga)
        ->postJson(route('reports.rating.store', 999999), [
            'rating' => 5,
        ])
        ->assertNotFound()
        ->assertJsonPath('success', false);

    $this->actingAs($warga)
        ->post(route('reports.rating.store', 999999), [
            'rating' => 5,
        ])
        ->assertNotFound();

    $this->assertDatabaseCount('ratings', 0);
});
