<?php

use App\Models\AuditLog;
use App\Models\LaporanMasalahAir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can filter and search reports via GET /reports', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

    LaporanMasalahAir::create([
        'kode_laporan' => 'LP-9001',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 01',
        'lokasi' => 'Jl. Melati No. 1',
        'deskripsi' => 'Air keruh parah sejak pagi',
        'tanggal_laporan' => now()->subDays(2),
        'status_laporan' => 'Ditugaskan',
        'prioritas' => 'Tinggi',
        'admin_verifikator_id' => $admin->id,
        'petugas_id' => $petugas->id,
    ]);

    LaporanMasalahAir::create([
        'kode_laporan' => 'LP-9002',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Pipa bocor',
        'wilayah' => 'RW 02',
        'lokasi' => 'Jl. Kenanga No. 5',
        'deskripsi' => 'Pipa bocor kecil',
        'tanggal_laporan' => now()->subDays(1),
        'status_laporan' => 'Menunggu',
        'prioritas' => null,
    ]);

    $response = $this->actingAs($admin)->getJson('/reports?status=Ditugaskan&prioritas=tinggi&q=Melati');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.kode_laporan', 'LP-9001')
        ->assertJsonPath('data.0.prioritas', 'Tinggi');
});

test('non admin cannot access GET /reports or PATCH /reports/{id}/priority', function () {
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

    $report = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-9003',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air berbau',
        'wilayah' => 'RW 03',
        'lokasi' => 'Jl. Mawar',
        'deskripsi' => 'Bau kaporit menyengat',
        'tanggal_laporan' => now(),
        'status_laporan' => 'Ditugaskan',
        'prioritas' => 'Rendah',
    ]);

    $this->actingAs($warga)->getJson('/reports')->assertForbidden();
    $this->actingAs($petugas)->getJson('/reports')->assertForbidden();
    $this->actingAs($petugas)->patchJson("/reports/{$report->laporan_id}/priority", [
        'prioritas' => 'Tinggi',
    ])->assertForbidden();
});

test('admin can update priority on accepted report and logs audit trail', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

    $report = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-9004',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Aliran mati',
        'wilayah' => 'RW 04',
        'lokasi' => 'Jl. Anggrek',
        'deskripsi' => 'Air mati total',
        'tanggal_laporan' => now(),
        'status_laporan' => 'Diproses',
        'prioritas' => 'Rendah',
        'admin_verifikator_id' => $admin->id,
        'petugas_id' => $petugas->id,
    ]);

    $response = $this->actingAs($admin)->patchJson("/reports/{$report->laporan_id}/priority", [
        'prioritas' => 'tinggi',
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.prioritas', 'Tinggi');

    expect($report->fresh()->prioritas)->toBe('Tinggi');
    expect(AuditLog::where('entitas_id', 'LP-9004')->where('aksi', 'Ubah Prioritas Laporan')->exists())->toBeTrue();
});

test('admin cannot set priority on menunggu, ditolak, or selesai reports', function (string $status) {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $report = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-9005-' . $status,
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 05',
        'lokasi' => 'Jl. Dahlia',
        'deskripsi' => 'Air keruh',
        'tanggal_laporan' => now(),
        'status_laporan' => $status,
        'prioritas' => null,
    ]);

    $this->actingAs($admin)
        ->patchJson("/reports/{$report->laporan_id}/priority", ['prioritas' => 'Tinggi'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['prioritas']);
})->with(['Menunggu', 'Ditolak', 'Selesai']);

test('admin web reports view shows reset filter and empty state when no results match', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $response = $this->actingAs($admin)->get('/reports?q=TidakAdaDataSepertiIni');

    $response->assertOk()
        ->assertSee('Reset Filter')
        ->assertSee('Tidak ada laporan yang cocok')
        ->assertSee('Hapus Filter');
});
