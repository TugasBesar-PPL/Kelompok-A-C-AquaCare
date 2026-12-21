<?php

namespace Tests\Feature;

use App\Models\TitikSumberAir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaterPointMapTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;
    private User $petugas;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warga = User::create([
            'name' => 'Warga Peta',
            'email' => 'warga-peta@aquacare.test',
            'password' => bcrypt('password123'),
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->petugas = User::create([
            'name' => 'Petugas Peta',
            'email' => 'petugas-peta@aquacare.test',
            'password' => bcrypt('password123'),
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Peta',
            'email' => 'admin-peta@aquacare.test',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        TitikSumberAir::create([
            'kode_titik' => 'ST-01',
            'nama' => 'Sumur Bor RW 01',
            'jenis' => 'Sumur Bor',
            'alamat' => 'Jl. Melati No. 1',
            'wilayah' => 'RW 01',
            'latitude' => -6.974521,
            'longitude' => 107.630124,
            'status_terkini' => 'Layak',
        ]);

        TitikSumberAir::create([
            'kode_titik' => 'ST-02',
            'nama' => 'Sumur Gali RW 02',
            'jenis' => 'Sumur Gali',
            'alamat' => 'Jl. Anggrek No. 2',
            'wilayah' => 'RW 02',
            'latitude' => -6.975100,
            'longitude' => 107.631200,
            'status_terkini' => 'Tidak Layak',
        ]);
    }

    public function test_guest_cannot_access_map_page_or_api(): void
    {
        $this->get('/peta-titik-air')->assertRedirect('/login');
        $this->getJson('/api/map/water-points')->assertUnauthorized();
    }

    public function test_authenticated_roles_can_view_map_page(): void
    {
        foreach ([$this->warga, $this->petugas, $this->admin] as $user) {
            $this->actingAs($user)
                ->get('/peta-titik-air')
                ->assertOk()
                ->assertSee('Peta Sebaran Titik Air')
                ->assertSee('Sumur Bor RW 01')
                ->assertSee('Sumur Gali RW 02');
        }
    }

    public function test_map_api_returns_points_and_filters_by_status_and_wilayah(): void
    {
        $response = $this->actingAs($this->warga)
            ->getJson('/api/map/water-points?status=Layak&wilayah=RW+01');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Sumur Bor RW 01')
            ->assertJsonPath('data.0.status_terkini', 'Layak');
    }

    public function test_map_page_shows_empty_state_when_filter_matches_nothing(): void
    {
        $this->actingAs($this->admin)
            ->get('/peta-titik-air?status=Waspada&wilayah=RW+99')
            ->assertOk()
            ->assertSee('Tidak ada titik sumber air yang sesuai dengan filter.');
    }

    public function test_map_api_returns_expected_json_structure_and_filters_belum_diuji(): void
    {
        TitikSumberAir::create([
            'kode_titik' => 'ST-03',
            'nama' => 'PDAM RW 03',
            'jenis' => 'PDAM',
            'alamat' => 'Jl. Dahlia No. 3',
            'wilayah' => 'RW 03',
            'latitude' => -6.976000,
            'longitude' => 107.632000,
            'status_terkini' => 'Belum Diuji',
        ]);

        $response = $this->actingAs($this->petugas)
            ->getJson('/api/map/water-points?status=Belum+Diuji');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'titik_air_id',
                        'kode_titik',
                        'nama',
                        'jenis',
                        'alamat',
                        'wilayah',
                        'latitude',
                        'longitude',
                        'status_terkini',
                    ],
                ],
            ])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_titik', 'ST-03');
    }

    public function test_map_api_supports_keyword_search_q(): void
    {
        $response = $this->actingAs($this->warga)
            ->getJson('/api/map/water-points?q=Anggrek');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_titik', 'ST-02');
    }
}
