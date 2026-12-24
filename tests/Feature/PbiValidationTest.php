<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\TitikSumberAir;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PbiValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::create([
            'name' => 'Admin PBI Validation',
            'email' => 'admin-validation@aquacare.test',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);
    }

    // ==========================================
    // 1. PBI-01: Validasi WaterPoint (Web & API)
    // ==========================================

    public function test_pbi01_web_store_fails_when_required_fields_are_missing(): void
    {
        $response = $this->post('/admin/water-points', []);
        $response->assertSessionHasErrors(['nama', 'jenis', 'alamat', 'wilayah', 'latitude', 'longitude']);
    }

    public function test_pbi01_web_store_fails_when_coordinates_are_out_of_range(): void
    {
        $response = $this->post('/admin/water-points', [
            'nama' => 'Titik Uji',
            'jenis' => 'Sumur Bor',
            'alamat' => 'Jl. Uji No. 1',
            'wilayah' => 'RW 01',
            'latitude' => 95.0, // Di luar rentang -90..90
            'longitude' => 200.0, // Di luar rentang -180..180
        ]);

        $response->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_pbi01_api_store_returns_json_422_on_validation_failure(): void
    {
        $response = $this->postJson('/api/water-points', [
            'nama' => 'Titik Air API',
            // Field wajib lainnya dikosongkan
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['jenis', 'alamat', 'wilayah', 'latitude', 'longitude']
            ]);
    }

    public function test_pbi01_store_succeeds_with_valid_data(): void
    {
        $response = $this->post('/admin/water-points', [
            'nama' => 'Sumur Bor Baru Uji Validasi',
            'jenis' => 'Sumur Bor',
            'alamat' => 'Jl. Sukamaju No. 10',
            'wilayah' => 'RW 09',
            'latitude' => -6.9123456,
            'longitude' => 107.6123456,
        ]);

        $response->assertRedirect('/admin/water-points');
        $this->assertDatabaseHas('titik_sumber_air', [
            'nama' => 'Sumur Bor Baru Uji Validasi',
            'wilayah' => 'RW 09',
        ]);
    }

    // ==========================================
    // 2. PBI-12: Validasi Announcement (Web & API)
    // ==========================================

    public function test_pbi12_web_store_fails_when_required_fields_missing(): void
    {
        $response = $this->post('/admin/announcements', []);
        $response->assertSessionHasErrors(['judul', 'isi', 'kategori']);
    }

    public function test_pbi12_fails_when_category_is_invalid(): void
    {
        $response = $this->post('/admin/announcements', [
            'judul' => 'Judul Artikel',
            'isi' => 'Konten artikel penjelasan kualitas air.',
            'kategori' => 'kategori_ilegal', // Bukan edukasi/pengumuman
        ]);

        $response->assertSessionHasErrors(['kategori']);
    }

    public function test_pbi12_api_store_returns_json_422_on_validation_failure(): void
    {
        $response = $this->postJson('/api/announcements', [
            'judul' => 'Judul API Saja',
            // 'isi' dan 'kategori' kosong
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['isi', 'kategori']
            ]);
    }

    public function test_pbi12_store_succeeds_with_valid_data(): void
    {
        $response = $this->post('/admin/announcements', [
            'judul' => 'Panduan Sanitasi Air Sumur Gali',
            'isi' => 'Berikut langkah menjaga kebersihan sumur...',
            'kategori' => 'edukasi',
            'status_publikasi' => 'published',
        ]);

        $response->assertRedirect('/admin/announcements');
        $this->assertDatabaseHas('pengumuman', [
            'judul' => 'Panduan Sanitasi Air Sumur Gali',
            'kategori' => 'edukasi',
        ]);
    }

    public function test_pbi12_portal_warga_only_displays_published_content(): void
    {
        // 1. Buat konten Published
        Pengumuman::create([
            'admin_id' => 1,
            'judul' => 'Artikel Published Terlihat',
            'isi' => 'Isi artikel ini dapat dibaca warga.',
            'kategori' => 'edukasi',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now(),
        ]);

        // 2. Buat konten Draft
        Pengumuman::create([
            'admin_id' => 1,
            'judul' => 'Artikel Draft Tersembunyi',
            'isi' => 'Isi artikel ini masih draft.',
            'kategori' => 'edukasi',
            'status_publikasi' => 'draft',
            'tanggal_publikasi' => now(),
        ]);

        // 3. Akses portal warga
        $response = $this->get('/edukasi');
        $response->assertStatus(200);
        $response->assertSee('Artikel Published Terlihat');
        $response->assertDontSee('Artikel Draft Tersembunyi');
    }

    public function test_water_point_management_routes_reject_non_admin_roles(): void
    {
        $petugas = User::create([
            'name' => 'Petugas PBI Validation',
            'email' => 'petugas-validation@aquacare.test',
            'password' => bcrypt('password123'),
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->actingAs($petugas)
            ->get('/admin/water-points')
            ->assertForbidden();

        $this->actingAs($petugas)
            ->postJson('/api/water-points', [])
            ->assertForbidden();
    }

    public function test_public_announcement_api_does_not_expose_drafts(): void
    {
        Pengumuman::create([
            'admin_id' => 1,
            'judul' => 'Draft Rahasia API',
            'isi' => 'Konten draft internal.',
            'kategori' => 'edukasi',
            'status_publikasi' => 'draft',
            'tanggal_publikasi' => now(),
        ]);

        auth()->logout();

        $this->getJson('/api/announcements')
            ->assertOk()
            ->assertDontSee('Draft Rahasia API');
    }

    public function test_pbi12_portal_warga_can_search_published_content(): void
    {
        Pengumuman::create([
            'admin_id' => 1,
            'judul' => 'Panduan Filtrasi Air Sumur',
            'isi' => 'Gunakan karbon aktif untuk menyaring bau.',
            'kategori' => 'edukasi',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now(),
        ]);

        Pengumuman::create([
            'admin_id' => 1,
            'judul' => 'Perbaikan Pipa Utama RW 04',
            'isi' => 'Aliran dihentikan sementara.',
            'kategori' => 'pengumuman',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now(),
        ]);

        $this->get('/edukasi?q=Filtrasi')
            ->assertOk()
            ->assertSee('Panduan Filtrasi Air Sumur')
            ->assertDontSee('Perbaikan Pipa Utama RW 04');
    }

    public function test_pbi01_water_point_detail_html_route_is_absent_and_json_detail_remains_available(): void
    {
        $point = TitikSumberAir::create([
            'kode_titik' => 'ST-93',
            'nama' => 'Titik Detail API',
            'jenis' => 'Sumur Bor',
            'alamat' => 'Jl. Detail No. 1',
            'wilayah' => 'RW 11',
            'latitude' => -6.9123,
            'longitude' => 107.6123,
            'status_terkini' => 'Belum Diuji',
        ]);

        $this->get('/admin/water-points/' . $point->titik_air_id)
            ->assertNotFound();

        $this->getJson('/api/water-points/' . $point->titik_air_id)
            ->assertOk()
            ->assertJsonPath('data.nama', 'Titik Detail API');
    }

    public function test_pbi12_announcement_detail_html_route_is_absent_and_json_detail_remains_available(): void
    {
        $announcement = Pengumuman::create([
            'admin_id' => User::query()->where('role', 'admin')->value('id'),
            'judul' => 'Detail Pengumuman API',
            'isi' => 'Konten detail pengumuman untuk endpoint JSON.',
            'kategori' => 'edukasi',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now(),
        ]);

        $this->get('/edukasi/' . $announcement->pengumuman_id)
            ->assertNotFound();

        $this->getJson('/api/announcements/' . $announcement->pengumuman_id)
            ->assertOk()
            ->assertJsonPath('data.judul', 'Detail Pengumuman API');
    }

    public function test_pbi01_admin_can_filter_water_points_by_wilayah_and_status(): void
    {
        TitikSumberAir::create([
            'kode_titik' => 'ST-91',
            'nama' => 'Sumur Filter Layak',
            'jenis' => 'Sumur Bor',
            'alamat' => 'Jl. Mawar No. 1',
            'wilayah' => 'RW 08',
            'latitude' => -6.974500,
            'longitude' => 107.630100,
            'status_terkini' => 'Layak',
        ]);

        TitikSumberAir::create([
            'kode_titik' => 'ST-92',
            'nama' => 'Sumur Filter Waspada',
            'jenis' => 'Sumur Gali',
            'alamat' => 'Jl. Mawar No. 2',
            'wilayah' => 'RW 09',
            'latitude' => -6.975500,
            'longitude' => 107.631100,
            'status_terkini' => 'Waspada',
        ]);

        $this->get('/admin/water-points?wilayah=RW+08&status=Layak')
            ->assertOk()
            ->assertSee('Sumur Filter Layak')
            ->assertDontSee('Sumur Filter Waspada');
    }

    public function test_pbi12_portal_warga_ignores_whitespace_only_search(): void
    {
        Pengumuman::create([
            'admin_id' => 1,
            'judul' => 'Edukasi Sanitasi Rumah',
            'isi' => 'Menjaga saluran air tetap bersih.',
            'kategori' => 'edukasi',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now(),
        ]);

        $this->get('/edukasi?q=+++')
            ->assertOk()
            ->assertSee('Edukasi Sanitasi Rumah');
    }

    public function test_pbi01_cannot_delete_water_point_with_measurements(): void
    {
        $point = TitikSumberAir::create([
            'kode_titik' => 'ST-99',
            'nama' => 'Sumur Ada Pengukuran',
            'jenis' => 'Sumur Bor',
            'alamat' => 'Jl. Melati No. 99',
            'wilayah' => 'RW 10',
            'latitude' => -6.974500,
            'longitude' => 107.630100,
            'status_terkini' => 'Layak',
        ]);

        \Illuminate\Support\Facades\DB::table('pengukuran_kualitas_air')->insert([
            'titik_air_id' => $point->titik_air_id,
            'petugas_id' => 1,
            'tanggal_pengukuran' => now(),
            'ph' => 7.0,
            'kekeruhan' => 1.5,
            'tds' => 200,
            'suhu' => 26.0,
            'sisa_klor' => 0.3,
            'status_kelayakan' => 'Layak',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson("/api/water-points/{$point->titik_air_id}")
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
