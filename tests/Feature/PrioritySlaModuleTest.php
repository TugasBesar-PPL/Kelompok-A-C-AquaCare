<?php

use App\Models\AuditLog;
use App\Models\LaporanMasalahAir;
use App\Models\SlaRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can view priority sla page and default sla rules are seeded', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $response = $this->actingAs($admin)->get('/reports/priority-sla');

    $response->assertOk()
        ->assertSee('Manajemen Prioritas, SLA')
        ->assertSee('Jalankan Eskalasi Otomatis');

    expect(SlaRule::count())->toBe(3);
});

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

test('admin can update priority with required reason and recalculate sla deadline', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $report = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-8001',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Aliran mati',
        'wilayah' => 'RW 01',
        'lokasi' => 'Jl. Merdeka',
        'deskripsi' => 'Air mati total',
        'tanggal_laporan' => now()->subHours(2),
        'status_laporan' => 'Ditugaskan',
        'prioritas' => 'Rendah',
    ]);

    $this->actingAs($admin)
        ->patch("/reports/priority-sla/{$report->laporan_id}/priority", [
            'prioritas' => 'Tinggi',
            'alasan' => 'Dampak meluas ke satu RT.',
        ])
        ->assertRedirect('/reports/priority-sla');

    $report->refresh();
    expect($report->prioritas)->toBe('Tinggi');
    expect($report->batas_waktu_sla)->not->toBeNull();
    expect(AuditLog::where('entitas_id', 'LP-8001')->where('aksi', 'Ubah Prioritas Laporan')->exists())->toBeTrue();
});

test('auto escalation upgrades overdue report priority and logs audit', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $report = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-8002',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Pipa bocor',
        'wilayah' => 'RW 02',
        'lokasi' => 'Jl. Melati',
        'deskripsi' => 'Pipa bocor',
        'tanggal_laporan' => now()->subDays(5),
        'status_laporan' => 'Diproses',
        'prioritas' => 'Rendah',
        'batas_waktu_sla' => now()->subHours(2),
        'status_sla' => 'terlambat',
    ]);

    $this->actingAs($admin)
        ->post('/reports/priority-sla/escalate')
        ->assertRedirect('/reports/priority-sla');

    $report->refresh();
    expect($report->prioritas)->toBe('Sedang');
    expect($report->alasan_eskalasi)->not->toBeNull();
    expect(AuditLog::where('entitas_id', 'LP-8002')->where('aksi', 'Eskalasi Otomatis SLA')->exists())->toBeTrue();
});

test('admin can merge duplicate reports into parent report', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $parent = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-8003',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 03',
        'lokasi' => 'Jl. Kenanga 1',
        'deskripsi' => 'Air keruh',
        'tanggal_laporan' => now()->subHours(3),
        'status_laporan' => 'Ditugaskan',
        'prioritas' => 'Sedang',
    ]);

    $dup = LaporanMasalahAir::create([
        'kode_laporan' => 'LP-8004',
        'user_id' => $warga->id,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 03',
        'lokasi' => 'Jl. Kenanga 2',
        'deskripsi' => 'Air keruh juga',
        'tanggal_laporan' => now()->subHours(1),
        'status_laporan' => 'Menunggu',
    ]);

    $this->actingAs($admin)
        ->post('/reports/priority-sla/merge', [
            'parent_laporan_id' => $parent->laporan_id,
            'duplicate_ids' => [$dup->laporan_id],
        ])
        ->assertRedirect('/reports/priority-sla?tab=duplicates');

    $dup->refresh();
    expect($dup->is_duplikat)->toBeTrue();
    expect($dup->parent_laporan_id)->toBe($parent->laporan_id);
    expect(AuditLog::where('entitas_id', 'LP-8003')->where('aksi', 'Penggabungan Laporan Duplikat')->exists())->toBeTrue();
});
