<?php

use App\Models\AuditLog;
use App\Models\LaporanMasalahAir;
use App\Models\SlaRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Automated Feature Test untuk PBI-16: Prioritas dan Pencarian Laporan
 */

// 1. Otorisasi & Akses Halaman
test('admin can access priority sla page and see summary cards', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $response = $this->actingAs($admin)->get('/reports/priority-sla');

    $response->assertOk()
        ->assertSee('Total Terlambat')
        ->assertSee('Mendekati Tenggat')
        ->assertSee('Aman')
        ->assertSee('Potensi Duplikat');
});

test('warga and petugas are forbidden from accessing PBI-16 endpoints', function () {
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

    foreach ([$warga, $petugas] as $user) {
        $this->actingAs($user)->get('/reports/priority-sla')->assertForbidden();
        $this->actingAs($user)->put('/reports/priority-sla/rules/tinggi', ['durasi_jam' => 5, 'persentase_peringatan' => 80])->assertForbidden();
        $this->actingAs($user)->post('/reports/priority-sla/escalate')->assertForbidden();
        $this->actingAs($user)->post('/reports/priority-sla/merge', [])->assertForbidden();
    }
});

test('guest is redirected to login when accessing priority sla', function () {
    $this->get('/reports/priority-sla')->assertRedirect('/login');
});

// 2. Pencarian & Filter Multi-Kriteria
test('admin can filter by status_sla, prioritas, kategori, wilayah, and keyword q', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $wargaA = User::factory()->create(['name' => 'Budi Pelapor', 'role' => 'warga', 'is_active' => true]);
    $wargaB = User::factory()->create(['name' => 'Siti Pelapor', 'role' => 'warga', 'is_active' => true]);

    LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7001',
        'user_id' => $wargaA->id,
        'kategori_masalah' => 'Aliran mati',
        'wilayah' => 'RW 01',
        'lokasi' => 'Jl. Cempaka',
        'deskripsi' => 'Air mati total',
        'tanggal_laporan' => now()->subDays(4),
        'status_laporan' => 'Ditugaskan',
        'prioritas' => 'Tinggi',
        'batas_waktu_sla' => now()->subHours(5),
        'status_sla' => 'terlambat',
    ]);

    LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7002',
        'user_id' => $wargaB->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 02',
        'lokasi' => 'Jl. Melati',
        'deskripsi' => 'Air sedikit keruh',
        'tanggal_laporan' => now()->subHours(1),
        'status_laporan' => 'Diproses',
        'prioritas' => 'Rendah',
        'batas_waktu_sla' => now()->addHours(70),
        'status_sla' => 'aman',
    ]);

    $this->actingAs($admin)
        ->get('/reports/priority-sla?status_sla=terlambat&prioritas=tinggi&kategori=Aliran+mati&wilayah=RW+01&q=Budi')
        ->assertOk()
        ->assertSee('LP-7001')
        ->assertDontSee('LP-7002');
});

// 3. Aturan SLA (Atur SLA)
test('admin can update sla rule and audit log is recorded', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->put('/reports/priority-sla/rules/tinggi', [
            'durasi_jam' => 4,
            'persentase_peringatan' => 75,
        ])
        ->assertRedirect('/reports/priority-sla');

    expect(SlaRule::where('prioritas', 'tinggi')->first()->durasi_jam)->toBe(4);
    expect(AuditLog::where('aksi', 'Ubah Aturan SLA')->exists())->toBeTrue();
});

test('sla rule update rejects invalid durasi_jam', function ($invalidHours) {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->put('/reports/priority-sla/rules/tinggi', [
            'durasi_jam' => $invalidHours,
            'persentase_peringatan' => 80,
        ])
        ->assertSessionHasErrors(['durasi_jam']);
})->with(['', 0, -5]);

// 4. Ubah Prioritas Manual & Perhitungan Ulang SLA
test('admin can update priority with reason and recalculate sla deadline', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $report = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7003',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Pipa bocor',
        'wilayah' => 'RW 03',
        'lokasi' => 'Jl. Anggrek',
        'deskripsi' => 'Pipa bocor besar',
        'tanggal_laporan' => now()->subHours(1),
        'status_laporan' => 'Ditugaskan',
        'prioritas' => 'Rendah',
    ]);

    $this->actingAs($admin)
        ->patch("/reports/priority-sla/{$report->laporan_id}/priority", [
            'prioritas' => 'Tinggi',
            'alasan' => 'Berdampak ke fasilitas umum.',
        ])
        ->assertRedirect('/reports/priority-sla');

    $report->refresh();
    expect($report->prioritas)->toBe('Tinggi');
    expect($report->batas_waktu_sla)->not->toBeNull();
    expect(AuditLog::where('entitas_id', 'LP-7003')->where('aksi', 'Ubah Prioritas Laporan')->exists())->toBeTrue();
});

test('priority update requires alasan', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $report = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7004',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 04',
        'lokasi' => 'Jl. Dahlia',
        'deskripsi' => 'Air keruh',
        'tanggal_laporan' => now(),
        'status_laporan' => 'Diproses',
        'prioritas' => 'Rendah',
    ]);

    $this->actingAs($admin)
        ->patch("/reports/priority-sla/{$report->laporan_id}/priority", [
            'prioritas' => 'Tinggi',
            'alasan' => '',
        ])
        ->assertSessionHasErrors(['alasan']);
});

test('priority update rejects menunggu, ditolak, and selesai reports', function (string $status) {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $report = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7005-' . $status,
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 05',
        'lokasi' => 'Jl. Kenanga',
        'deskripsi' => 'Air keruh',
        'tanggal_laporan' => now(),
        'status_laporan' => $status,
    ]);

    $this->actingAs($admin)
        ->patch("/reports/priority-sla/{$report->laporan_id}/priority", [
            'prioritas' => 'Tinggi',
            'alasan' => 'Alasan valid untuk uji.',
        ])
        ->assertSessionHasErrors(['prioritas']);
})->with(['Menunggu', 'Ditolak', 'Selesai']);

// 5. Eskalasi Otomatis
test('auto escalation upgrades overdue reports and skips safe or selesai reports', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $overdueRendah = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7006',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 01',
        'lokasi' => 'Jl. A',
        'deskripsi' => 'Terlambat rendah',
        'tanggal_laporan' => now()->subDays(5),
        'status_laporan' => 'Ditugaskan',
        'prioritas' => 'Rendah',
        'batas_waktu_sla' => now()->subHours(2),
        'status_sla' => 'terlambat',
    ]);

    $overdueSedang = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7007',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Pipa bocor',
        'wilayah' => 'RW 02',
        'lokasi' => 'Jl. B',
        'deskripsi' => 'Terlambat sedang',
        'tanggal_laporan' => now()->subDays(3),
        'status_laporan' => 'Diproses',
        'prioritas' => 'Sedang',
        'batas_waktu_sla' => now()->subHours(1),
        'status_sla' => 'terlambat',
    ]);

    $safeReport = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7008',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air berbau',
        'wilayah' => 'RW 03',
        'lokasi' => 'Jl. C',
        'deskripsi' => 'Masih aman',
        'tanggal_laporan' => now(),
        'status_laporan' => 'Ditugaskan',
        'prioritas' => 'Rendah',
        'batas_waktu_sla' => now()->addHours(50),
        'status_sla' => 'aman',
    ]);

    $selesaiReport = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7009',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Aliran mati',
        'wilayah' => 'RW 04',
        'lokasi' => 'Jl. D',
        'deskripsi' => 'Sudah selesai',
        'tanggal_laporan' => now()->subDays(6),
        'status_laporan' => 'Selesai',
        'prioritas' => 'Rendah',
        'batas_waktu_sla' => now()->subDays(1),
        'status_sla' => 'terlambat',
    ]);

    $this->actingAs($admin)
        ->post('/reports/priority-sla/escalate')
        ->assertRedirect('/reports/priority-sla');

    expect($overdueRendah->fresh()->prioritas)->toBe('Sedang');
    expect($overdueRendah->fresh()->alasan_eskalasi)->not->toBeNull();
    expect($overdueSedang->fresh()->prioritas)->toBe('Tinggi');
    expect($safeReport->fresh()->prioritas)->toBe('Rendah');
    expect($selesaiReport->fresh()->prioritas)->toBe('Rendah');
    expect(AuditLog::where('aksi', 'Eskalasi Otomatis SLA')->count())->toBe(2);
});

// 6. Deteksi & Penggabungan Laporan Duplikat (Merge)
test('admin can detect and merge duplicate reports and cannot merge report with itself', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $parent = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7010',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 06',
        'lokasi' => 'Jl. Flamboyan 1',
        'deskripsi' => 'Air keruh utama',
        'tanggal_laporan' => now()->subHours(3),
        'status_laporan' => 'Ditugaskan',
        'prioritas' => 'Sedang',
    ]);

    $dup = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-7011',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 06',
        'lokasi' => 'Jl. Flamboyan 2',
        'deskripsi' => 'Air keruh duplikat',
        'tanggal_laporan' => now()->subHours(1),
        'status_laporan' => 'Menunggu',
    ]);

    // Validasi menolak penggabungan dengan dirinya sendiri
    $this->actingAs($admin)
        ->post('/reports/priority-sla/merge', [
            'parent_laporan_id' => $parent->laporan_id,
            'duplicate_ids' => [$parent->laporan_id],
        ])
        ->assertSessionHasErrors(['duplicate_ids.0']);

    // Penggabungan valid
    $this->actingAs($admin)
        ->post('/reports/priority-sla/merge', [
            'parent_laporan_id' => $parent->laporan_id,
            'duplicate_ids' => [$dup->laporan_id],
        ])
        ->assertRedirect('/reports/priority-sla?tab=duplicates');

    $dup->refresh();
    expect($dup->is_duplikat)->toBeTrue();
    expect($dup->parent_laporan_id)->toBe($parent->laporan_id);
    expect(AuditLog::where('entitas_id', 'LP-7010')->where('aksi', 'Penggabungan Laporan Duplikat')->exists())->toBeTrue();
});
