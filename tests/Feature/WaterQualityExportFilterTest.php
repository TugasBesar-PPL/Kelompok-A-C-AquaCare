<?php

use App\Models\PengukuranKualitasAir;
use App\Models\TitikSumberAir;
use App\Models\User;
use App\Services\Exports\WaterQualityExcelGenerator;
use App\Services\Exports\WaterQualityPdfGenerator;
use App\Services\WaterQualityExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

function makeExportUser(string $role = 'admin'): User
{
    return User::factory()->create([
        'role'      => $role,
        'is_active' => true,
    ]);
}

function makeWaterPoint(string $kode, string $nama, string $wilayah = 'RW 01'): TitikSumberAir
{
    return TitikSumberAir::create([
        'kode_titik'     => $kode,
        'nama'           => $nama,
        'jenis'          => 'Sumur Bor',
        'alamat'         => 'Jl. Pengujian No. 1',
        'wilayah'        => $wilayah,
        'latitude'       => -6.9175,
        'longitude'      => 107.6191,
        'status_terkini' => 'Layak',
    ]);
}

function makeMeasurement(
    TitikSumberAir $point,
    User $officer,
    string $tanggal,
    string $status = 'Layak',
    float $ph = 7.2
): PengukuranKualitasAir {
    return PengukuranKualitasAir::create([
        'titik_air_id'       => $point->titik_air_id,
        'petugas_id'         => $officer->id,
        'tanggal_pengukuran' => $tanggal,
        'ph'                 => $ph,
        'kekeruhan'          => 1.5,
        'tds'                => 200.0,
        'suhu'               => 26.0,
        'sisa_klor'          => 0.4,
        'status_kelayakan'   => $status,
    ]);
}

/*
|--------------------------------------------------------------------------
| Hak Akses (Role Admin)
|--------------------------------------------------------------------------
*/

test('guest tidak dapat mengakses preview maupun ekspor kualitas air', function () {
    $this->getJson('/exports/water-quality/preview')->assertStatus(401);
    $this->getJson('/exports/water-quality?format=pdf')->assertStatus(401);
});

test('non-admin ditolak mengakses preview maupun ekspor kualitas air', function (string $role) {
    $user = makeExportUser($role);

    $this->actingAs($user)
        ->getJson('/exports/water-quality/preview')
        ->assertStatus(403);

    $this->actingAs($user)
        ->getJson('/exports/water-quality?format=pdf')
        ->assertStatus(403);

    $this->actingAs($user)
        ->getJson('/exports/water-quality?format=xlsx')
        ->assertStatus(403);

    $this->actingAs($user)
        ->get('/exports/water-quality?format=pdf')
        ->assertStatus(403);

    $this->actingAs($user)
        ->get('/exports/water-quality?format=xlsx')
        ->assertStatus(403);
})->with(['warga', 'petugas']);

test('admin nonaktif ditolak mengakses preview maupun ekspor kualitas air', function () {
    $inactiveAdmin = User::factory()->create([
        'role'      => 'admin',
        'is_active' => false,
    ]);

    $this->actingAs($inactiveAdmin)
        ->getJson('/exports/water-quality/preview')
        ->assertStatus(403);

    $this->actingAs($inactiveAdmin)
        ->getJson('/exports/water-quality?format=pdf')
        ->assertStatus(403);
});

/*
|--------------------------------------------------------------------------
| Pengambilan Data & Pengurutan
|--------------------------------------------------------------------------
*/

test('admin menerima data pengukuran terurut dari terbaru berdasarkan tanggal pengukuran', function () {
    $admin   = makeExportUser('admin');
    $petugas = makeExportUser('petugas');
    $point   = makeWaterPoint('ST-01', 'Sumur Bor RW 01');

    $oldest = makeMeasurement($point, $petugas, '2026-11-01 08:00:00', 'Layak', 7.1);
    $newest = makeMeasurement($point, $petugas, '2026-11-15 14:30:00', 'Waspada', 6.3);
    $middle = makeMeasurement($point, $petugas, '2026-11-08 10:15:00', 'Tidak Layak', 5.5);

    $response = $this->actingAs($admin)->getJson('/exports/water-quality/preview');

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.is_empty', false)
        ->assertJsonPath('message', 'Pratinjau data laporan kualitas air berhasil diambil.')
        ->assertJsonPath('data.0.titik', 'Sumur Bor RW 01')
        ->assertJsonPath('data.0.nama_titik', 'Sumur Bor RW 01')
        ->assertJsonPath('data.0.ph', 6.3)
        ->assertJsonPath('data.0.kekeruhan', 1.5)
        ->assertJsonPath('data.0.tds', 200)
        ->assertJsonPath('data.0.suhu', 26)
        ->assertJsonPath('data.0.sisa_klor', 0.4)
        ->assertJsonPath('data.0.status', 'Waspada');

    $ids = collect($response->json('data'))->pluck('id')->all();
    expect($ids)->toBe([$newest->pengukuran_id, $middle->pengukuran_id, $oldest->pengukuran_id]);
    expect($response->json('data.0.tanggal_ukur'))->toContain('2026-11-15');

    $response->assertJsonStructure([
        'success',
        'message',
        'data' => [
            '*' => [
                'id',
                'water_point_id',
                'kode_titik',
                'titik',
                'nama_titik',
                'wilayah',
                'tanggal_ukur',
                'ph',
                'kekeruhan',
                'tds',
                'suhu',
                'sisa_klor',
                'status',
            ],
        ],
        'filters' => ['from', 'to', 'water_point_id'],
        'meta'    => ['total', 'is_empty'],
    ]);
});

/*
|--------------------------------------------------------------------------
| Filter: from, to, water_point_id (Konsisten Preview & Export)
|--------------------------------------------------------------------------
*/

test('filter tanggal awal (from) dan tanggal akhir (to) menyaring data secara inklusif', function () {
    $admin   = makeExportUser('admin');
    $petugas = makeExportUser('petugas');
    $point   = makeWaterPoint('ST-02', 'PDAM Blok A');

    $before = makeMeasurement($point, $petugas, '2026-11-01 23:59:59');
    $start  = makeMeasurement($point, $petugas, '2026-11-05 00:00:00');
    $end    = makeMeasurement($point, $petugas, '2026-11-10 23:59:59');
    $after  = makeMeasurement($point, $petugas, '2026-11-11 00:00:00');

    // Hanya filter from
    $resFrom = $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?from=2026-11-05');
    $resFrom->assertStatus(200)->assertJsonPath('meta.total', 3);

    // Hanya filter to (tanpa from)
    $resTo = $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?to=2026-11-10');
    $resTo->assertStatus(200)->assertJsonPath('meta.total', 3);

    // Kombinasi from & to
    $resRange = $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?from=2026-11-05&to=2026-11-10');
    $resRange->assertStatus(200)->assertJsonPath('meta.total', 2);

    $ids = collect($resRange->json('data'))->pluck('id')->all();
    expect($ids)->toBe([$end->pengukuran_id, $start->pengukuran_id]);
    expect($ids)->not->toContain($before->pengukuran_id);
    expect($ids)->not->toContain($after->pengukuran_id);
});

test('filter titik sumber air dan kombinasi filter diterapkan konsisten pada preview dan export', function () {
    $admin   = makeExportUser('admin');
    $petugas = makeExportUser('petugas');
    $pointA  = makeWaterPoint('ST-01', 'Titik A', 'RW 01');
    $pointB  = makeWaterPoint('ST-02', 'Titik B', 'RW 02');

    makeMeasurement($pointA, $petugas, '2026-11-02 09:00:00');
    $targetA = makeMeasurement($pointA, $petugas, '2026-11-12 09:00:00');
    makeMeasurement($pointB, $petugas, '2026-11-12 10:00:00');

    $query = http_build_query([
        'from'           => '2026-11-10',
        'to'             => '2026-11-15',
        'water_point_id' => $pointA->titik_air_id,
    ]);

    // Preview hanya mengembalikan 1 data milik Titik A dalam rentang tanggal
    $previewResponse = $this->actingAs($admin)
        ->getJson("/exports/water-quality/preview?{$query}");

    $previewResponse->assertStatus(200)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $targetA->pengukuran_id)
        ->assertJsonPath('data.0.titik', 'Titik A')
        ->assertJsonPath('selected_water_point.id', $pointA->titik_air_id);

    // Export XLSX mengunduh berkas Excel valid dengan data terfilter yang identik dengan preview
    $exportXlsxResponse = $this->actingAs($admin)
        ->get("/exports/water-quality?format=xlsx&{$query}");

    $exportXlsxResponse->assertStatus(200)
        ->assertHeader('content-type', WaterQualityExcelGenerator::CONTENT_TYPE);

    expect($exportXlsxResponse->headers->get('content-disposition'))
        ->toContain('attachment')
        ->toContain("laporan-kualitas-air-titik-{$pointA->titik_air_id}-2026-11-10-sd-2026-11-15.xlsx");
    expect(str_starts_with($exportXlsxResponse->getContent(), "PK\x03\x04"))->toBeTrue();

    // Export PDF mengunduh berkas PDF valid untuk data terfilter yang sama
    $exportPdfResponse = $this->actingAs($admin)
        ->get("/exports/water-quality?format=pdf&{$query}");

    $exportPdfResponse->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');

    expect($exportPdfResponse->headers->get('content-disposition'))
        ->toContain('attachment')
        ->toContain("laporan-kualitas-air-titik-{$pointA->titik_air_id}-2026-11-10-sd-2026-11-15.pdf");
    expect(str_starts_with($exportPdfResponse->getContent(), '%PDF-'))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Validasi Tanggal, Titik Sumber Air, dan Format
|--------------------------------------------------------------------------
*/

test('validasi menolak format tanggal tidak valid dan rentang tanggal terbalik', function () {
    $admin = makeExportUser('admin');

    $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?from=bukan-tanggal')
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors(['from']);

    // Tanggal kalender tidak valid (30 Februari) hanya menandai error pada from, bukan to yang valid
    $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?from=2026-02-30&to=2026-03-05')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['from'])
        ->assertJsonMissingValidationErrors(['to']);

    $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?to=2026-99-99')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['to']);

    $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?from=2026-11-20&to=2026-11-10')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['to']);

    $this->actingAs($admin)
        ->getJson('/exports/water-quality?format=xlsx&from=2026-11-20&to=2026-11-10')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['to']);
});

test('filter dengan parameter kosong dan parameter nullable pada pengukuran tetap ditangani aman', function () {
    $admin   = makeExportUser('admin');
    $petugas = makeExportUser('petugas');
    $point   = makeWaterPoint('ST-12', 'Sumur Gali Nullable', 'RW 05');

    PengukuranKualitasAir::create([
        'titik_air_id'       => $point->titik_air_id,
        'petugas_id'         => $petugas->id,
        'tanggal_pengukuran' => '2026-11-18 07:15:00',
        'ph'                 => 7.0,
        'kekeruhan'          => null,
        'tds'                => null,
        'suhu'               => null,
        'sisa_klor'          => null,
        'status_kelayakan'   => 'Layak',
    ]);

    // Parameter string kosong diperlakukan sebagai tanpa filter
    $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?from=&to=&water_point_id=')
        ->assertStatus(200)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.kekeruhan', null);

    // Ekspor PDF dan XLSX (case-insensitive) tetap berjalan aman meski beberapa parameter null
    $this->actingAs($admin)
        ->get('/exports/water-quality?format=PDF&from=&to=&water_point_id=')
        ->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($admin)
        ->get('/exports/water-quality?format=XLSX&from=&to=&water_point_id=')
        ->assertStatus(200)
        ->assertHeader('content-type', WaterQualityExcelGenerator::CONTENT_TYPE);
});

test('validasi menolak titik sumber air yang tidak ada di database atau tidak valid', function () {
    $admin = makeExportUser('admin');

    $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?water_point_id=999999')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['water_point_id']);

    $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?water_point_id=abc')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['water_point_id']);

    $this->actingAs($admin)
        ->getJson('/exports/water-quality?format=pdf&water_point_id=999999')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['water_point_id']);
});

test('validasi ekspor menolak format kosong atau format di luar pdf dan xlsx', function () {
    $admin = makeExportUser('admin');

    $this->actingAs($admin)
        ->getJson('/exports/water-quality')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['format']);

    $this->actingAs($admin)
        ->getJson('/exports/water-quality?format=csv')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['format']);
});

/*
|--------------------------------------------------------------------------
| Penanganan Kondisi Data Tidak Ditemukan (Empty State)
|--------------------------------------------------------------------------
*/

test('preview menangani kondisi data tidak ditemukan dengan pesan informatif', function () {
    $admin   = makeExportUser('admin');
    $petugas = makeExportUser('petugas');
    $point   = makeWaterPoint('ST-05', 'Mata Air Cisitu');

    // Database kosong (tanpa filter)
    $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview')
        ->assertStatus(200)
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 0)
        ->assertJsonPath('meta.is_empty', true)
        ->assertJsonPath('message', 'Belum ada data pengukuran kualitas air yang tersedia.');

    // Database ada data, tapi filter tanggal tidak cocok
    makeMeasurement($point, $petugas, '2026-11-10 08:00:00');

    $this->actingAs($admin)
        ->getJson('/exports/water-quality/preview?from=2026-12-01&to=2026-12-31')
        ->assertStatus(200)
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 0)
        ->assertJsonPath('meta.is_empty', true)
        ->assertJsonPath('message', 'Tidak ada data pengukuran kualitas air yang sesuai dengan filter yang dipilih.');
});

test('export menangani kondisi data tidak ditemukan tanpa memanggil generator file', function () {
    $admin = makeExportUser('admin');

    // Request JSON -> 404 dengan pesan jelas
    $this->actingAs($admin)
        ->getJson('/exports/water-quality?format=pdf&from=2026-12-01&to=2026-12-31')
        ->assertStatus(404)
        ->assertJsonPath('meta.total', 0)
        ->assertJsonPath('meta.is_empty', true)
        ->assertJsonPath('message', 'Tidak ada data pengukuran kualitas air yang sesuai dengan filter yang dipilih.');

    // Request web biasa -> redirect ke preview dengan flash error
    $this->actingAs($admin)
        ->get('/exports/water-quality?format=xlsx&from=2026-12-01&to=2026-12-31')
        ->assertRedirect('/exports/water-quality/preview?from=2026-12-01&to=2026-12-31')
        ->assertSessionHas('error');
});

/*
|--------------------------------------------------------------------------
| Halaman Frontend Pratinjau Laporan Kualitas Air (Admin Blade View)
|--------------------------------------------------------------------------
*/

test('admin dapat membuka halaman frontend pratinjau laporan kualitas air dengan komponen lengkap', function () {
    $admin   = makeExportUser('admin');
    $petugas = makeExportUser('petugas');
    $point   = makeWaterPoint('ST-03', 'Sumur Bor RW 03', 'RW 03');
    makeMeasurement($point, $petugas, '2026-11-20 08:30:00', 'Waspada', 7.1);

    $response = $this->actingAs($admin)
        ->get('/exports/water-quality/preview?from=2026-11-01&to=2026-11-30&water_point_id=' . $point->titik_air_id);

    $response->assertStatus(200)
        ->assertViewIs('exports.water-quality')
        ->assertSee('Pratinjau Laporan Kualitas Air')
        ->assertSee('Tampilkan Pratinjau')
        ->assertSee('Export PDF')
        ->assertSee('Export Excel')
        ->assertSee('btn-export-pdf', false)
        ->assertSee('btn-export-excel', false)
        ->assertSee(route('exports.water-quality.export'), false)
        ->assertSee('Periode Laporan')
        ->assertSee('Sumur Bor RW 03')
        ->assertSee('Waspada')
        ->assertSee('preview-loading', false)
        ->assertSee('preview-error-box', false)
        ->assertSee('export-success-box', false);
});

test('halaman frontend pratinjau menampilkan empty state ketika data tidak tersedia', function () {
    $admin = makeExportUser('admin');

    $response = $this->actingAs($admin)
        ->get('/exports/water-quality/preview');

    $response->assertStatus(200)
        ->assertViewIs('exports.water-quality')
        ->assertSee('Data Pengukuran Tidak Ditemukan')
        ->assertSee('Belum ada data pengukuran kualitas air yang tersedia.');
});

test('pengguna non-admin dan guest ditolak membuka halaman frontend pratinjau', function () {
    $this->get('/exports/water-quality/preview')->assertRedirect('/login');

    $warga   = makeExportUser('warga');
    $petugas = makeExportUser('petugas');

    $this->actingAs($warga)->get('/exports/water-quality/preview')->assertStatus(403);
    $this->actingAs($petugas)->get('/exports/water-quality/preview')->assertStatus(403);
});

/*
|--------------------------------------------------------------------------
| Generator PDF (WaterQualityPdfGenerator & Endpoint format=pdf)
|--------------------------------------------------------------------------
*/

test('generator PDF merender template laporan sesuai PRD hanya dengan data hasil filter', function () {
    $petugas = makeExportUser('petugas');
    $pointA  = makeWaterPoint('ST-03', 'Sumur Bor RW 03', 'RW 03');
    $pointB  = makeWaterPoint('ST-09', 'Sumur Bor RW 06', 'RW 06');

    makeMeasurement($pointA, $petugas, '2026-11-15 08:30:00', 'Waspada', 7.1);
    makeMeasurement($pointB, $petugas, '2026-11-15 09:00:00', 'Tidak Layak', 5.2);

    $exportService = app(WaterQualityExportService::class);
    $pdfGenerator  = app(WaterQualityPdfGenerator::class);

    $dataset = $exportService->getFilteredDataset([
        'from'           => '2026-11-01',
        'to'             => '2026-11-30',
        'water_point_id' => $pointA->titik_air_id,
    ]);

    $html = $pdfGenerator->renderHtml($dataset);

    expect($html)
        ->toContain('Laporan Hasil Pengukuran Kualitas Air')
        ->toContain('Sumur Bor RW 03')
        ->toContain('7.10')
        ->toContain('1.50')
        ->toContain('200.0')
        ->toContain('26.0')
        ->toContain('0.40')
        ->toContain('Waspada')
        ->toContain('tidak menggantikan hasil pengujian laboratorium resmi')
        ->not->toContain('Sumur Bor RW 06');

    $binary = $pdfGenerator->output($dataset);
    expect(str_starts_with($binary, '%PDF-'))->toBeTrue();
});

test('template PDF mendukung banyak data pengukuran multi-halaman dengan aman', function () {
    $admin   = makeExportUser('admin');
    $petugas = makeExportUser('petugas');
    $point   = makeWaterPoint('ST-10', 'Reservoir Utama Multi-Halaman', 'RW 04');

    // Buat 55 data pengukuran untuk menguji pagination multi-halaman di DomPDF
    for ($i = 1; $i <= 55; $i++) {
        $status = match ($i % 3) {
            0 => 'Tidak Layak',
            1 => 'Layak',
            default => 'Waspada',
        };
        makeMeasurement(
            $point,
            $petugas,
            sprintf('2026-10-%02d %02d:00:00', (($i - 1) % 28) + 1, ($i % 24)),
            $status,
            round(6.0 + ($i % 25) * 0.1, 2)
        );
    }

    $response = $this->actingAs($admin)
        ->get('/exports/water-quality?format=pdf&from=2026-10-01&to=2026-10-31&water_point_id=' . $point->titik_air_id);

    $response->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');

    $binary = $response->getContent();
    expect(str_starts_with($binary, '%PDF-'))->toBeTrue();
    // Pastikan PDF yang dirender benar-benar memuat lebih dari 1 halaman
    expect(substr_count($binary, '/Type /Page'))->toBeGreaterThan(1);
});

/*
|--------------------------------------------------------------------------
| Generator Excel/XLSX (WaterQualityExcelGenerator & Endpoint format=xlsx)
|--------------------------------------------------------------------------
*/

test('generator XLSX menghasilkan file Excel valid dengan isi sesuai data hasil filter', function () {
    $admin   = makeExportUser('admin');
    $petugas = makeExportUser('petugas');
    $pointA  = makeWaterPoint('ST-03', 'Sumur Bor RW 03', 'RW 03');
    $pointB  = makeWaterPoint('ST-09', 'Sumur Bor RW 06', 'RW 06');

    makeMeasurement($pointA, $petugas, '2026-11-15 08:30:00', 'Waspada', 7.1);
    makeMeasurement($pointB, $petugas, '2026-11-15 09:00:00', 'Tidak Layak', 5.2);

    $response = $this->actingAs($admin)
        ->get('/exports/water-quality?format=xlsx&from=2026-11-01&to=2026-11-30&water_point_id=' . $pointA->titik_air_id);

    $response->assertStatus(200)
        ->assertHeader('content-type', WaterQualityExcelGenerator::CONTENT_TYPE);

    $binary = $response->getContent();
    expect(str_starts_with($binary, "PK\x03\x04"))->toBeTrue();

    // Simpan sementara ke tmp lalu baca kembali dengan PhpSpreadsheet untuk memverifikasi isi sel
    $tmpPath = tempnam(sys_get_temp_dir(), 'aquacare_xlsx_');
    file_put_contents($tmpPath, $binary);

    try {
        $spreadsheet = IOFactory::load($tmpPath);
        $sheet       = $spreadsheet->getActiveSheet();

        expect($sheet->getTitle())->toBe('Laporan Kualitas Air');
        expect($sheet->getCell('A1')->getValue())->toContain('Laporan Hasil Pengukuran Kualitas Air');
        expect($sheet->getCell('C5')->getValue())->toBe('Nama Titik Sumber Air');
        expect($sheet->getCell('F5')->getValue())->toBe('pH');
        expect($sheet->getCell('G5')->getValue())->toBe('Kekeruhan (NTU)');
        expect($sheet->getCell('H5')->getValue())->toBe('TDS (mg/L)');
        expect($sheet->getCell('I5')->getValue())->toBe('Suhu (°C)');
        expect($sheet->getCell('J5')->getValue())->toBe('Sisa Klor (mg/L)');
        expect($sheet->getCell('K5')->getValue())->toBe('Status Kelayakan');

        // Baris 6 adalah satu-satunya baris data hasil filter (Titik A)
        expect($sheet->getCell('B6')->getValue())->toBe('ST-03');
        expect($sheet->getCell('C6')->getValue())->toBe('Sumur Bor RW 03');
        expect($sheet->getCell('E6')->getFormattedValue())->toBe('15/11/2026 08:30');
        expect($sheet->getCell('F6')->getFormattedValue())->toBe('7.10');
        expect($sheet->getCell('G6')->getFormattedValue())->toBe('1.50');
        expect($sheet->getCell('H6')->getFormattedValue())->toBe('200.0');
        expect($sheet->getCell('I6')->getFormattedValue())->toBe('26.0');
        expect($sheet->getCell('J6')->getFormattedValue())->toBe('0.40');
        expect($sheet->getCell('K6')->getValue())->toBe('Waspada');

        // Verifikasi struktur Excel siap pakai (AutoFilter, freeze pane, dan baris 7 kosong)
        expect($sheet->getAutoFilter()->getRange())->toBe('A5:K6');
        expect($sheet->getFreezePane())->toBe('A6');
        expect($sheet->getCell('C7')->getValue())->toBeNull();
    } finally {
        @unlink($tmpPath);
    }
});
