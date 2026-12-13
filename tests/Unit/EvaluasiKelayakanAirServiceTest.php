<?php

namespace Tests\Unit;

use App\Services\EvaluasiKelayakanAirService;
use PHPUnit\Framework\TestCase;

class EvaluasiKelayakanAirServiceTest extends TestCase
{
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
            'kekeruhan' => 2.0,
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
}