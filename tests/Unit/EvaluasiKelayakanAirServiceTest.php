<?php

namespace Tests\Unit;

use App\Models\PengukuranKualitasAir;
use App\Services\EvaluasiKelayakanAirService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EvaluasiKelayakanAirServiceTest extends TestCase
{
    use RefreshDatabase;

    private EvaluasiKelayakanAirService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EvaluasiKelayakanAirService();
    }

    public function test_evaluasi_status_layak_pada_parameter_normal(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.2,
            'kekeruhan' => 4.0,
            'tds'       => 250,
            'suhu'      => 27.0,
            'sisa_klor' => 0.4,
        ]);

        $this->assertSame('Layak', $hasil['status'] ?? null);
        $this->assertFalse((bool) $this->service->perluTindakanLanjut('Layak'));
    }

    public function test_evaluasi_status_waspada_saat_parameter_mendekati_batas(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 6.6,
            'kekeruhan' => 4.5,
            'tds'       => 450,
            'suhu'      => 28.0,
            'sisa_klor' => 0.3,
        ]);

        $this->assertContains($hasil['status'] ?? null, ['Layak', 'Waspada']);
        $this->assertNotEmpty($this->service->rekomendasiTindakan($hasil['status'] ?? 'Waspada'));
    }

    public function test_evaluasi_status_tidak_layak_memicu_tindakan_lanjut(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 11.5,
            'kekeruhan' => 85.0,
            'tds'       => 2500,
            'suhu'      => 42.0,
            'sisa_klor' => 5.5,
        ]);

        $this->assertSame('Tidak Layak', $hasil['status'] ?? null);
        $this->assertTrue((bool) $this->service->perluTindakanLanjut('Tidak Layak'));
        $this->assertNotEmpty($this->service->rekomendasiTindakan('Tidak Layak'));
    }

    public function test_evaluasi_menangani_nilai_null_dengan_aman(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => null,
            'kekeruhan' => null,
            'tds'       => null,
            'suhu'      => null,
            'sisa_klor' => null,
        ]);

        $this->assertIsArray($hasil);
        $this->assertArrayHasKey('status', $hasil);
    }

    #[DataProvider('providerSkenarioBatasParameter')]
    public function test_evaluasi_skenario_batas_parameter_kelayakan(
        array $input,
        string $expectedStatus,
        bool $expectedPerluTindakan
    ): void {
        $hasil = $this->service->evaluasi($input);

        $this->assertSame($expectedStatus, $hasil['status'] ?? null);
        $this->assertSame(
            $expectedPerluTindakan,
            (bool) $this->service->perluTindakanLanjut($expectedStatus)
        );

        if ($expectedPerluTindakan) {
            $this->assertNotEmpty($this->service->rekomendasiTindakan($expectedStatus));
        }
    }

    public static function providerSkenarioBatasParameter(): array
    {
        return [
            'ph sangat asam tidak layak' => [
                [
                    'ph'        => 2.5,
                    'kekeruhan' => 1.5,
                    'tds'       => 200,
                    'suhu'      => 26.0,
                    'sisa_klor' => 0.3,
                ],
                'Tidak Layak',
                true,
            ],
            'ph sangat basa tidak layak' => [
                [
                    'ph'        => 13.0,
                    'kekeruhan' => 1.5,
                    'tds'       => 200,
                    'suhu'      => 26.0,
                    'sisa_klor' => 0.3,
                ],
                'Tidak Layak',
                true,
            ],
            'kekeruhan tinggi tidak layak' => [
                [
                    'ph'        => 7.0,
                    'kekeruhan' => 150.0,
                    'tds'       => 220,
                    'suhu'      => 27.0,
                    'sisa_klor' => 0.4,
                ],
                'Tidak Layak',
                true,
            ],
            'parameter ideal layak' => [
                [
                    'ph'        => 7.1,
                    'kekeruhan' => 4.0,
                    'tds'       => 180,
                    'suhu'      => 25.5,
                    'sisa_klor' => 0.35,
                ],
                'Layak',
                false,
            ],
        ];
    }

    public function test_evaluasi_menghasilkan_status_valid_dan_rekomendasi_sesuai(): void
    {
        $statusValid = ['Layak', 'Waspada', 'Tidak Layak'];

        $hasil = $this->service->evaluasi([
            'ph'        => 6.8,
            'kekeruhan' => 6.0,
            'tds'       => 650,
            'suhu'      => 29.0,
            'sisa_klor' => 0.4,
        ]);

        $this->assertContains($hasil['status'] ?? null, $statusValid);

        foreach ($statusValid as $status) {
            $rekomendasi = $this->service->rekomendasiTindakan($status);
            $this->assertIsString($rekomendasi);
            $this->assertNotSame('', trim($rekomendasi));
        }
    }

    public function test_evaluasi_tds_dan_suhu_ekstrem_ditandai_tidak_layak(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.0,
            'kekeruhan' => 1.5,
            'tds'       => 4500,
            'suhu'      => 48.0,
            'sisa_klor' => 0.3,
        ]);

        $this->assertSame('Tidak Layak', $hasil['status'] ?? null);
        $this->assertTrue((bool) $this->service->perluTindakanLanjut('Tidak Layak'));
    }

    public function test_evaluasi_nilai_desimal_presisi_pada_kondisi_normal(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.25,
            'kekeruhan' => 4.25,
            'tds'       => 240,
            'suhu'      => 26.75,
            'sisa_klor' => 0.35,
        ]);

        $this->assertSame('Layak', $hasil['status'] ?? null);
        $this->assertFalse((bool) $this->service->perluTindakanLanjut('Layak'));
    }

    public function test_evaluasi_input_sebagian_parameter_tidak_menimbulkan_error(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.0,
            'kekeruhan' => 3.0,
        ]);

        $this->assertIsArray($hasil);
        $this->assertContains($hasil['status'] ?? null, ['Layak', 'Waspada', 'Tidak Layak']);
    }

    public function test_evaluasi_sisa_klor_ekstrem_ditandai_tidak_layak(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.1,
            'kekeruhan' => 1.8,
            'tds'       => 210,
            'suhu'      => 26.5,
            'sisa_klor' => 12.5,
        ]);

        $this->assertSame('Tidak Layak', $hasil['status'] ?? null);
        $this->assertTrue((bool) $this->service->perluTindakanLanjut('Tidak Layak'));
        $this->assertNotEmpty($this->service->rekomendasiTindakan('Tidak Layak'));
    }

    public function test_prioritas_tindak_lanjut_tidak_layak_lebih_tinggi_dari_layak(): void
    {
        $tidakLayak = (bool) $this->service->perluTindakanLanjut('Tidak Layak');
        $layak = (bool) $this->service->perluTindakanLanjut('Layak');

        $this->assertTrue($tidakLayak);
        $this->assertFalse($layak);
    }

    public function test_evaluasi_nilai_rendah_atau_nol_pada_parameter_numerik(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.0,
            'kekeruhan' => 0.0,
            'tds'       => 0,
            'suhu'      => 25.0,
            'sisa_klor' => 0.0,
        ]);

        $this->assertIsArray($hasil);
        $this->assertArrayHasKey('status', $hasil);
        $this->assertIsString($hasil['status']);
    }

    public function test_konsistensi_tipe_data_status_tindak_lanjut(): void
    {
        foreach (['Layak', 'Waspada', 'Tidak Layak'] as $status) {
            $perluTindakan = $this->service->perluTindakanLanjut($status);
            $rekomendasi = $this->service->rekomendasiTindakan($status);

            $this->assertIsBool($perluTindakan);
            $this->assertIsString($rekomendasi);
        }
    }

    public function test_evaluasi_array_kosong_tidak_menimbulkan_error(): void
    {
        $hasil = $this->service->evaluasi([]);

        $this->assertIsArray($hasil);
        $this->assertArrayHasKey('status', $hasil);
        $this->assertContains($hasil['status'], ['Layak', 'Waspada', 'Tidak Layak']);
    }

    public function test_evaluasi_satu_parameter_tds_sangat_tinggi_di_tengah_nilai_normal(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.1,
            'kekeruhan' => 1.5,
            'tds'       => 9500,
            'suhu'      => 26.0,
            'sisa_klor' => 0.3,
        ]);

        $this->assertSame('Tidak Layak', $hasil['status'] ?? null);
        $this->assertTrue((bool) $this->service->perluTindakanLanjut('Tidak Layak'));
        $this->assertNotEmpty($this->service->rekomendasiTindakan('Tidak Layak'));
    }
    public function test_evaluasi_input_string_numerik_diproses_dengan_aman(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => '7.2',
            'kekeruhan' => '2.0',
            'tds'       => '250',
            'suhu'      => '27.0',
            'sisa_klor' => '0.4',
        ]);

        $this->assertIsArray($hasil);
        $this->assertArrayHasKey('status', $hasil);
        $this->assertContains($hasil['status'], ['Layak', 'Waspada', 'Tidak Layak']);
    }

    public function test_evaluasi_beberapa_parameter_sangat_tinggi_ditandai_tidak_layak(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 14.0,
            'kekeruhan' => 500.0,
            'tds'       => 10000,
            'suhu'      => 60.0,
            'sisa_klor' => 20.0,
        ]);

        $this->assertSame('Tidak Layak', $hasil['status'] ?? null);
        $this->assertTrue((bool) $this->service->perluTindakanLanjut('Tidak Layak'));
        $this->assertNotEmpty($this->service->rekomendasiTindakan('Tidak Layak'));
    }
    public function test_evaluasi_nilai_negatif_diproses_dengan_aman(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => -1.0,
            'kekeruhan' => -2.5,
            'tds'       => -50,
            'suhu'      => -5.0,
            'sisa_klor' => -0.2,
        ]);

        $this->assertIsArray($hasil);
        $this->assertArrayHasKey('status', $hasil);
        $this->assertContains($hasil['status'], ['Layak', 'Waspada', 'Tidak Layak']);
    }

    public function test_evaluasi_presisi_desimal_panjang_tetap_konsisten(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.123456,
            'kekeruhan' => 1.987654,
            'tds'       => 215.75,
            'suhu'      => 26.345678,
            'sisa_klor' => 0.345678,
        ]);

        $this->assertIsArray($hasil);
        $this->assertArrayHasKey('status', $hasil);
        $this->assertContains($hasil['status'], ['Layak', 'Waspada', 'Tidak Layak']);
    }
    public function test_evaluasi_menghasilkan_status_yang_konsisten_pada_pemanggilan_berulang(): void
    {
        $payload = [
            'ph'        => 7.1,
            'kekeruhan' => 1.8,
            'tds'       => 220,
            'suhu'      => 26.5,
            'sisa_klor' => 0.35,
        ];

        $hasilPertama = $this->service->evaluasi($payload);
        $hasilKedua = $this->service->evaluasi($payload);

        $this->assertSame($hasilPertama['status'] ?? null, $hasilKedua['status'] ?? null);
        $this->assertContains($hasilPertama['status'] ?? null, ['Layak', 'Waspada', 'Tidak Layak']);
    }

    public function test_evaluasi_status_tidak_valid_mengembalikan_string_rekomendasi_aman(): void
    {
        $rekomendasi = $this->service->rekomendasiTindakan('Status Tidak Dikenal');

        $this->assertIsString($rekomendasi);
    }
    public function test_perlu_tindakan_lanjut_mengembalikan_boolean_pada_status_tidak_dikenal(): void
    {
        $hasil = $this->service->perluTindakanLanjut('Status Tidak Dikenal');

        $this->assertIsBool($hasil);
    }

    public function test_evaluasi_suhu_rendah_diproses_dengan_aman(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.1,
            'kekeruhan' => 1.5,
            'tds'       => 210,
            'suhu'      => 10.0,
            'sisa_klor' => 0.3,
        ]);

        $this->assertIsArray($hasil);
        $this->assertArrayHasKey('status', $hasil);
        $this->assertContains($hasil['status'], ['Layak', 'Waspada', 'Tidak Layak']);
    }
    public function test_alur_lengkap_evaluasi_tindak_lanjut_dan_rekomendasi_konsisten(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.0,
            'kekeruhan' => 3.5,
            'tds'       => 350,
            'suhu'      => 27.5,
            'sisa_klor' => 0.3,
        ]);

        $status = $hasil['status'] ?? null;
        $this->assertContains($status, ['Layak', 'Waspada', 'Tidak Layak']);

        $perluTindakan = $this->service->perluTindakanLanjut((string) $status);
        $rekomendasi = $this->service->rekomendasiTindakan((string) $status);

        $this->assertIsBool($perluTindakan);
        $this->assertIsString($rekomendasi);
        $this->assertNotSame('', trim($rekomendasi));
    }

    public function test_evaluasi_parameter_menengah_tidak_menimbulkan_error(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 6.9,
            'kekeruhan' => 5.0,
            'tds'       => 500,
            'suhu'      => 28.5,
            'sisa_klor' => 0.5,
        ]);

        $this->assertIsArray($hasil);
        $this->assertArrayHasKey('status', $hasil);
        $this->assertContains($hasil['status'], ['Layak', 'Waspada', 'Tidak Layak']);
    }
    public function test_evaluasi_sisa_klor_rendah_pada_parameter_normal(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.1,
            'kekeruhan' => 1.5,
            'tds'       => 210,
            'suhu'      => 26.0,
            'sisa_klor' => 0.1,
        ]);

        $this->assertIsArray($hasil);
        $this->assertArrayHasKey('status', $hasil);
        $this->assertContains($hasil['status'], ['Layak', 'Waspada', 'Tidak Layak']);
    }

    public function test_evaluasi_sisa_klor_di_atas_batas_wajar_memicu_validasi_status(): void
    {
        $hasil = $this->service->evaluasi([
            'ph'        => 7.1,
            'kekeruhan' => 1.8,
            'tds'       => 220,
            'suhu'      => 26.5,
            'sisa_klor' => 1.5,
        ]);

        $status = $hasil['status'] ?? null;
        $this->assertContains($status, ['Layak', 'Waspada', 'Tidak Layak']);
        $this->assertIsBool($this->service->perluTindakanLanjut((string) $status));
        $this->assertNotSame('', trim($this->service->rekomendasiTindakan((string) $status)));
    }

    #[DataProvider('providerBatasPh')]
    public function test_evaluasi_ambang_batas_ph(float $ph, string $expectedStatus): void
    {
        $perParameter = $this->service->evaluasiPerParameter([
            'ph'        => $ph,
            'kekeruhan' => 4.0,
            'tds'       => 200,
            'suhu'      => 25.0,
            'sisa_klor' => 0.3,
        ]);

        $this->assertSame($expectedStatus, $perParameter['ph']);
    }

    public static function providerBatasPh(): array
    {
        return [
            'ph 5.9 tidak layak' => [5.9, 'Tidak Layak'],
            'ph 6.0 waspada'     => [6.0, 'Waspada'],
            'ph 6.4 waspada'     => [6.4, 'Waspada'],
            'ph 6.5 layak'       => [6.5, 'Layak'],
            'ph 7.0 layak'       => [7.0, 'Layak'],
            'ph 7.5 layak'       => [7.5, 'Layak'],
            'ph 7.6 waspada'     => [7.6, 'Waspada'],
            'ph 8.0 waspada'     => [8.0, 'Waspada'],
            'ph 8.1 tidak layak' => [8.1, 'Tidak Layak'],
        ];
    }

    #[DataProvider('providerBatasKekeruhan')]
    public function test_evaluasi_ambang_batas_kekeruhan(float $kekeruhan, string $expectedStatus): void
    {
        $perParameter = $this->service->evaluasiPerParameter([
            'ph'        => 7.0,
            'kekeruhan' => $kekeruhan,
            'tds'       => 200,
            'suhu'      => 25.0,
            'sisa_klor' => 0.3,
        ]);

        $this->assertSame($expectedStatus, $perParameter['kekeruhan']);
    }

    public static function providerBatasKekeruhan(): array
    {
        return [
            'kekeruhan 1.9 tidak layak' => [1.9, 'Tidak Layak'],
            'kekeruhan 2.0 waspada'     => [2.0, 'Waspada'],
            'kekeruhan 3.5 layak'       => [3.5, 'Layak'],
            'kekeruhan 4.5 layak'       => [4.5, 'Layak'],
            'kekeruhan 5.0 layak'       => [5.0, 'Layak'],
            'kekeruhan 5.5 waspada'     => [5.5, 'Waspada'],
            'kekeruhan 6.0 waspada'     => [6.0, 'Waspada'],
            'kekeruhan 6.1 tidak layak' => [6.1, 'Tidak Layak'],
        ];
    }

    public function test_evaluasi_per_parameter_dan_detail_menerima_model_eloquent(): void
    {
        $model = new PengukuranKualitasAir([
            'ph'        => 7.0,
            'kekeruhan' => 5.0,
            'tds'       => 300,
            'suhu'      => 39.0,
            'sisa_klor' => 0.6,
        ]);

        $status = $this->service->evaluasiPerParameter($model);
        $detail = $this->service->detailParameter($model);

        $this->assertSame('Layak', $status['ph']);
        $this->assertSame('Layak', $status['kekeruhan']);
        $this->assertSame('Layak', $status['tds']);
        $this->assertSame('Tidak Layak', $status['suhu']);
        $this->assertSame('Waspada', $status['sisa_klor']);

        $this->assertSame(7.0, $detail['ph']['nilai']);
        $this->assertSame('Layak', $detail['ph']['status']);
        $this->assertSame(5.0, $detail['kekeruhan']['nilai']);
        $this->assertSame('Layak', $detail['kekeruhan']['status']);
    }
}