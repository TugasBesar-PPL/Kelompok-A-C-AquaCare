<?php

use App\Models\LaporanMasalahAir;
use App\Models\Rating;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeWarga(bool $isActive = true): User
{
    return User::factory()->create([
        'role' => 'warga',
        'is_active' => $isActive,
    ]);
}

function makeAdmin(bool $isActive = true): User
{
    return User::factory()->create([
        'role' => 'admin',
        'is_active' => $isActive,
    ]);
}

function makePetugas(bool $isActive = true): User
{
    return User::factory()->create([
        'role' => 'petugas',
        'is_active' => $isActive,
    ]);
}

function makeRatingRecord(User $warga, int $rating, ?string $komentar, string $createdAt, array $reportOverrides = []): Rating
{
    $report = makeReportForRating($warga, $reportOverrides);
    $record = Rating::query()->create([
        'laporan_id' => $report->laporan_id,
        'user_id' => $warga->id,
        'rating' => $rating,
        'komentar' => $komentar,
    ]);

    $timestamp = Carbon::parse($createdAt);
    $record->created_at = $timestamp;
    $record->updated_at = $timestamp;
    $record->saveQuietly();

    return $record->fresh(['laporan', 'user']);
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

// ── Ringkasan Admin, Filter Periode, Pagination, & Empty State (Commit #19) ──

test('admin menerima ringkasan rata-rata, jumlah, distribusi bintang, dan daftar rating melalui json dan web', function () {
    $admin = makeAdmin();
    $warga1 = makeWarga();
    $warga2 = makeWarga();

    $r1 = makeRatingRecord($warga1, 5, 'Pelayanan sangat memuaskan.', '2026-12-10 09:00:00', ['kode_laporan' => 'LP-8001']);
    $r2 = makeRatingRecord($warga2, 4, 'Cukup cepat ditangani.', '2026-12-12 14:30:00', ['kode_laporan' => 'LP-8002']);
    $r3 = makeRatingRecord($warga1, 3, null, '2026-12-14 16:45:00', ['kode_laporan' => 'LP-8003']);

    $jsonResponse = $this->actingAs($admin)->getJson(route('reports.ratings.index'));

    $jsonResponse->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('rata_rata', 4)
        ->assertJsonPath('jumlah', 3)
        ->assertJsonPath('distribusi.5', 1)
        ->assertJsonPath('distribusi.4', 1)
        ->assertJsonPath('distribusi.3', 1)
        ->assertJsonPath('distribusi.2', 0)
        ->assertJsonPath('distribusi.1', 0)
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.is_empty', false)
        ->assertJsonCount(3, 'data')
        // Terurut dari terbaru: r3, r2, r1
        ->assertJsonPath('data.0.laporan_id', $r3->laporan_id)
        ->assertJsonPath('data.1.laporan_id', $r2->laporan_id)
        ->assertJsonPath('data.2.laporan_id', $r1->laporan_id);

    $this->actingAs($admin)
        ->get(route('reports.ratings.index'))
        ->assertOk()
        ->assertSee('Penilaian Kepuasan Warga')
        ->assertSee('4.00')
        ->assertSee('LP-8001')
        ->assertSee('LP-8002')
        ->assertSee('LP-8003')
        ->assertSee('Pelayanan sangat memuaskan.');
});

test('filter periode from dan to menyaring penilaian secara inklusif dan menghitung ulang rata-rata', function () {
    $admin = makeAdmin();
    $warga = makeWarga();

    makeRatingRecord($warga, 2, 'Di luar awal periode', '2026-12-01 23:59:59', ['kode_laporan' => 'LP-8101']);
    makeRatingRecord($warga, 5, 'Awal periode inklusif', '2026-12-05 00:00:00', ['kode_laporan' => 'LP-8102']);
    makeRatingRecord($warga, 4, 'Akhir periode inklusif', '2026-12-10 23:59:59', ['kode_laporan' => 'LP-8103']);
    makeRatingRecord($warga, 1, 'Di luar akhir periode', '2026-12-11 00:00:00', ['kode_laporan' => 'LP-8104']);

    $this->actingAs($admin)
        ->getJson(route('reports.ratings.index', [
            'from' => '2026-12-05',
            'to' => '2026-12-10',
        ]))
        ->assertOk()
        ->assertJsonPath('jumlah', 2)
        ->assertJsonPath('rata_rata', 4.5)
        ->assertJsonPath('distribusi.5', 1)
        ->assertJsonPath('distribusi.4', 1)
        ->assertJsonPath('distribusi.2', 0)
        ->assertJsonPath('distribusi.1', 0)
        ->assertJsonPath('filters.from', '2026-12-05')
        ->assertJsonPath('filters.to', '2026-12-10')
        ->assertJsonCount(2, 'data');

    $this->actingAs($admin)
        ->get(route('reports.ratings.index', [
            'from' => '2026-12-05',
            'to' => '2026-12-10',
        ]))
        ->assertOk()
        ->assertSee('Filter aktif')
        ->assertSee('4.50')
        ->assertSee('LP-8102')
        ->assertSee('LP-8103')
        ->assertDontSee('LP-8101')
        ->assertDontSee('LP-8104');
});

test('validasi filter admin menolak format tanggal tidak valid, tanggal kalender invalid, dan rentang terbalik', function () {
    $admin = makeAdmin();

    $this->actingAs($admin)
        ->getJson(route('reports.ratings.index', ['from' => 'bukan-tanggal']))
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors(['from']);

    $this->actingAs($admin)
        ->getJson(route('reports.ratings.index', ['from' => '2026-02-30']))
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors(['from']);

    $this->actingAs($admin)
        ->getJson(route('reports.ratings.index', [
            'from' => '2026-12-15',
            'to' => '2026-12-10',
        ]))
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors(['to']);

    $this->actingAs($admin)
        ->getJson(route('reports.ratings.index', ['page' => 0]))
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors(['page']);
});

test('pagination halaman ringkasan rating admin berjalan benar dan menjaga parameter filter', function () {
    $admin = makeAdmin();
    $warga = makeWarga();

    // Buat 18 penilaian: 12 bintang 5 dan 6 bintang 4 -> rata_rata = (60 + 24) / 18 = 4.67
    for ($i = 1; $i <= 18; $i++) {
        $score = $i <= 12 ? 5 : 4;
        $day = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        makeRatingRecord(
            $warga,
            $score,
            "Komentar ke-{$i}",
            "2026-12-{$day} 10:00:00",
            ['kode_laporan' => 'LP-82' . $day]
        );
    }

    $page1 = $this->actingAs($admin)->getJson(route('reports.ratings.index', [
        'from' => '2026-12-01',
        'to' => '2026-12-18',
        'page' => 1,
    ]));

    $page1->assertOk()
        ->assertJsonPath('jumlah', 18)
        ->assertJsonPath('rata_rata', 4.67)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 15)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.total', 18)
        ->assertJsonCount(15, 'data');

    $page2 = $this->actingAs($admin)->getJson(route('reports.ratings.index', [
        'from' => '2026-12-01',
        'to' => '2026-12-18',
        'page' => 2,
    ]));

    $page2->assertOk()
        ->assertJsonPath('jumlah', 18)
        ->assertJsonPath('rata_rata', 4.67)
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonCount(3, 'data');

    $this->actingAs($admin)
        ->get(route('reports.ratings.index', [
            'from' => '2026-12-01',
            'to' => '2026-12-18',
            'page' => 1,
        ]))
        ->assertOk()
        ->assertSee('from=2026-12-01', false)
        ->assertSee('to=2026-12-18', false)
        ->assertSee('page=2', false);
});

test('halaman dan api rating admin menangani empty state tanpa data maupun hasil filter kosong', function () {
    $admin = makeAdmin();
    $warga = makeWarga();

    // Tanpa data sama sekali
    $this->actingAs($admin)
        ->getJson(route('reports.ratings.index'))
        ->assertOk()
        ->assertJsonPath('rata_rata', 0)
        ->assertJsonPath('jumlah', 0)
        ->assertJsonPath('meta.is_empty', true)
        ->assertJsonCount(0, 'data');

    $this->actingAs($admin)
        ->get(route('reports.ratings.index'))
        ->assertOk()
        ->assertSee('Belum ada penilaian');

    // Ada data, tetapi filter tidak cocok
    makeRatingRecord($warga, 5, 'Data Desember', '2026-12-10 10:00:00');

    $this->actingAs($admin)
        ->getJson(route('reports.ratings.index', [
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]))
        ->assertOk()
        ->assertJsonPath('jumlah', 0)
        ->assertJsonPath('rata_rata', 0)
        ->assertJsonPath('meta.is_empty', true);

    $this->actingAs($admin)
        ->get(route('reports.ratings.index', [
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]))
        ->assertOk()
        ->assertSee('Tidak ada hasil pada periode ini');
});

// ── Otorisasi Lintas Peran & Integrasi Tampilan Warga (Commit #20) ───────

test('guest ditolak mengakses pengiriman rating maupun ringkasan rating admin', function () {
    $warga = makeWarga();
    $report = makeReportForRating($warga);

    $this->postJson(route('reports.rating.store', $report->laporan_id), ['rating' => 5])
        ->assertUnauthorized();

    $this->post(route('reports.rating.store', $report->laporan_id), ['rating' => 5])
        ->assertRedirect(route('login'));

    $this->getJson(route('reports.ratings.index'))
        ->assertUnauthorized();

    $this->get(route('reports.ratings.index'))
        ->assertRedirect(route('login'));
});

test('admin dan petugas ditolak mengirim rating laporan warga', function (string $role) {
    $warga = makeWarga();
    $report = makeReportForRating($warga);
    $actor = $role === 'admin' ? makeAdmin() : makePetugas();

    $this->actingAs($actor)
        ->postJson(route('reports.rating.store', $report->laporan_id), [
            'rating' => 5,
            'komentar' => 'Bukan warga.',
        ])
        ->assertForbidden();

    $this->actingAs($actor)
        ->post(route('reports.rating.store', $report->laporan_id), [
            'rating' => 5,
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('ratings', 0);
})->with(['admin', 'petugas']);

test('warga dan petugas ditolak mengakses halaman dan api ringkasan rating admin', function (string $role) {
    $actor = $role === 'warga' ? makeWarga() : makePetugas();

    $this->actingAs($actor)
        ->getJson(route('reports.ratings.index'))
        ->assertForbidden();

    $this->actingAs($actor)
        ->get(route('reports.ratings.index'))
        ->assertForbidden();
})->with(['warga', 'petugas']);

test('akun warga nonaktif dan admin nonaktif ditolak mengakses endpoint pbi-15', function () {
    $inactiveWarga = makeWarga(isActive: false);
    $report = makeReportForRating($inactiveWarga);

    $this->actingAs($inactiveWarga)
        ->postJson(route('reports.rating.store', $report->laporan_id), [
            'rating' => 5,
        ])
        ->assertForbidden();

    $inactiveAdmin = makeAdmin(isActive: false);

    $this->actingAs($inactiveAdmin)
        ->getJson(route('reports.ratings.index'))
        ->assertForbidden();

    $this->actingAs(makeAdmin(isActive: false))
        ->get(route('reports.ratings.index'))
        ->assertRedirect(route('login'));

    $this->assertDatabaseCount('ratings', 0);
});

test('halaman detail laporan warga menampilkan form saat selesai, menyembunyikan saat belum selesai, dan menampilkan read-only setelah dinilai', function () {
    $warga = makeWarga();
    $inProgressReport = makeReportForRating($warga, [
        'status_laporan' => 'Diproses',
        'tanggal_selesai' => null,
    ]);
    $completedReport = makeReportForRating($warga);

    // Belum selesai: form dan ringkasan tidak muncul
    $this->actingAs($warga)
        ->get(route('reports.show', $inProgressReport->laporan_id))
        ->assertOk()
        ->assertDontSee('Beri Penilaian Penanganan Laporan')
        ->assertDontSee('Penilaian Anda');

    // Sudah selesai & belum dinilai: form muncul
    $this->actingAs($warga)
        ->get(route('reports.show', $completedReport->laporan_id))
        ->assertOk()
        ->assertSee('Beri Penilaian Penanganan Laporan')
        ->assertSee('Kirim Penilaian')
        ->assertDontSee('Sudah Dinilai');

    // Kirim rating lalu periksa tampilan read-only
    $this->actingAs($warga)
        ->post(route('reports.rating.store', $completedReport->laporan_id), [
            'rating' => 5,
            'komentar' => 'Sangat responsif!',
        ])
        ->assertRedirect(route('reports.show', $completedReport->laporan_id));

    $this->actingAs($warga)
        ->get(route('reports.show', $completedReport->laporan_id))
        ->assertOk()
        ->assertSee('Penilaian Anda')
        ->assertSee('Sudah Dinilai')
        ->assertSee('5/5')
        ->assertSee('Sangat responsif!')
        ->assertDontSee('Kirim Penilaian');
});

test('halaman daftar laporan warga menampilkan badge beri penilaian dan sudah dinilai sesuai status rating', function () {
    $warga = makeWarga();

    makeReportForRating($warga, [
        'status_laporan' => 'Menunggu',
        'tanggal_selesai' => null,
        'kategori_masalah' => 'Laporan Menunggu',
    ]);
    $unratedCompleted = makeReportForRating($warga, [
        'kategori_masalah' => 'Laporan Selesai Belum Dinilai',
    ]);
    $ratedCompleted = makeReportForRating($warga, [
        'kategori_masalah' => 'Laporan Selesai Sudah Dinilai',
    ]);

    Rating::query()->create([
        'laporan_id' => $ratedCompleted->laporan_id,
        'user_id' => $warga->id,
        'rating' => 4,
        'komentar' => 'Sudah oke.',
    ]);

    $this->actingAs($warga)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertSee('Penilaian')
        ->assertSee('Beri Penilaian')
        ->assertSee('Sudah Dinilai 4/5')
        ->assertSee(route('reports.show', $unratedCompleted->laporan_id) . '#rating-section', false)
        ->assertSee(route('reports.show', $ratedCompleted->laporan_id) . '#rating-section', false);
});
