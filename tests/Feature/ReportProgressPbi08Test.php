<?php

use App\Models\AuditLog;
use App\Models\LaporanMasalahAir;
use App\Models\RiwayatPenanganan;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem as FilesystemContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function assignedPbi08Report(User $petugas, array $attributes = []): LaporanMasalahAir
{
    $owner = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    return LaporanMasalahAir::query()->create(array_merge([
        'user_id' => $owner->id,
        'titik_air_id' => null,
        'kategori_masalah' => 'Air keruh',
        'wilayah' => 'RW 01',
        'deskripsi' => 'Air terlihat keruh sejak pagi.',
        'lokasi' => ['latitude' => -6.2, 'longitude' => 106.8, 'alamat' => 'Jl. Melati No. 1'],
        'foto_laporan' => 'laporan/report.png',
        'tanggal_laporan' => now(),
        'status_laporan' => 'Ditugaskan',
        'petugas_id' => $petugas->id,
    ], $attributes));
}

function pbi08Payload(string $status = 'Diproses'): array
{
    return ['status' => $status, 'catatan' => 'Pemeriksaan dan penanganan dilakukan.'];
}

test('assigned officer can list assigned reports and view report detail with private photo links', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $assigned = assignedPbi08Report($petugas);
    assignedPbi08Report(User::factory()->create(['role' => 'petugas', 'is_active' => true]));

    $this->actingAs($petugas)->getJson(route('petugas.reports.index'))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.laporan_id', $assigned->laporan_id);

    $this->actingAs($petugas)->getJson(route('petugas.reports.show', $assigned->laporan_id))
        ->assertOk()
        ->assertJsonPath('data.foto_pelapor_url', route('petugas.reports.photo', $assigned->laporan_id));
});

test('assigned officer can update progress and persist history, status and activity log', function () {
    Storage::fake('local');
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas);

    $response = $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), pbi08Payload());

    $response->assertOk()->assertJsonPath('data.status_laporan', 'Diproses');
    $this->assertDatabaseHas('laporan_masalah_air', [
        'laporan_id' => $report->laporan_id,
        'status_laporan' => 'Diproses',
        'tanggal_selesai' => null,
    ]);
    $this->assertDatabaseHas('riwayat_penanganan', [
        'laporan_id' => $report->laporan_id,
        'petugas_id' => $petugas->id,
        'status_penanganan' => 'Diproses',
        'catatan' => 'Pemeriksaan dan penanganan dilakukan.',
        'foto_bukti' => null,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $petugas->id,
        'aksi' => 'Pembaruan Progres Laporan',
        'entitas' => 'laporan_masalah_air',
        'entitas_id' => $report->kode_laporan,
    ]);
});

test('assigned officer can finish report with evidence and completion timestamp', function () {
    Storage::fake('local');
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas);
    $payload = pbi08Payload('Selesai');
    $payload['foto_bukti'] = UploadedFile::fake()->image('bukti.png', 20, 20);

    $response = $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), $payload);

    $response->assertOk()
        ->assertJsonPath('data.status_laporan', 'Selesai')
        ->assertJsonPath('data.riwayat_terbaru.penanganan_id', RiwayatPenanganan::query()->where('laporan_id', $report->laporan_id)->value('penanganan_id'))
        ->assertJsonPath('data.riwayat_terbaru.tanggal_pembaruan', fn ($value) => is_string($value) && $value !== '')
        ->assertJsonPath('data.riwayat_terbaru.foto_bukti_url', route('petugas.reports.history-photo', [
            $report->laporan_id,
            RiwayatPenanganan::query()->where('laporan_id', $report->laporan_id)->value('penanganan_id'),
        ]));
    $report->refresh();
    expect($report->tanggal_selesai)->not->toBeNull();

    $history = RiwayatPenanganan::query()->where('laporan_id', $report->laporan_id)->firstOrFail();
    expect($history->foto_bukti)->toStartWith('bukti-penanganan/');
    Storage::disk('local')->assertExists($history->foto_bukti);
    $this->assertDatabaseHas('audit_logs', ['entitas_id' => $report->kode_laporan, 'aksi' => 'Pembaruan Progres Laporan']);
});

test('another officer cannot view or update a report assigned to someone else', function () {
    $assignee = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $other = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($assignee);

    $this->actingAs($other)->getJson(route('petugas.reports.show', $report->laporan_id))->assertNotFound();
    $this->actingAs($other)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), pbi08Payload())->assertNotFound();
    $this->assertDatabaseHas('laporan_masalah_air', ['laporan_id' => $report->laporan_id, 'status_laporan' => 'Ditugaskan']);
});

test('assigned officer can access report and history photos privately', function () {
    Storage::fake('local');
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $other = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $reportPath = UploadedFile::fake()->image('laporan.png')->store('laporan', 'local');
    $evidencePath = UploadedFile::fake()->image('bukti.png')->store('bukti-penanganan', 'local');
    $report = assignedPbi08Report($petugas, ['foto_laporan' => $reportPath]);
    $history = RiwayatPenanganan::query()->create([
        'laporan_id' => $report->laporan_id,
        'petugas_id' => $petugas->id,
        'tanggal_pembaruan' => now(),
        'status_penanganan' => 'Diproses',
        'catatan' => 'Pemeriksaan dimulai.',
        'foto_bukti' => $evidencePath,
    ]);

    $this->actingAs($petugas)->get(route('petugas.reports.photo', $report->laporan_id))
        ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $historyPhotoResponse = $this->actingAs($petugas)->get(route('petugas.reports.history-photo', [$report->laporan_id, $history->penanganan_id]));
    $historyPhotoResponse->assertOk();
    expect($historyPhotoResponse->headers->getCacheControlDirective('private'))->toBeTrue();
    expect($historyPhotoResponse->headers->getCacheControlDirective('no-store'))->toBeTrue();
    $this->actingAs($other)->get(route('petugas.reports.photo', $report->laporan_id))->assertNotFound();
});

test('warga and guests cannot access officer report endpoints', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas);
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $this->actingAs($warga)->getJson(route('petugas.reports.index'))->assertForbidden();
    $this->actingAs($warga)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), pbi08Payload())->assertForbidden();
    auth()->logout();
    $this->getJson(route('petugas.reports.index'))->assertUnauthorized();
});

test('empty notes and unsupported status are rejected', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas);

    $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), ['status' => 'Diproses', 'catatan' => '   '])
        ->assertUnprocessable()->assertJsonValidationErrors('catatan');
    $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), ['status' => 'Menunggu', 'catatan' => 'Catatan valid'])
        ->assertUnprocessable()->assertJsonValidationErrors('status');

    $this->assertDatabaseMissing('riwayat_penanganan', ['laporan_id' => $report->laporan_id]);
});

test('completed report cannot move back to processing', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas, ['status_laporan' => 'Selesai', 'tanggal_selesai' => now()]);

    $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), pbi08Payload())
        ->assertUnprocessable();
    $this->assertDatabaseMissing('riwayat_penanganan', ['laporan_id' => $report->laporan_id]);
});

test('completion requires a photo and rejects unsupported or oversized evidence', function () {
    Storage::fake('local');
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas);
    $url = route('petugas.reports.progress.update', $report->laporan_id);

    $this->actingAs($petugas)->patchJson($url, pbi08Payload('Selesai'))
        ->assertUnprocessable()->assertJsonValidationErrors('foto_bukti');
    $invalidType = pbi08Payload('Selesai');
    $invalidType['foto_bukti'] = UploadedFile::fake()->create('bukti.gif', 10, 'image/gif');
    $this->actingAs($petugas)->patchJson($url, $invalidType)->assertUnprocessable()->assertJsonValidationErrors('foto_bukti');
    $oversized = pbi08Payload('Selesai');
    $oversized['foto_bukti'] = UploadedFile::fake()->image('besar.png')->size(5121);
    $this->actingAs($petugas)->patchJson($url, $oversized)->assertUnprocessable()->assertJsonValidationErrors('foto_bukti');

    $this->assertDatabaseMissing('riwayat_penanganan', ['laporan_id' => $report->laporan_id]);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('failed private photo storage creates no report progress data', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas);
    $payload = pbi08Payload('Selesai');
    $payload['foto_bukti'] = UploadedFile::fake()->image('bukti.png', 20, 20);
    $disk = Mockery::mock(FilesystemContract::class);
    $disk->shouldReceive('putFileAs')->once()->andReturn(false);
    Storage::set('local', $disk);

    $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), $payload)
        ->assertInternalServerError();

    $throwingDisk = Mockery::mock(FilesystemContract::class);
    $throwingDisk->shouldReceive('putFileAs')->once()->andThrow(new RuntimeException('Storage unavailable.'));
    Storage::set('local', $throwingDisk);
    $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), $payload)
        ->assertInternalServerError();

    $this->assertDatabaseHas('laporan_masalah_air', ['laporan_id' => $report->laporan_id, 'status_laporan' => 'Ditugaskan']);
    $this->assertDatabaseMissing('riwayat_penanganan', ['laporan_id' => $report->laporan_id]);
    $this->assertDatabaseMissing('audit_logs', ['entitas_id' => $report->kode_laporan, 'aksi' => 'Pembaruan Progres Laporan']);
});

test('database failure rolls back report history and activity and removes uploaded evidence', function () {
    Storage::fake('local');
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas);
    $payload = pbi08Payload('Selesai');
    $payload['foto_bukti'] = UploadedFile::fake()->image('bukti.png', 20, 20);

    RiwayatPenanganan::creating(function (): void {
        throw new RuntimeException('Simulated persistence failure.');
    });

    try {
        $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), $payload)
            ->assertInternalServerError();
    } finally {
        RiwayatPenanganan::flushEventListeners();
    }

    $this->assertDatabaseHas('laporan_masalah_air', ['laporan_id' => $report->laporan_id, 'status_laporan' => 'Ditugaskan']);
    $this->assertDatabaseMissing('riwayat_penanganan', ['laporan_id' => $report->laporan_id]);
    $this->assertDatabaseMissing('audit_logs', ['entitas_id' => $report->kode_laporan, 'aksi' => 'Pembaruan Progres Laporan']);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('audit log failure rolls back history and report changes and removes uploaded evidence', function () {
    Storage::fake('local');
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas);
    $payload = pbi08Payload('Selesai');
    $payload['foto_bukti'] = UploadedFile::fake()->image('bukti.png', 20, 20);

    AuditLog::creating(function (): void {
        throw new RuntimeException('Simulated audit log failure.');
    });

    try {
        $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), $payload)
            ->assertInternalServerError();
    } finally {
        AuditLog::flushEventListeners();
    }

    $this->assertDatabaseHas('laporan_masalah_air', ['laporan_id' => $report->laporan_id, 'status_laporan' => 'Ditugaskan', 'tanggal_selesai' => null]);
    $this->assertDatabaseMissing('riwayat_penanganan', ['laporan_id' => $report->laporan_id]);
    $this->assertDatabaseMissing('audit_logs', ['entitas_id' => $report->kode_laporan, 'aksi' => 'Pembaruan Progres Laporan']);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('failed evidence cleanup after audit failure is logged with the path', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas);
    $payload = pbi08Payload('Selesai');
    $payload['foto_bukti'] = UploadedFile::fake()->image('bukti.png', 20, 20);
    $photoPath = 'bukti-penanganan/retained-proof.png';

    $disk = Mockery::mock(FilesystemContract::class);
    $disk->shouldReceive('putFileAs')->once()->andReturn($photoPath);
    $disk->shouldReceive('delete')->once()->with($photoPath)->andReturn(false);
    Storage::set('local', $disk);
    Log::spy();
    AuditLog::creating(function (): void {
        throw new RuntimeException('Simulated audit log failure.');
    });

    try {
        $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), $payload)
            ->assertInternalServerError();
    } finally {
        AuditLog::flushEventListeners();
    }

    Log::shouldHaveReceived('error')->withArgs(fn ($message, $context) =>
        $message === 'Failed to remove uploaded report evidence after progress transaction failed.'
        && ($context['photo_path'] ?? null) === $photoPath
    )->once();
    $this->assertDatabaseHas('laporan_masalah_air', ['laporan_id' => $report->laporan_id, 'status_laporan' => 'Ditugaskan']);
    $this->assertDatabaseMissing('riwayat_penanganan', ['laporan_id' => $report->laporan_id]);
});

test('reassignment before the locked read prevents the former officer from updating', function () {
    $petugasLama = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $petugasBaru = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugasLama);
    $payload = pbi08Payload('Selesai');
    $payload['foto_bukti'] = UploadedFile::fake()->image('bukti.png', 20, 20);
    $photoPath = 'bukti-penanganan/reassigned-proof.png';

    $disk = Mockery::mock(FilesystemContract::class);
    $disk->shouldReceive('putFileAs')->once()->andReturnUsing(function () use ($report, $petugasBaru, $photoPath) {
        LaporanMasalahAir::query()->whereKey($report->laporan_id)->update(['petugas_id' => $petugasBaru->id]);
        return $photoPath;
    });
    $disk->shouldReceive('delete')->once()->with($photoPath)->andReturn(true);
    Storage::set('local', $disk);

    $this->actingAs($petugasLama)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), $payload)
        ->assertNotFound();

    $this->assertDatabaseHas('laporan_masalah_air', [
        'laporan_id' => $report->laporan_id,
        'petugas_id' => $petugasBaru->id,
        'status_laporan' => 'Ditugaskan',
    ]);
    $this->assertDatabaseMissing('riwayat_penanganan', ['laporan_id' => $report->laporan_id]);
});

test('fresh completed status prevents an in-flight processing update from overwriting it', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $report = assignedPbi08Report($petugas);
    $payload = pbi08Payload('Diproses');
    // The optional upload creates a deterministic point for simulating a concurrent completion.
    $payload['foto_bukti'] = UploadedFile::fake()->image('catatan-progres.png', 20, 20);
    $photoPath = 'bukti-penanganan/stale-progress.png';

    $disk = Mockery::mock(FilesystemContract::class);
    $disk->shouldReceive('putFileAs')->once()->andReturnUsing(function () use ($report, $photoPath) {
        LaporanMasalahAir::query()->whereKey($report->laporan_id)->update([
            'status_laporan' => 'Selesai',
            'tanggal_selesai' => now(),
        ]);
        return $photoPath;
    });
    $disk->shouldReceive('delete')->once()->with($photoPath)->andReturn(true);
    Storage::set('local', $disk);

    $this->actingAs($petugas)->patchJson(route('petugas.reports.progress.update', $report->laporan_id), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('status');

    $this->assertDatabaseHas('laporan_masalah_air', ['laporan_id' => $report->laporan_id, 'status_laporan' => 'Selesai']);
    $this->assertDatabaseMissing('riwayat_penanganan', ['laporan_id' => $report->laporan_id]);
});
