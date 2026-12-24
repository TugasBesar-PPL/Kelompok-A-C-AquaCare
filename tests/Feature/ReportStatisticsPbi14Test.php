<?php

use App\Models\LaporanMasalahAir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pbi14Report(User $owner, array $overrides = []): LaporanMasalahAir
{
    return LaporanMasalahAir::query()->create(array_merge([
        'user_id' => $owner->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 01',
        'deskripsi' => 'Laporan uji statistik.',
        'lokasi' => ['alamat' => 'Jl. Contoh'],
        'foto_laporan' => null,
        'tanggal_laporan' => '2026-12-10 08:00:00',
        'status_laporan' => 'Menunggu',
    ], $overrides));
}

function pbi14User(string $role): User
{
    return User::factory()->create(['role' => $role, 'is_active' => true]);
}

test('admin dapat membuka halaman statistik laporan dan halaman tetap terbatas untuk admin', function () {
    $url = route('admin.reports.statistics.page');

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(pbi14User('warga'))->get($url)->assertForbidden();
    $this->actingAs(pbi14User('admin'))
        ->get($url)
        ->assertOk()
        ->assertViewIs('admin.report-statistics.index')
        ->assertSee('Statistik Laporan Warga')
        ->assertSee('fetch(`${endpoint}?${query.toString()}`)', false)
        ->assertSee('report-statistics-chart', false);
});

test('statistik laporan hanya dapat diakses admin', function () {
    $url = route('admin.reports.statistics');

    $this->getJson($url)->assertUnauthorized();
    $this->actingAs(pbi14User('warga'))->getJson($url)->assertForbidden();
    $this->actingAs(pbi14User('petugas'))->getJson($url)->assertForbidden();
    $this->actingAs(pbi14User('admin'))->getJson($url)->assertOk();
});

test('endpoint menerapkan filter periode inklusif dan mengelompokkan menurut kategori', function () {
    $admin = pbi14User('admin');
    $owner = pbi14User('warga');

    pbi14Report($owner, [
        'kategori_masalah' => 'Air keruh', 'wilayah' => 'RW 01',
        'tanggal_laporan' => '2026-12-05 00:00:00',
    ]);
    pbi14Report($owner, [
        'kategori_masalah' => 'Pipa bocor', 'wilayah' => 'RW 02',
        'tanggal_laporan' => '2026-12-10 23:59:59',
    ]);
    pbi14Report($owner, ['tanggal_laporan' => '2026-12-04 23:59:59']);
    pbi14Report($owner, ['tanggal_laporan' => '2026-12-11 00:00:00']);

    $this->actingAs($admin)
        ->getJson(route('admin.reports.statistics', [
            'from' => '2026-12-05', 'to' => '2026-12-10', 'group_by' => 'kategori_masalah',
        ]))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.filters.from', '2026-12-05')
        ->assertJsonPath('data.filters.to', '2026-12-10')
        ->assertJsonPath('data.filters.group_by', 'kategori_masalah')
        ->assertJsonPath('data.jumlah', 2)
        ->assertJsonPath('data.is_empty', false)
        ->assertJsonCount(2, 'data.grouped')
        ->assertJsonPath('data.grouped.0.label', 'Air keruh')
        ->assertJsonPath('data.grouped.0.jumlah', 1);
});

test('endpoint mengelompokkan berdasarkan wilayah dan menghitung durasi selesai yang memenuhi syarat', function () {
    $admin = pbi14User('admin');
    $owner = pbi14User('warga');

    pbi14Report($owner, [
        'kategori_masalah' => 'Air keruh', 'wilayah' => 'RW 01',
        'status_laporan' => 'Selesai',
        'tanggal_laporan' => '2026-12-10 08:00:00',
        'tanggal_selesai' => '2026-12-11 20:00:00',
    ]);
    pbi14Report($owner, [
        'kategori_masalah' => 'Pipa bocor', 'wilayah' => 'RW 01',
        'status_laporan' => 'Selesai',
        'tanggal_laporan' => '2026-12-12 08:00:00',
        'tanggal_selesai' => '2026-12-12 20:00:00',
    ]);
    pbi14Report($owner, [
        'wilayah' => 'RW 02', 'status_laporan' => 'Diproses',
        'tanggal_selesai' => '2026-12-13 08:00:00',
    ]);
    pbi14Report($owner, [
        'wilayah' => 'RW 03', 'status_laporan' => 'Selesai',
        'tanggal_selesai' => null,
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.reports.statistics', [
            'from' => '2026-12-10', 'to' => '2026-12-12', 'group_by' => 'wilayah',
        ]))
        ->assertOk()
        ->assertJsonPath('data.jumlah', 4)
        ->assertJsonPath('data.filters.group_by', 'wilayah')
        ->assertJsonPath('data.grouped.0.label', 'RW 01')
        ->assertJsonPath('data.grouped.0.jumlah', 2)
        ->assertJsonPath('data.rata_rata_durasi_jam', 24)
        ->assertJsonPath('data.laporan_selesai_dihitung', 2);
});

test('laporan dengan tanggal selesai sebelum tanggal laporan tetap dihitung tetapi diabaikan dari rata-rata durasi', function () {
    $admin = pbi14User('admin');
    $owner = pbi14User('warga');

    pbi14Report($owner, [
        'kategori_masalah' => 'Air keruh',
        'status_laporan' => 'Selesai',
        'tanggal_laporan' => '2026-12-10 08:00:00',
        'tanggal_selesai' => '2026-12-10 20:00:00',
    ]);
    pbi14Report($owner, [
        'kategori_masalah' => 'Air keruh',
        'status_laporan' => 'Selesai',
        'tanggal_laporan' => '2026-12-11 08:00:00',
        'tanggal_selesai' => '2026-12-10 20:00:00',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.reports.statistics', [
            'from' => '2026-12-10', 'to' => '2026-12-11', 'group_by' => 'kategori_masalah',
        ]))
        ->assertOk()
        ->assertJsonPath('data.jumlah', 2)
        ->assertJsonPath('data.grouped.0.label', 'Air keruh')
        ->assertJsonPath('data.grouped.0.jumlah', 2)
        ->assertJsonPath('data.rata_rata_durasi_jam', 12)
        ->assertJsonPath('data.laporan_selesai_dihitung', 1);
});

test('endpoint mengembalikan kondisi kosong dan rata-rata null tanpa laporan', function () {
    $admin = pbi14User('admin');

    $this->actingAs($admin)
        ->getJson(route('admin.reports.statistics', [
            'from' => '2026-12-01', 'to' => '2026-12-31',
        ]))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Tidak ada laporan pada periode yang dipilih.')
        ->assertJsonPath('data.jumlah', 0)
        ->assertJsonPath('data.rata_rata_durasi_jam', null)
        ->assertJsonPath('data.laporan_selesai_dihitung', 0)
        ->assertJsonPath('data.is_empty', true)
        ->assertJsonCount(0, 'data.grouped');
});

test('endpoint menolak periode terbalik dan dimensi pengelompokan yang tidak didukung', function () {
    $admin = pbi14User('admin');

    $this->actingAs($admin)
        ->getJson(route('admin.reports.statistics', ['from' => '2026-12-12', 'to' => '2026-12-10']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('to');

    $this->actingAs($admin)
        ->getJson(route('admin.reports.statistics', ['group_by' => 'status_laporan']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('group_by');
});
