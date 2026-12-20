<?php

namespace App\Services;

use App\Models\BakuMutuParameter;
use App\Models\PengukuranKualitasAir;

class EvaluasiKelayakanAirService
{
    /**
     * Mengevaluasi kelayakan berdasarkan instance model PengukuranKualitasAir.
     *
     * @param  array<string, array<string, mixed>>|null  $standar
     * @return array<string, mixed>
     */
    public function evaluasiModel(PengukuranKualitasAir $pengukuran, ?array $standar = null): array
    {
        $parameter = [
            'ph'        => $pengukuran->ph,
            'kekeruhan' => $pengukuran->kekeruhan,
            'tds'       => $pengukuran->tds,
            'suhu'      => $pengukuran->suhu,
            'sisa_klor' => $pengukuran->sisa_klor,
        ];

        return $this->evaluasi($parameter, $standar);
    }

    /**
     * Mengambil standar baku mutu aktif berdasarkan tanggal berlaku terbaru,
     * dengan fallback nilai default Permenkes No. 2 Tahun 2023.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getStandarAktif(): array
    {
        $defaults = [
            'ph'        => ['label' => 'pH',        'unit' => '',     'min' => 6.5, 'max' => 7.5, 'waspada_min' => 6.0, 'waspada_max' => 8.0],
            'kekeruhan' => ['label' => 'Kekeruhan', 'unit' => 'NTU',  'min' => 3.5, 'max' => 5.0, 'waspada_min' => 2.0, 'waspada_max' => 6.0],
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
     * Menyeragamkan nilai tiap parameter menjadi float atau null jika kosong/tidak valid.
     *
     * @param  object|array<string, mixed>  $data
     * @param  array<string, array<string, mixed>>|null  $standar
     * @return array<string, float|null>
     */
    public function normalisasiParameter($data, ?array $standar = null): array
    {
        $standarAktif = $standar ?? $this->getStandarAktif();
        if (is_array($data)) {
            $payload = $data;
        } elseif (is_object($data) && method_exists($data, 'toArray')) {
            $payload = $data->toArray();
        } else {
            $payload = is_object($data) ? get_object_vars($data) : [];
        }

        $hasil = [];
        foreach (array_keys($standarAktif) as $kode) {
            $raw = $payload[$kode] ?? null;
            $hasil[$kode] = ($raw !== null && $raw !== '' && is_numeric($raw))
                ? (float) $raw
                : null;
        }

        return $hasil;
    }

    /**
     * Mengambil daftar kode parameter yang bernilai null atau bukan angka valid.
     *
     * @param  object|array<string, mixed>  $data
     * @param  array<string, array<string, mixed>>  $standar
     * @return array<int, string>
     */
    public function cariParameterKosong($data, array $standar): array
    {
        $dinormalisasi = $this->normalisasiParameter($data, $standar);
        $kosong = [];

        foreach ($dinormalisasi as $kode => $nilai) {
            if ($nilai === null) {
                $kosong[] = $kode;
            }
        }

        return $kosong;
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
        $dinormalisasi = $this->normalisasiParameter($data, $standarAktif);

        $hasil = [];
        foreach ($standarAktif as $kode => $std) {
            $nilai = $dinormalisasi[$kode] ?? null;

            if ($nilai === null) {
                $hasil[$kode] = 'Tidak Layak';
                continue;
            }

            $hasil[$kode] = $this->statusBerdasarkanNilai($nilai, $std);
        }

        return $hasil;
    }

    /**
     * Menghasilkan rincian evaluasi lengkap untuk tiap parameter
     * (nilai, satuan, status, serta batas layak dan waspada).
     *
     * @param  object|array<string, mixed>  $data
     * @param  array<string, array<string, mixed>>|null  $standar
     * @return array<string, array<string, mixed>>
     */
    public function detailParameter($data, ?array $standar = null): array
    {
        $standarAktif = $standar ?? $this->getStandarAktif();
        $dinormalisasi = $this->normalisasiParameter($data, $standarAktif);
        $statusPerParam = $this->evaluasiPerParameter($dinormalisasi, $standarAktif);

        $detail = [];
        foreach ($standarAktif as $kode => $std) {
            $detail[$kode] = [
                'kode' => $kode,
                'label' => $std['label'],
                'unit' => $std['unit'],
                'nilai' => $dinormalisasi[$kode] ?? null,
                'status' => $statusPerParam[$kode] ?? 'Tidak Layak',
                'batas_layak' => [
                    'min' => $std['min'],
                    'max' => $std['max'],
                ],
                'batas_waspada' => [
                    'min' => $std['waspada_min'],
                    'max' => $std['waspada_max'],
                ],
            ];
        }

        return $detail;
    }
    /**
     * Mengevaluasi sekumpulan model PengukuranKualitasAir menggunakan standar yang sama.
     *
     * @param  iterable<int, PengukuranKualitasAir>  $daftarPengukuran
     * @param  array<string, array<string, mixed>>|null  $standar
     * @return array<int, array<string, mixed>>
     */
    public function evaluasiBanyakModel(iterable $daftarPengukuran, ?array $standar = null): array
    {
        $standarAktif = $standar ?? $this->getStandarAktif();
        $hasil = [];

        foreach ($daftarPengukuran as $pengukuran) {
            if ($pengukuran instanceof PengukuranKualitasAir) {
                $hasil[] = $this->evaluasiModel($pengukuran, $standarAktif);
            }
        }

        return $hasil;
    }
    /**
     * Mengelompokkan parameter yang tidak berstatus 'Layak' ke dalam kategori
     * 'waspada' dan 'tidak_layak'.
     *
     * @param  array<string, string>  $perParameter
     * @return array{waspada: array<int, string>, tidak_layak: array<int, string>}
     */
    public function klasifikasiParameterBermasalah(array $perParameter): array
    {
        $waspada = [];
        $tidakLayak = [];

        foreach ($perParameter as $kode => $status) {
            if ($status === 'Waspada') {
                $waspada[] = (string) $kode;
            } elseif ($status === 'Tidak Layak') {
                $tidakLayak[] = (string) $kode;
            }
        }

        return [
            'waspada' => $waspada,
            'tidak_layak' => $tidakLayak,
        ];
    }
    /**
     * Menghitung rekap jumlah parameter berdasarkan status evaluasinya.
     *
     * @param  array<string, string>  $perParameter
     * @return array{total: int, layak: int, waspada: int, tidak_layak: int}
     */
    public function ringkasPerParameter(array $perParameter): array
    {
        $layak = 0;
        $waspada = 0;
        $tidakLayak = 0;

        foreach ($perParameter as $status) {
            if ($status === 'Layak') {
                $layak++;
            } elseif ($status === 'Waspada') {
                $waspada++;
            } else {
                $tidakLayak++;
            }
        }

        return [
            'total' => count($perParameter),
            'layak' => $layak,
            'waspada' => $waspada,
            'tidak_layak' => $tidakLayak,
        ];
    }

    /**
     * Menandakan apakah status kelayakan memerlukan tindakan lanjutan.
     */
    public function perluTindakanLanjut(string $status): bool
    {
        return in_array($status, ['Waspada', 'Tidak Layak'], true);
    }

    /**
     * Menghasilkan rekomendasi tindakan berdasarkan status kelayakan air.
     */
    public function rekomendasiTindakan(string $status): string
    {
        return match ($status) {
            'Tidak Layak' => 'Hentikan distribusi/penggunaan air sementara dan segera lakukan penanganan perbaikan.',
            'Waspada'     => 'Tingkatkan frekuensi pemantauan dan lakukan pemeriksaan lanjutan pada parameter terkait.',
            default       => 'Pertahankan pemantauan rutin sesuai jadwal pemeriksaan.',
        };
    }

    /**
     * Menentukan status akhir keseluruhan dari status tiap parameter.
     *
     * @param  array<string, string>  $perParameter
     */
    public function tentukanStatusKeseluruhan(array $perParameter): string
    {
        if (in_array('Tidak Layak', $perParameter, true)) {
            return 'Tidak Layak';
        }

        if (in_array('Waspada', $perParameter, true)) {
            return 'Waspada';
        }

        return 'Layak';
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
        $dinormalisasi = $this->normalisasiParameter($parameter, $standar);
        $parameterKosong = $this->cariParameterKosong($dinormalisasi, $standar);
        $perParameter = $this->evaluasiPerParameter($dinormalisasi, $standar);
        $status = $this->tentukanStatusKeseluruhan($perParameter);

        $parameterBermasalah = array_keys(
            array_filter($perParameter, fn (string $s): bool => $s !== 'Layak')
        );

        if (!empty($parameterKosong)) {
            $catatan = 'Data parameter tidak lengkap/kosong: ' . implode(', ', $parameterKosong) . '.';
        } elseif (empty($parameterBermasalah)) {
            $catatan = 'Seluruh parameter berada dalam rentang baku mutu layak.';
        } else {
            $catatan = 'Parameter di luar rentang layak: ' . implode(', ', $parameterBermasalah) . '.';
        }

        return [
            'status' => $status,
            'perlu_tindakan_lanjut' => $this->perluTindakanLanjut($status),
            'rekomendasi_tindakan' => $this->rekomendasiTindakan($status),
            'parameter' => $dinormalisasi,
            'per_parameter' => $perParameter,
            'parameter_kosong' => $parameterKosong,
            'parameter_bermasalah' => $parameterBermasalah,
            'standar' => $standar,
            'catatan' => $catatan,
        ];
    }

    /**
     * Menyusun ringkasan terstruktur dari output method evaluasi().
     *
     * @param  array<string, mixed>  $hasilEvaluasi
     * @return array<string, mixed>
     */
    public function ringkasHasil(array $hasilEvaluasi): array
    {
        $perParameter = is_array($hasilEvaluasi['per_parameter'] ?? null)
            ? $hasilEvaluasi['per_parameter']
            : [];

        $rekap = $this->ringkasPerParameter($perParameter);

        return [
            'status' => (string) ($hasilEvaluasi['status'] ?? 'Tidak Layak'),
            'jumlah_parameter' => $rekap['total'],
            'jumlah_layak' => $rekap['layak'],
            'jumlah_waspada' => $rekap['waspada'],
            'jumlah_tidak_layak' => $rekap['tidak_layak'],
            'parameter_kosong' => $hasilEvaluasi['parameter_kosong'] ?? [],
            'parameter_bermasalah' => $hasilEvaluasi['parameter_bermasalah'] ?? [],
            'catatan' => (string) ($hasilEvaluasi['catatan'] ?? ''),
        ];
    }
    /**
     * Memeriksa konsistensi ambang batas layak dan waspada pada tiap standar parameter.
     * Mengembalikan daftar kode parameter yang ambang batasnya terbalik atau tidak konsisten.
     *
     * @param  array<string, array<string, mixed>>  $standar
     * @return array<int, string>
     */
    public function validasiRentangStandar(array $standar): array
    {
        $tidakKonsisten = [];

        foreach ($standar as $kode => $std) {
            $min = (float) ($std['min'] ?? 0);
            $max = (float) ($std['max'] ?? 0);
            $waspadaMin = (float) ($std['waspada_min'] ?? $min);
            $waspadaMax = (float) ($std['waspada_max'] ?? $max);

            if (
                $min > $max
                || $waspadaMin > $waspadaMax
                || $waspadaMin > $min
                || $waspadaMax < $max
            ) {
                $tidakKonsisten[] = $kode;
            }
        }

        return $tidakKonsisten;
    }
    /**
     * Menentukan status ('Layak', 'Waspada', 'Tidak Layak') untuk satu nilai numerik
     * berdasarkan aturan ambang batas parameter.
     *
     * @param  array<string, mixed>  $standar
     */
    public function statusBerdasarkanNilai(float $nilai, array $standar): string
    {
        $min = (float) ($standar['min'] ?? 0);
        $max = (float) ($standar['max'] ?? 0);
        $waspadaMin = (float) ($standar['waspada_min'] ?? $min);
        $waspadaMax = (float) ($standar['waspada_max'] ?? $max);

        if ($nilai >= $min && $nilai <= $max) {
            return 'Layak';
        }

        if ($nilai >= $waspadaMin && $nilai <= $waspadaMax) {
            return 'Waspada';
        }

        return 'Tidak Layak';
    }
    /**
     * Mengevaluasi kelayakan kualitas air menggunakan ambang batas kustom
     * yang digabungkan di atas standar aktif saat ini.
     *
     * @param  array<string, mixed>  $parameter
     * @param  array<string, array<string, mixed>>  $standarKustom
     * @return array<string, mixed>
     */
    public function evaluasiDenganStandarKhusus(array $parameter, array $standarKustom): array
    {
        $standarDasar = $this->getStandarAktif();

        foreach ($standarKustom as $kode => $aturan) {
            if (isset($standarDasar[$kode]) && is_array($aturan)) {
                $standarDasar[$kode] = array_merge($standarDasar[$kode], $aturan);
            }
        }

        return $this->evaluasi($parameter, $standarDasar);
    }
    /**
     * Mengecek apakah hasil evaluasi mengandung parameter kosong atau tidak valid.
     *
     * @param  array<string, mixed>  $hasilEvaluasi
     */
    public function punyaParameterKosong(array $hasilEvaluasi): bool
    {
        $kosong = $hasilEvaluasi['parameter_kosong'] ?? [];

        return is_array($kosong) && !empty($kosong);
    }
    /**
     * Mengecek apakah hasil evaluasi memiliki parameter yang kosong atau tidak layak/waspada.
     *
     * @param  array<string, mixed>  $hasilEvaluasi
     */
    public function punyaParameterBermasalah(array $hasilEvaluasi): bool
    {
        if ($this->punyaParameterKosong($hasilEvaluasi)) {
            return true;
        }

        $bermasalah = $hasilEvaluasi['parameter_bermasalah'] ?? [];

        return is_array($bermasalah) && !empty($bermasalah);
    }

    /**
     * Mengevaluasi kelayakan berdasarkan ID pengukuran (measurement_id).
     *
     * @param  array<string, array<string, mixed>>|null  $standar
     * @return array<string, mixed>
     */
    public function evaluasiByMeasurementId(int $measurementId, ?array $standar = null): array
    {
        $pengukuran = PengukuranKualitasAir::findOrFail($measurementId);

        return $this->evaluasiModel($pengukuran, $standar);
    }
    /**
     * Mengevaluasi pengukuran berdasarkan measurement_id lalu menyinkronkan
     * status_terkini pada titik sumber air terkait.
     *
     * @param  array<string, array<string, mixed>>|null  $standar
     * @return array<string, mixed>
     */
    public function evaluasiDanSinkronkanTitik(int $measurementId, ?array $standar = null): array
    {
        $pengukuran = PengukuranKualitasAir::with('titikSumberAir')->findOrFail($measurementId);
        $hasil = $this->evaluasiModel($pengukuran, $standar);

        if ($pengukuran->titikSumberAir) {
            $terbaru = PengukuranKualitasAir::where('titik_air_id', $pengukuran->titik_air_id)
                ->orderByDesc('tanggal_pengukuran')
                ->orderByDesc('pengukuran_id')
                ->first();

            if ($terbaru && $terbaru->pengukuran_id === $pengukuran->pengukuran_id) {
                $pengukuran->titikSumberAir->update([
                    'status_terkini'      => $hasil['status'],
                    'pengukuran_terakhir' => $pengukuran->tanggal_pengukuran,
                ]);
            }
        }

        return $hasil;
    }

    /**
     * Menyusun payload rincian per parameter agar siap disimpan ke tabel/relasi detail
     * maupun dikonsumsi oleh tampilan detail titik.
     *
     * @param  array<string, mixed>  $hasilEvaluasi
     * @return array<int, array<string, mixed>>
     */
    public function susunPayloadDetailParameter(int $measurementId, array $hasilEvaluasi): array
    {
        $detail = $this->detailParameter(
            $hasilEvaluasi['parameter'] ?? [],
            $hasilEvaluasi['standar'] ?? null
        );

        $rows = [];
        foreach ($detail as $kode => $item) {
            $rows[] = [
                'pengukuran_id'  => $measurementId,
                'kode_parameter' => $kode,
                'nilai'          => $item['nilai'],
                'status'         => $item['status'],
                'batas_layak_min'=> $item['batas_layak']['min'] ?? null,
                'batas_layak_max'=> $item['batas_layak']['max'] ?? null,
            ];
        }

        return $rows;
    }

    /**
     * Menyusun ringkasan satu baris dari hasil evaluasi untuk kebutuhan log atau info singkat.
     *
     * @param  array<string, mixed>  $hasilEvaluasi
     */
    public function formatRingkasanTeks(array $hasilEvaluasi): string
    {
        $status = (string) ($hasilEvaluasi['status'] ?? 'Tidak Layak');
        $catatan = trim((string) ($hasilEvaluasi['catatan'] ?? ''));
        $rekomendasi = trim((string) ($hasilEvaluasi['rekomendasi_tindakan'] ?? ''));

        $bagian = ["Status: {$status}"];

        if ($catatan !== '') {
            $bagian[] = $catatan;
        }

        if ($rekomendasi !== '') {
            $bagian[] = "Rekomendasi: {$rekomendasi}";
        }

        return implode(' — ', $bagian);
    }

    /**
     * Menentukan prioritas penanganan titik sumber air (P1 Kritis s/d P4 Rendah)
     * beserta satu kalimat alasan singkat berdasarkan hasil evaluasi kelayakan.
     *
     * @param  array<string, mixed>|null  $hasilEvaluasi
     * @return array{kode: string, label: string, tampilan: string, rank: int, alasan: string}
     */
    public function tentukanPrioritasTitik(?array $hasilEvaluasi, ?string $fallbackStatus = null): array
    {
        if ($hasilEvaluasi === null) {
            return match ($fallbackStatus) {
                'Tidak Layak' => [
                    'kode'     => 'P2',
                    'label'    => 'Tinggi',
                    'tampilan' => 'P2 Tinggi',
                    'rank'     => 2,
                    'alasan'   => 'Status titik Tidak Layak — perlu verifikasi/kunjungan ulang.',
                ],
                'Waspada' => [
                    'kode'     => 'P3',
                    'label'    => 'Sedang',
                    'tampilan' => 'P3 Sedang',
                    'rank'     => 3,
                    'alasan'   => 'Status titik Waspada — tingkatkan pemantauan berkala.',
                ],
                default => [
                    'kode'     => 'P4',
                    'label'    => 'Rendah',
                    'tampilan' => 'P4 Rendah',
                    'rank'     => 4,
                    'alasan'   => $fallbackStatus === null
                        ? 'Belum ada data pengukuran — jadwalkan pengukuran awal.'
                        : 'Seluruh parameter layak — pertahankan pemantauan rutin.',
                ],
            };
        }

        $detail = $this->detailParameter(
            $hasilEvaluasi['parameter'] ?? [],
            $hasilEvaluasi['standar'] ?? null
        );

        $tidakLayakItems = [];
        $waspadaItems = [];

        foreach ($detail as $item) {
            $unitSuffix = !empty($item['unit']) ? ' ' . $item['unit'] : '';
            $nilaiTeks = $item['nilai'] !== null ? ($item['nilai'] . $unitSuffix) : 'kosong';
            $ringkas = "{$item['label']} {$nilaiTeks}";

            if ($item['status'] === 'Tidak Layak') {
                $tidakLayakItems[] = $ringkas;
            } elseif ($item['status'] === 'Waspada') {
                $waspadaItems[] = $ringkas;
            }
        }

        $jumlahTidakLayak = count($tidakLayakItems);
        $jumlahWaspada = count($waspadaItems);

        if ($jumlahTidakLayak >= 2) {
            return [
                'kode'     => 'P1',
                'label'    => 'Kritis',
                'tampilan' => 'P1 Kritis',
                'rank'     => 1,
                'alasan'   => "{$jumlahTidakLayak}x Tidak Layak (" . implode(', ', $tidakLayakItems) . ') — segera hentikan distribusi & tangani darurat.',
            ];
        }

        if ($jumlahTidakLayak === 1) {
            return [
                'kode'     => 'P2',
                'label'    => 'Tinggi',
                'tampilan' => 'P2 Tinggi',
                'rank'     => 2,
                'alasan'   => '1x Tidak Layak (' . $tidakLayakItems[0] . ') — perlu verifikasi/kunjungan ulang.',
            ];
        }

        if ($jumlahWaspada >= 1) {
            return [
                'kode'     => 'P3',
                'label'    => 'Sedang',
                'tampilan' => 'P3 Sedang',
                'rank'     => 3,
                'alasan'   => "{$jumlahWaspada}x Waspada (" . implode(', ', $waspadaItems) . ') — tingkatkan pemantauan berkala.',
            ];
        }

        return [
            'kode'     => 'P4',
            'label'    => 'Rendah',
            'tampilan' => 'P4 Rendah',
            'rank'     => 4,
            'alasan'   => 'Seluruh parameter layak — pertahankan pemantauan rutin.',
        ];
    }
}