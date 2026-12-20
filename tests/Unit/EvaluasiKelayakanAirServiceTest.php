<?php

namespace Tests\Unit;

use App\Models\PengukuranKualitasAir;
use App\Services\EvaluasiKelayakanAirService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $skenarioLayak = [
            ['ph' => 7.2, 'kekeruhan' => 4.0, 'tds' => 250, 'suhu' => 27.0, 'sisa_klor' => 0.4],
            ['ph' => 7.1, 'kekeruhan' => 4.0, 'tds' => 180, 'suhu' => 25.5, 'sisa_klor' => 0.35],
            ['ph' => 7.25, 'kekeruhan' => 4.25, 'tds' => 240, 'suhu' => 26.75, 'sisa_klor' => 0.35],
        ];

        foreach ($skenarioLayak as $input) {
            $hasil = $this->service->evaluasi($input);

            $this->assertSame('Layak', $hasil['status']);
            $this->assertEmpty($hasil['parameter_bermasalah']);
            $this->assertFalse($this->service->perluTindakanLanjut('Layak'));
            $this->assertNotSame('', trim($this->service->rekomendasiTindakan('Layak')));
        }
    }

    public function test_evaluasi_status_waspada_dan_prioritas_status(): void
    {
        $waspada = $this->service->evaluasi([
            'ph' => 6.4,
            'kekeruhan' => 5.5,
            'tds' => 450,
            'suhu' => 28.0,
            'sisa_klor' => 0.6,
        ]);

        $this->assertSame('Waspada', $waspada['status']);
        $this->assertTrue($this->service->perluTindakanLanjut('Waspada'));
        $this->assertNotSame('', trim($this->service->rekomendasiTindakan('Waspada')));

        // Jika ada parameter Tidak Layak bersama Waspada, status akhir wajib Tidak Layak
        $campuran = $this->service->evaluasi([
            'ph' => 6.4,
            'kekeruhan' => 4.0,
            'tds' => 250,
            'suhu' => 39.0,
            'sisa_klor' => 0.6,
        ]);

        $this->assertSame('Tidak Layak', $campuran['status']);
        $this->assertTrue($this->service->perluTindakanLanjut('Tidak Layak'));
        $this->assertFalse($this->service->perluTindakanLanjut('Layak'));
    }

    public function test_evaluasi_status_tidak_layak_pada_nilai_ekstrem_tiap_parameter(): void
    {
        $skenarioEkstrem = [
            'ph sangat asam' => ['ph' => 2.5, 'kekeruhan' => 4.0, 'tds' => 200, 'suhu' => 26.0, 'sisa_klor' => 0.3],
            'ph sangat basa' => ['ph' => 13.0, 'kekeruhan' => 4.0, 'tds' => 200, 'suhu' => 26.0, 'sisa_klor' => 0.3],
            'kekeruhan tinggi' => ['ph' => 7.0, 'kekeruhan' => 150.0, 'tds' => 220, 'suhu' => 27.0, 'sisa_klor' => 0.4],
            'tds tinggi' => ['ph' => 7.1, 'kekeruhan' => 4.0, 'tds' => 9500, 'suhu' => 26.0, 'sisa_klor' => 0.3],
            'suhu tinggi' => ['ph' => 7.0, 'kekeruhan' => 4.0, 'tds' => 220, 'suhu' => 48.0, 'sisa_klor' => 0.3],
            'suhu rendah' => ['ph' => 7.1, 'kekeruhan' => 4.0, 'tds' => 210, 'suhu' => 10.0, 'sisa_klor' => 0.3],
            'sisa klor tinggi' => ['ph' => 7.1, 'kekeruhan' => 4.0, 'tds' => 210, 'suhu' => 26.5, 'sisa_klor' => 12.5],
            'semua ekstrem' => ['ph' => 14.0, 'kekeruhan' => 500.0, 'tds' => 10000, 'suhu' => 60.0, 'sisa_klor' => 20.0],
        ];

        foreach ($skenarioEkstrem as $label => $input) {
            $hasil = $this->service->evaluasi($input);

            $this->assertSame('Tidak Layak', $hasil['status'], "Gagal pada skenario: {$label}");
            $this->assertTrue($this->service->perluTindakanLanjut('Tidak Layak'));
            $this->assertNotSame('', trim($this->service->rekomendasiTindakan('Tidak Layak')));
        }
    }

    public function test_evaluasi_ambang_batas_ph(): void
    {
        $kasus = [
            '5.9' => 'Tidak Layak',
            '6.0' => 'Waspada',
            '6.4' => 'Waspada',
            '6.5' => 'Layak',
            '7.0' => 'Layak',
            '7.5' => 'Layak',
            '7.6' => 'Waspada',
            '8.0' => 'Waspada',
            '8.1' => 'Tidak Layak',
        ];

        foreach ($kasus as $nilai => $expected) {
            $perParameter = $this->service->evaluasiPerParameter([
                'ph' => (float) $nilai,
                'kekeruhan' => 4.0,
                'tds' => 200,
                'suhu' => 25.0,
                'sisa_klor' => 0.3,
            ]);

            $this->assertSame($expected, $perParameter['ph'], "pH {$nilai} seharusnya {$expected}");
        }
    }

    public function test_evaluasi_ambang_batas_kekeruhan(): void
    {
        $kasus = [
            '1.9' => 'Tidak Layak',
            '2.0' => 'Waspada',
            '3.5' => 'Layak',
            '4.5' => 'Layak',
            '5.0' => 'Layak',
            '5.5' => 'Waspada',
            '6.0' => 'Waspada',
            '6.1' => 'Tidak Layak',
        ];

        foreach ($kasus as $nilai => $expected) {
            $perParameter = $this->service->evaluasiPerParameter([
                'ph' => 7.0,
                'kekeruhan' => (float) $nilai,
                'tds' => 200,
                'suhu' => 25.0,
                'sisa_klor' => 0.3,
            ]);

            $this->assertSame($expected, $perParameter['kekeruhan'], "Kekeruhan {$nilai} seharusnya {$expected}");
        }
    }

    public function test_evaluasi_input_null_kosong_parsial_dan_negatif(): void
    {
        $nullInput = $this->service->evaluasi([
            'ph' => null,
            'kekeruhan' => null,
            'tds' => null,
            'suhu' => null,
            'sisa_klor' => null,
        ]);
        $this->assertSame('Tidak Layak', $nullInput['status']);
        $this->assertCount(5, $nullInput['parameter_kosong']);

        $kosong = $this->service->evaluasi([]);
        $this->assertSame('Tidak Layak', $kosong['status']);
        $this->assertCount(5, $kosong['parameter_kosong']);

        $parsial = $this->service->evaluasi(['ph' => 7.0, 'kekeruhan' => 4.0]);
        $this->assertSame('Tidak Layak', $parsial['status']);
        $this->assertEqualsCanonicalizing(['tds', 'suhu', 'sisa_klor'], $parsial['parameter_kosong']);

        $negatif = $this->service->evaluasi([
            'ph' => -1.0,
            'kekeruhan' => -2.5,
            'tds' => -50,
            'suhu' => -5.0,
            'sisa_klor' => -0.2,
        ]);
        $this->assertSame('Tidak Layak', $negatif['status']);
    }

    public function test_evaluasi_input_string_numerik_konsisten_dan_status_tidak_dikenal(): void
    {
        $payloadFloat = ['ph' => 7.2, 'kekeruhan' => 4.0, 'tds' => 250, 'suhu' => 27.0, 'sisa_klor' => 0.4];
        $payloadString = ['ph' => '7.2', 'kekeruhan' => '4.0', 'tds' => '250', 'suhu' => '27.0', 'sisa_klor' => '0.4'];

        $hasilPertama = $this->service->evaluasi($payloadString);
        $hasilKedua = $this->service->evaluasi($payloadFloat);

        $this->assertSame('Layak', $hasilPertama['status']);
        $this->assertSame($hasilPertama['status'], $hasilKedua['status']);
        $this->assertSame($hasilPertama['per_parameter'], $hasilKedua['per_parameter']);

        $this->assertIsBool($this->service->perluTindakanLanjut('Status Tidak Dikenal'));
        $this->assertIsString($this->service->rekomendasiTindakan('Status Tidak Dikenal'));
    }

    public function test_evaluasi_per_parameter_dan_detail_menerima_model_eloquent(): void
    {
        $model = new PengukuranKualitasAir([
            'ph' => 7.0,
            'kekeruhan' => 5.0,
            'tds' => 300,
            'suhu' => 39.0,
            'sisa_klor' => 0.6,
        ]);

        $status = $this->service->evaluasiPerParameter($model);
        $detail = $this->service->detailParameter($model);
        $rekap = $this->service->ringkasPerParameter($status);

        $this->assertSame('Layak', $status['ph']);
        $this->assertSame('Layak', $status['kekeruhan']);
        $this->assertSame('Layak', $status['tds']);
        $this->assertSame('Tidak Layak', $status['suhu']);
        $this->assertSame('Waspada', $status['sisa_klor']);

        $this->assertSame(7.0, $detail['ph']['nilai']);
        $this->assertSame('Layak', $detail['ph']['status']);
        $this->assertSame(5.0, $detail['kekeruhan']['nilai']);
        $this->assertSame('Layak', $detail['kekeruhan']['status']);

        $this->assertSame(['total' => 5, 'layak' => 3, 'waspada' => 1, 'tidak_layak' => 1], $rekap);
    }
}
