<?php

namespace App\Services;

use App\Models\BakuMutuParameter;

class EvaluasiKelayakanAirService
{
    /**
     * Mengambil standar baku mutu aktif berdasarkan tanggal berlaku terbaru,
     * dengan fallback nilai default Permenkes No. 2 Tahun 2023.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getStandarAktif(): array
    {
        $defaults = [
            'ph'        => ['label' => 'pH',        'unit' => '',     'min' => 6.5, 'max' => 8.5, 'waspada_min' => 6.0, 'waspada_max' => 9.0],
            'kekeruhan' => ['label' => 'Kekeruhan', 'unit' => 'NTU',  'min' => 0.0, 'max' => 3.0, 'waspada_min' => 0.0, 'waspada_max' => 5.0],
            'tds'       => ['label' => 'TDS',       'unit' => 'mg/L', 'min' => 0.0, 'max' => 300, 'waspada_min' => 0.0, 'waspada_max' => 500],
            'suhu'      => ['label' => 'Suhu',      'unit' => '°C',   'min' => 20,  'max' => 30,  'waspada_min' => 18,  'waspada_max' => 33],
            'sisa_klor' => ['label' => 'Sisa klor', 'unit' => 'mg/L', 'min' => 0.2, 'max' => 0.5, 'waspada_min' => 0.1, 'waspada_max' => 1.0],
        ];

        $dbStandards = BakuMutuParameter::orderByDesc('tanggal_berlaku')
            ->get()
            ->unique('kode_parameter');

        foreach ($dbStandards as $row) {
            if (isset($defaults[$row->kode_parameter])) {
                $defaults[$row->kode_parameter]['min'] = (float) ($row->nilai_minimum ?? $defaults[$row->kode_parameter]['min']);
                $defaults[$row->kode_parameter]['max'] = (float) ($row->nilai_maksimum ?? $defaults[$row->kode_parameter]['max']);
                $defaults[$row->kode_parameter]['waspada_min'] = (float) ($row->batas_waspada_min ?? $defaults[$row->kode_parameter]['waspada_min']);
                $defaults[$row->kode_parameter]['waspada_max'] = (float) ($row->batas_waspada_maks ?? $defaults[$row->kode_parameter]['waspada_max']);
            }
        }

        return $defaults;
    }

    /**
     * Mengevaluasi status tiap parameter ('Layak', 'Waspada', 'Tidak Layak')
     * berdasarkan standar baku mutu aktif.
     *
     * @param  object|array<string, mixed>  $data
     * @param  array<string, array<string, mixed>>|null  $standar
     * @return array<string, string>
     */
    public function evaluasiPerParameter($data, ?array $standar = null): array
    {
        $standarAktif = $standar ?? $this->getStandarAktif();
        $payload = is_array($data) ? (object) $data : $data;

        $hasil = [];
        foreach ($standarAktif as $kode => $std) {
            $nilai = (float) ($payload->{$kode} ?? 0);

            if ($nilai >= $std['min'] && $nilai <= $std['max']) {
                $hasil[$kode] = 'Layak';
            } elseif ($nilai >= $std['waspada_min'] && $nilai <= $std['waspada_max']) {
                $hasil[$kode] = 'Waspada';
            } else {
                $hasil[$kode] = 'Tidak Layak';
            }
        }

        return $hasil;
    }

    /**
     * Mengevaluasi kelayakan kualitas air berdasarkan nilai parameter
     * dan ambang batas baku mutu.
     *
     * @param  array<string, mixed>  $parameter
     * @param  mixed  $bakuMutu
     * @return array<string, mixed>
     */
    public function evaluasi(array $parameter, $bakuMutu = null): array
    {
        $standar = is_array($bakuMutu) ? $bakuMutu : $this->getStandarAktif();
        $perParameter = $this->evaluasiPerParameter($parameter, $standar);

        return [
            'status' => 'Layak',
            'parameter' => $parameter,
            'per_parameter' => $perParameter,
            'standar' => $standar,
            'catatan' => null,
        ];
    }
}