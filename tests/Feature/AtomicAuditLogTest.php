<?php

use App\Models\AuditLog;
use App\Models\LaporanMasalahAir;
use App\Models\SlaRule;
use App\Models\User;
use App\Services\PrioritySlaService;
use App\Services\VerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function atomicAuditReport(array $attributes = []): LaporanMasalahAir
{
    $owner = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    return LaporanMasalahAir::query()->create(array_merge([
        'user_id' => $owner->id,
        'titik_air_id' => null,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 01',
        'deskripsi' => 'Air terlihat keruh sejak pagi.',
        'lokasi' => ['latitude' => -6.2, 'longitude' => 106.8, 'alamat' => 'Jl. Melati No. 1'],
        'foto_laporan' => 'laporan/atomic-audit.png',
        'tanggal_laporan' => now(),
        'status_laporan' => 'Menunggu',
    ], $attributes));
}

function failNextAuditLogCreation(): void
{
    AuditLog::creating(static function (): void {
        throw new RuntimeException('Simulated audit log failure.');
    });
}

test('verification status is rolled back when audit log creation fails', function () {
    $admin = User::factory()->admin()->create(['is_active' => true]);
    $officer = User::factory()->petugas()->create(['is_active' => true]);
    $report = atomicAuditReport();
    failNextAuditLogCreation();

    try {
        app(VerificationService::class)->verifyReport($report, [
            'keputusan' => 'diterima',
            'officer_id' => $officer->id,
            'prioritas' => 'Tinggi',
        ], $admin->id);
        $this->fail('Expected audit log failure was not thrown.');
    } catch (RuntimeException $exception) {
        $this->assertSame('Simulated audit log failure.', $exception->getMessage());
    } finally {
        AuditLog::flushEventListeners();
    }

    $this->assertDatabaseHas('laporan_masalah_air', [
        'laporan_id' => $report->laporan_id,
        'status_laporan' => 'Menunggu',
        'admin_verifikator_id' => null,
        'petugas_id' => null,
    ]);
    $this->assertDatabaseCount('audit_logs', 0);
});

test('verification rejection is rolled back when audit log creation fails', function () {
    $admin = User::factory()->admin()->create(['is_active' => true]);
    $report = atomicAuditReport();
    failNextAuditLogCreation();

    try {
        app(VerificationService::class)->verifyReport($report, [
            'keputusan' => 'ditolak',
            'alasan_penolakan' => 'Informasi lokasi tidak cukup.',
        ], $admin->id);
        $this->fail('Expected audit log failure was not thrown.');
    } catch (RuntimeException $exception) {
        $this->assertSame('Simulated audit log failure.', $exception->getMessage());
    } finally {
        AuditLog::flushEventListeners();
    }

    $this->assertDatabaseHas('laporan_masalah_air', [
        'laporan_id' => $report->laporan_id,
        'status_laporan' => 'Menunggu',
        'admin_verifikator_id' => null,
        'catatan_verifikasi' => null,
    ]);
    $this->assertDatabaseCount('audit_logs', 0);
});

test('report priority and SLA fields are rolled back when audit log creation fails', function () {
    $admin = User::factory()->admin()->create(['is_active' => true]);
    $report = atomicAuditReport([
        'status_laporan' => 'Diproses',
        'prioritas' => 'Rendah',
        'tanggal_ditugaskan' => now()->subHours(2),
        'status_sla' => 'aman',
        'skor_urgensi' => 7,
    ]);
    failNextAuditLogCreation();

    try {
        app(PrioritySlaService::class)->updatePriorityWithReason($report, 'Tinggi', 'Risiko kesehatan meningkat.', $admin->id);
        $this->fail('Expected audit log failure was not thrown.');
    } catch (RuntimeException $exception) {
        $this->assertSame('Simulated audit log failure.', $exception->getMessage());
    } finally {
        AuditLog::flushEventListeners();
    }

    $this->assertDatabaseHas('laporan_masalah_air', [
        'laporan_id' => $report->laporan_id,
        'prioritas' => 'Rendah',
        'status_sla' => 'aman',
        'skor_urgensi' => 7,
    ]);
    $this->assertDatabaseCount('sla_rules', 0);
    $this->assertDatabaseCount('audit_logs', 0);
});

test('SLA rule update is rolled back when audit log creation fails', function () {
    $admin = User::factory()->admin()->create(['is_active' => true]);
    failNextAuditLogCreation();

    try {
        app(PrioritySlaService::class)->updateRule('tinggi', 10, 90, $admin->id);
        $this->fail('Expected audit log failure was not thrown.');
    } catch (RuntimeException $exception) {
        $this->assertSame('Simulated audit log failure.', $exception->getMessage());
    } finally {
        AuditLog::flushEventListeners();
    }

    $this->assertDatabaseCount('sla_rules', 0);
    $this->assertDatabaseCount('audit_logs', 0);
});

test('automatic SLA escalation is rolled back when audit log creation fails', function () {
    $admin = User::factory()->admin()->create(['is_active' => true]);
    $report = atomicAuditReport([
        'status_laporan' => 'Diproses',
        'prioritas' => 'Rendah',
        'tanggal_ditugaskan' => now()->subDays(4),
        'batas_waktu_sla' => now()->subDay(),
        'status_sla' => 'terlambat',
        'skor_urgensi' => 7,
    ]);
    failNextAuditLogCreation();

    try {
        app(PrioritySlaService::class)->runAutoEscalation($admin->id);
        $this->fail('Expected audit log failure was not thrown.');
    } catch (RuntimeException $exception) {
        $this->assertSame('Simulated audit log failure.', $exception->getMessage());
    } finally {
        AuditLog::flushEventListeners();
    }

    $this->assertDatabaseHas('laporan_masalah_air', [
        'laporan_id' => $report->laporan_id,
        'prioritas' => 'Rendah',
        'status_sla' => 'terlambat',
        'skor_urgensi' => 7,
        'alasan_eskalasi' => null,
    ]);
    $this->assertDatabaseCount('sla_rules', 0);
    $this->assertDatabaseCount('audit_logs', 0);
});
