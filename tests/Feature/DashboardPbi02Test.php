<?php

use App\Models\LaporanMasalahAir;
use App\Models\Notifikasi;
use App\Models\PengukuranKualitasAir;
use App\Models\TitikSumberAir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeDashboardUser(string $role, string $email): User
{
    return User::create([
        'name' => ucfirst($role) . ' Test',
        'email' => $email,
        'password' => bcrypt('password123'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function makeDashboardWaterPoint(string $kode, string $nama, string $status = 'Layak'): TitikSumberAir
{
    return TitikSumberAir::create([
        'kode_titik' => $kode,
        'nama' => $nama,
        'jenis' => 'Sumur Bor',
        'alamat' => 'Jl. Contoh No. 1',
        'wilayah' => 'RW 01',
        'latitude' => -6.9175,
        'longitude' => 107.6191,
        'status_terkini' => $status,
    ]);
}

test('guest cannot access dashboard pages or api endpoints', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->getJson('/dashboard/summary')->assertUnauthorized();
    $this->getJson('/dashboard/latest-measurements')->assertUnauthorized();
});

test('non admin cannot access admin dashboard or summary api', function () {
    $warga = makeDashboardUser('warga', 'warga_dash@example.com');
    $petugas = makeDashboardUser('petugas', 'petugas_dash@example.com');

    $this->actingAs($warga)->get('/dashboard')->assertForbidden();
    $this->actingAs($petugas)->get('/dashboard')->assertForbidden();
    $this->actingAs($warga)->getJson('/dashboard/summary')->assertForbidden();
    $this->actingAs($petugas)->getJson('/dashboard/latest-measurements')->assertForbidden();
});

test('dashboard computes accurate water point summary from latest measurements and dynamic percentages', function () {
    $admin = makeDashboardUser('admin', 'admin_dash@aquacare.id');
    $petugas = makeDashboardUser('petugas', 'petugas_dash2@aquacare.id');
    $warga = makeDashboardUser('warga', 'warga_dash2@example.com');

    // 4 titik: ST-01 awalnya Layak tapi pengukuran terakhirnya Tidak Layak;
    // ST-02 & ST-03 Layak; ST-04 Waspada (fallback dari status_terkini tanpa pengukuran).
    $st1 = makeDashboardWaterPoint('ST-01', 'Sumur Bor RW 01', 'Layak');
    $st2 = makeDashboardWaterPoint('ST-02', 'PDAM Blok A', 'Layak');
    $st3 = makeDashboardWaterPoint('ST-03', 'Mata Air Hulu', 'Layak');
    makeDashboardWaterPoint('ST-04', 'Sumur Gali RW 04', 'Waspada');

    // Pengukuran lama ST-01 = Layak, pengukuran terbaru ST-01 = Tidak Layak
    PengukuranKualitasAir::create([
        'titik_air_id' => $st1->titik_air_id,
        'petugas_id' => $petugas->id,
        'tanggal_pengukuran' => now()->subDays(2),
        'ph' => 7.2,
        'kekeruhan' => 1.5,
        'tds' => 150,
        'suhu' => 25.5,
        'sisa_klor' => 0.4,
        'status_kelayakan' => 'Layak',
    ]);

    $pengukuranSt1TidakLayak = PengukuranKualitasAir::create([
        'titik_air_id' => $st1->titik_air_id,
        'petugas_id' => $petugas->id,
        'tanggal_pengukuran' => now()->subHour(),
        'ph' => 5.4,
        'kekeruhan' => 12.0,
        'tds' => 620,
        'suhu' => 27.0,
        'sisa_klor' => 0.05,
        'status_kelayakan' => 'Tidak Layak',
    ]);

    // 1 notifikasi belum dibaca + 1 notifikasi sudah dibaca (hanya unread yang dihitung)
    Notifikasi::create([
        'titik_air_id' => $st1->titik_air_id,
        'pengukuran_id' => $pengukuranSt1TidakLayak->pengukuran_id,
        'status' => 'Tidak Layak',
        'pesan' => 'Peringatan uji dashboard ST-01 tidak layak.',
        'is_read' => false,
    ]);

    Notifikasi::create([
        'titik_air_id' => $st2->titik_air_id,
        'status' => 'Tidak Layak',
        'pesan' => 'Peringatan lama sudah dibaca.',
        'is_read' => true,
        'read_at' => now()->subHour(),
    ]);

    PengukuranKualitasAir::create([
        'titik_air_id' => $st2->titik_air_id,
        'petugas_id' => $petugas->id,
        'tanggal_pengukuran' => now()->subHours(3),
        'ph' => 7.1,
        'kekeruhan' => 1.2,
        'tds' => 190,
        'suhu' => 26.0,
        'sisa_klor' => 0.35,
        'status_kelayakan' => 'Layak',
    ]);

    // Laporan aktif: 1 Menunggu + 1 Ditugaskan + 1 Diproses = 3 aktif, plus 1 Selesai
    foreach (['Menunggu', 'Ditugaskan', 'Diproses', 'Selesai'] as $index => $status) {
        LaporanMasalahAir::create([
            'kode_laporan' => 'LP-090' . ($index + 1),
            'user_id' => $warga->id,
            'titik_air_id' => $st3->titik_air_id,
            'kategori_masalah' => 'Air keruh',
            'wilayah' => 'RW 01',
            'lokasi' => ['alamat' => 'Jl. Melati No. ' . ($index + 1)],
            'deskripsi' => 'Keluhan uji dashboard',
            'foto_laporan' => 'dummy.jpg',
            'tanggal_laporan' => now()->subHours($index + 1),
            'status_laporan' => $status,
        ]);
    }

    // Dari 4 titik: 2 Layak (50%), 1 Waspada (25%), 1 Tidak Layak (25%)
    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard.index')
        ->assertViewHas('totalTitik', 4)
        ->assertViewHas('totalLayak', 2)
        ->assertViewHas('totalWaspada', 1)
        ->assertViewHas('totalTidakLayak', 1)
        ->assertViewHas('persenLayak', 50)
        ->assertViewHas('persenWaspada', 25)
        ->assertViewHas('persenTidakLayak', 25)
        ->assertViewHas('laporanAktif', 3)
        ->assertSee('Layak 50%')
        ->assertSee('Waspada 25%')
        ->assertSee('Tidak Layak 25%')
        ->assertSee('Sumur Bor RW 01');

    $this->actingAs($admin)
        ->getJson('/dashboard/summary')
        ->assertOk()
        ->assertJson([
            'total_titik' => 4,
            'total_layak' => 2,
            'total_waspada' => 1,
            'total_tidak_layak' => 1,
            'persentase' => [
                'layak' => 50,
                'waspada' => 25,
                'tidak_layak' => 25,
            ],
            'laporan_masuk' => 1,
            'laporan_diproses' => 2,
            'laporan_aktif' => 3,
            'laporan_selesai' => 1,
            'notifikasi_belum_dibaca' => 1,
        ]);
});

test('dashboard handles empty database safely without division by zero', function () {
    $admin = makeDashboardUser('admin', 'admin_empty@aquacare.id');

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertViewHas('totalTitik', 0)
        ->assertViewHas('persenLayak', 0)
        ->assertSee('Belum ada data pengukuran kualitas air.');
});

test('dashboard latest measurements api returns ordered entries with clamped limit', function () {
    $admin = makeDashboardUser('admin', 'admin_latest@aquacare.id');
    $petugas = makeDashboardUser('petugas', 'petugas_latest@aquacare.id');
    $st1 = makeDashboardWaterPoint('ST-10', 'Sumur Timur', 'Layak');
    $st2 = makeDashboardWaterPoint('ST-11', 'Sumur Barat', 'Waspada');

    PengukuranKualitasAir::create([
        'titik_air_id' => $st1->titik_air_id,
        'petugas_id' => $petugas->id,
        'tanggal_pengukuran' => now()->subHours(5),
        'ph' => 7.0,
        'kekeruhan' => 1.5,
        'tds' => 180,
        'suhu' => 25.0,
        'sisa_klor' => 0.4,
        'status_kelayakan' => 'Layak',
    ]);

    PengukuranKualitasAir::create([
        'titik_air_id' => $st2->titik_air_id,
        'petugas_id' => $petugas->id,
        'tanggal_pengukuran' => now()->subMinute(),
        'ph' => 6.1,
        'kekeruhan' => 6.0,
        'tds' => 320,
        'suhu' => 26.5,
        'sisa_klor' => 0.2,
        'status_kelayakan' => 'Waspada',
    ]);

    $this->actingAs($admin)
        ->getJson('/dashboard/latest-measurements?limit=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.kode_titik', 'ST-11')
        ->assertJsonPath('data.0.status', 'Waspada');
});
