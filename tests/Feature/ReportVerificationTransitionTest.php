<?php

use App\Models\LaporanMasalahAir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function verificationTransitionReport(string $status, ?int $petugasId = null): LaporanMasalahAir
{
    $owner = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    return LaporanMasalahAir::query()->create([
        'user_id' => $owner->id,
        'titik_air_id' => null,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 03',
        'deskripsi' => 'Air terlihat keruh.',
        'lokasi' => ['latitude' => -6.2, 'longitude' => 106.8, 'alamat' => 'Jl. Melati'],
        'foto_laporan' => 'laporan/verification-transition.png',
        'tanggal_laporan' => now()->subDay(),
        'status_laporan' => $status,
        'prioritas' => $status === 'Menunggu' ? null : 'Tinggi',
        'petugas_id' => $petugasId,
        'admin_verifikator_id' => $status === 'Menunggu' ? null : $owner->id,
        'catatan_verifikasi' => $status === 'Menunggu' ? null : 'Catatan sebelumnya',
        'tanggal_ditugaskan' => in_array($status, ['Ditugaskan', 'Diproses', 'Selesai'], true) ? now()->subHours(4) : null,
        'tanggal_selesai' => $status === 'Selesai' ? now()->subHour() : null,
    ]);
}

test('admin can accept a report that is waiting for verification', function () {
    $admin = User::factory()->admin()->create(['is_active' => true]);
    $officer = User::factory()->petugas()->create(['is_active' => true]);
    $report = verificationTransitionReport('Menunggu');

    $this->actingAs($admin)
        ->patchJson(route('reports.verification.update', $report->laporan_id), [
            'keputusan' => 'diterima',
            'officer_id' => $officer->id,
            'prioritas' => 'Tinggi',
        ])
        ->assertOk()
        ->assertJsonPath('data.status_laporan', 'Ditugaskan')
        ->assertJsonPath('data.petugas_id', $officer->id);

    $this->assertDatabaseHas('laporan_masalah_air', [
        'laporan_id' => $report->laporan_id,
        'status_laporan' => 'Ditugaskan',
        'petugas_id' => $officer->id,
        'admin_verifikator_id' => $admin->id,
        'prioritas' => 'Tinggi',
    ]);
    $this->assertDatabaseCount('audit_logs', 1);
});

test('admin can reject a report that is waiting for verification', function () {
    $admin = User::factory()->admin()->create(['is_active' => true]);
    $report = verificationTransitionReport('Menunggu');

    $this->actingAs($admin)
        ->patchJson(route('reports.verification.update', $report->laporan_id), [
            'keputusan' => 'ditolak',
            'alasan_penolakan' => 'Informasi lokasi tidak cukup.',
        ])
        ->assertOk()
        ->assertJsonPath('data.status_laporan', 'Ditolak');

    $this->assertDatabaseHas('laporan_masalah_air', [
        'laporan_id' => $report->laporan_id,
        'status_laporan' => 'Ditolak',
        'petugas_id' => null,
        'admin_verifikator_id' => $admin->id,
        'catatan_verifikasi' => 'Informasi lokasi tidak cukup.',
    ]);
    $this->assertDatabaseCount('audit_logs', 1);
});

test('reports outside Menunggu cannot be verified again', function (string $status) {
    $admin = User::factory()->admin()->create(['is_active' => true]);
    $officer = User::factory()->petugas()->create(['is_active' => true]);
    $assignedOfficerId = in_array($status, ['Ditugaskan', 'Diproses', 'Selesai'], true)
        ? $officer->id
        : null;
    $report = verificationTransitionReport($status, $assignedOfficerId);
    $before = DB::table('laporan_masalah_air')
        ->where('laporan_id', $report->laporan_id)
        ->first();
    $auditCountBefore = DB::table('audit_logs')->count();

    $this->actingAs($admin)
        ->patchJson(route('reports.verification.update', $report->laporan_id), [
            'keputusan' => 'diterima',
            'officer_id' => $officer->id,
            'prioritas' => 'Rendah',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status_laporan');

    $after = DB::table('laporan_masalah_air')
        ->where('laporan_id', $report->laporan_id)
        ->first();

    expect((array) $after)->toBe((array) $before);
    expect(DB::table('audit_logs')->count())->toBe($auditCountBefore);
})->with(['Ditolak', 'Ditugaskan', 'Diproses', 'Selesai']);
