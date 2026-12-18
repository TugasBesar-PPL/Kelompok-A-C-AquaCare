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
