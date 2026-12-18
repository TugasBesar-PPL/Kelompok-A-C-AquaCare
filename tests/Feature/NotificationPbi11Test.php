<?php

use App\Models\Notifikasi;
use App\Models\PengukuranKualitasAir;
use App\Models\TitikSumberAir;
use App\Models\User;
use App\Services\NotificationService;
use Database\Seeders\BakuMutuParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeNotificationUser(string $role, string $email): User
{
    return User::create([
        'name' => ucfirst($role) . ' Notif',
        'email' => $email,
        'password' => bcrypt('password123'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function makeNotificationWaterPoint(string $kode = 'ST-99', string $nama = 'Sumur Uji Notifikasi'): TitikSumberAir
{
    return TitikSumberAir::create([
        'kode_titik' => $kode,
        'nama' => $nama,
        'jenis' => 'Sumur Bor',
        'alamat' => 'Jl. Pengujian No. 10',
        'wilayah' => 'RW 05',
        'latitude' => -6.9175,
        'longitude' => 107.6191,
        'status_terkini' => 'Layak',
    ]);
}

test('guest and non-admin cannot access notifications endpoints', function () {
    $warga = makeNotificationUser('warga', 'warga_notif@example.com');
    $petugas = makeNotificationUser('petugas', 'petugas_notif@example.com');
    $point = makeNotificationWaterPoint();

    $notif = Notifikasi::create([
        'titik_air_id' => $point->titik_air_id,
        'status' => 'Tidak Layak',
        'pesan' => 'Peringatan uji akses',
        'is_read' => false,
    ]);

    $this->get('/notifications')->assertRedirect('/login');
    $this->getJson('/notifications')->assertUnauthorized();
    $this->patchJson("/notifications/{$notif->id}/read")->assertUnauthorized();

    $this->actingAs($warga)->get('/notifications')->assertForbidden();
    $this->actingAs($petugas)->get('/notifications')->assertForbidden();
    $this->actingAs($warga)->getJson('/notifications')->assertForbidden();
    $this->actingAs($petugas)->patchJson("/notifications/{$notif->id}/read")->assertForbidden();
    $this->actingAs($petugas)->patchJson('/notifications/read-all')->assertForbidden();
});

test('pbi04 triggers automatic notification only when measurement status is tidak layak', function () {
    $this->seed(BakuMutuParameterSeeder::class);

    $petugas = makeNotificationUser('petugas', 'petugas_ukur@aquacare.id');
    $point = makeNotificationWaterPoint('ST-51', 'Sumur Bor Uji PBI-11');

    // 1. Layak → tidak membuat notifikasi
    $this->actingAs($petugas)
        ->post('/monitoring/input', [
            'titik_air_id' => $point->titik_air_id,
            'tanggal_pengukuran' => now()->subHours(2)->format('Y-m-d H:i:s'),
            'ph' => 7.2,
            'kekeruhan' => 1.5,
            'tds' => 180,
            'suhu' => 25.0,
            'sisa_klor' => 0.35,
        ])
        ->assertRedirect();

    expect(Notifikasi::count())->toBe(0);

    // 2. Waspada → tidak membuat notifikasi
    $this->actingAs($petugas)
        ->post('/monitoring/input', [
            'titik_air_id' => $point->titik_air_id,
            'tanggal_pengukuran' => now()->subHour()->format('Y-m-d H:i:s'),
            'ph' => 6.2,
            'kekeruhan' => 6.5,
            'tds' => 250,
            'suhu' => 25.5,
            'sisa_klor' => 0.30,
        ])
        ->assertRedirect();

    expect(Notifikasi::count())->toBe(0);

    // 3. Tidak Layak → memicu notifikasi otomatis
    $this->actingAs($petugas)
        ->post('/monitoring/input', [
            'titik_air_id' => $point->titik_air_id,
            'tanggal_pengukuran' => now()->format('Y-m-d H:i:s'),
            'ph' => 4.8,
            'kekeruhan' => 15.0,
            'tds' => 1200,
            'suhu' => 27.0,
            'sisa_klor' => 0.02,
        ])
        ->assertRedirect();

    expect(Notifikasi::count())->toBe(1);

    $notif = Notifikasi::first();
    expect($notif)->not->toBeNull()
        ->and($notif->titik_air_id)->toBe($point->titik_air_id)
        ->and($notif->pengukuran_id)->not->toBeNull()
        ->and($notif->status)->toBe('Tidak Layak')
        ->and($notif->is_read)->toBeFalse()
        ->and($notif->pesan)->toContain('ST-51')
        ->and($notif->pesan)->toContain('Tidak Layak');
});

test('notification service ignores non-tidak-layak status and avoids duplicate per measurement', function () {
    $petugas = makeNotificationUser('petugas', 'petugas_svc@aquacare.id');
    $point = makeNotificationWaterPoint('ST-52', 'Sumur Service');
    $pengukuran = PengukuranKualitasAir::create([
        'titik_air_id' => $point->titik_air_id,
        'petugas_id' => $petugas->id,
        'tanggal_pengukuran' => now(),
        'ph' => 5.1,
        'kekeruhan' => 14.0,
        'tds' => 900,
        'suhu' => 28.0,
        'sisa_klor' => 0.05,
        'status_kelayakan' => 'Tidak Layak',
    ]);

    $service = app(NotificationService::class);

    expect($service->createNotification([
        'titik_air_id' => $point->titik_air_id,
        'status' => 'Waspada',
    ]))->toBeNull();

    $first = $service->createNotification([
        'water_point_id' => $point->titik_air_id,
        'measurement_id' => $pengukuran->pengukuran_id,
        'status' => 'Tidak Layak',
        'catatan' => 'pH sangat asam.',
    ]);

    $second = $service->createNotification([
        'water_point_id' => $point->titik_air_id,
        'measurement_id' => $pengukuran->pengukuran_id,
        'status' => 'Tidak Layak',
        'catatan' => 'Duplikat harus diabaikan.',
    ]);

    expect($first)->not->toBeNull()
        ->and($second->id)->toBe($first->id)
        ->and(Notifikasi::count())->toBe(1);
});

test('admin can list, filter by is_read, and mark notifications as read via web and api', function () {
    $admin = makeNotificationUser('admin', 'admin_notif@aquacare.id');
    $pointA = makeNotificationWaterPoint('ST-61', 'Sumur Utara');
    $pointB = makeNotificationWaterPoint('ST-62', 'Sumur Selatan');

    $unread = Notifikasi::create([
        'titik_air_id' => $pointA->titik_air_id,
        'status' => 'Tidak Layak',
        'pesan' => 'Peringatan ST-61 tidak layak.',
        'is_read' => false,
    ]);

    $read = Notifikasi::create([
        'titik_air_id' => $pointB->titik_air_id,
        'status' => 'Tidak Layak',
        'pesan' => 'Peringatan ST-62 sudah ditangani.',
        'is_read' => true,
        'read_at' => now()->subHour(),
    ]);

    // Web UI menampilkan list dan badge unread
    $this->actingAs($admin)
        ->get('/notifications')
        ->assertOk()
        ->assertViewIs('notifications.index')
        ->assertSee('Notifikasi Air Tidak Layak')
        ->assertSee('Peringatan ST-61 tidak layak.')
        ->assertSee('1 notifikasi');

    // JSON API tanpa filter mengembalikan seluruh data (2) dan unread_count (1)
    $this->actingAs($admin)
        ->getJson('/notifications')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('unread_count', 1)
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'water_point_id', 'pesan', 'is_read', 'created_at'],
            ],
            'unread_count',
        ]);

    // Filter is_read=0 hanya mengembalikan unread
    $this->actingAs($admin)
        ->getJson('/notifications?is_read=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $unread->id)
        ->assertJsonPath('data.0.is_read', false);

    // Filter is_read=1 hanya mengembalikan read
    $this->actingAs($admin)
        ->getJson('/notifications?is_read=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $read->id)
        ->assertJsonPath('data.0.is_read', true);

    // PATCH /notifications/{id}/read menandai notifikasi telah dibaca
    $this->actingAs($admin)
        ->patchJson("/notifications/{$unread->id}/read")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.is_read', true)
        ->assertJsonPath('unread_count', 0);

    $unread->refresh();
    expect($unread->is_read)->toBeTrue()
        ->and($unread->read_at)->not->toBeNull();

    // Dashboard summary ikut mencerminkan unread_count = 0
    $this->actingAs($admin)
        ->getJson('/dashboard/summary')
        ->assertOk()
        ->assertJsonPath('notifikasi_belum_dibaca', 0);
});

test('admin can mark all unread notifications as read and view empty state safely', function () {
    $admin = makeNotificationUser('admin', 'admin_empty_notif@aquacare.id');

    $this->actingAs($admin)
        ->get('/notifications')
        ->assertOk()
        ->assertSee('Belum ada notifikasi peringatan');

    $point = makeNotificationWaterPoint('ST-70', 'Sumur Timur');
    Notifikasi::create([
        'titik_air_id' => $point->titik_air_id,
        'status' => 'Tidak Layak',
        'pesan' => 'Peringatan batch 1',
        'is_read' => false,
    ]);

    $this->actingAs($admin)
        ->patch('/notifications/read-all')
        ->assertRedirect();

    expect(Notifikasi::unread()->count())->toBe(0);
});
