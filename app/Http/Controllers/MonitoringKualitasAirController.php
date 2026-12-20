<?php

namespace App\Http\Controllers;

use App\Models\PengukuranKualitasAir;
use App\Models\TitikSumberAir;
use App\Services\EvaluasiKelayakanAirService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MonitoringKualitasAirController extends Controller
{
    public function __construct(private readonly EvaluasiKelayakanAirService $evaluasiService)
    {
    }

    /**
     * Halaman daftar titik sumber air untuk memilih monitoring / input pengukuran
     */
    public function index(Request $request)
    {
        $filterPrioritas = strtoupper((string) $request->query('prioritas', 'all'));
        if (!in_array($filterPrioritas, ['ALL', 'P1', 'P2', 'P3', 'P4'], true)) {
            $filterPrioritas = 'ALL';
        }

        $sortBy = (string) $request->query('sort', 'prioritas');
        if (!in_array($sortBy, ['prioritas', 'kode'], true)) {
            $sortBy = 'prioritas';
        }

        $titikList = TitikSumberAir::orderBy('kode_titik')->get();
        $standards = $this->evaluasiService->getStandarAktif();

        $latestByTitik = PengukuranKualitasAir::whereIn('titik_air_id', $titikList->pluck('titik_air_id'))
            ->orderByDesc('tanggal_pengukuran')
            ->orderByDesc('pengukuran_id')
            ->get()
            ->unique('titik_air_id')
            ->keyBy('titik_air_id');

        $prioritasByTitik = [];
        foreach ($titikList as $titik) {
            $latest = $latestByTitik->get($titik->titik_air_id);
            $hasil = $latest ? $this->evaluasiService->evaluasiModel($latest, $standards) : null;
            $prioritasByTitik[$titik->titik_air_id] = $this->evaluasiService->tentukanPrioritasTitik(
                $hasil,
                $latest ? null : $titik->status_terkini
            );
        }

        if ($filterPrioritas !== 'ALL') {
            $titikList = $titikList->filter(
                fn ($titik) => ($prioritasByTitik[$titik->titik_air_id]['kode'] ?? 'P4') === $filterPrioritas
            )->values();
        }

        if ($sortBy === 'prioritas') {
            $titikList = $titikList->sortBy(function ($titik) use ($prioritasByTitik) {
                $rank = $prioritasByTitik[$titik->titik_air_id]['rank'] ?? 4;
                return sprintf('%d-%s', $rank, $titik->kode_titik);
            })->values();
        }

        return view('monitoring.index', compact(
            'titikList',
            'prioritasByTitik',
            'filterPrioritas',
            'sortBy'
        ));
    }

    /**
     * PBI-03: Form Input Hasil Pengukuran Kualitas Air (UC-06)
     */
    public function create(Request $request)
    {
        $titikList = TitikSumberAir::orderBy('kode_titik')->get();
        $selectedTitikId = $request->query('titik_air_id');
        $standards = $this->evaluasiService->getStandarAktif();
        return view('monitoring.input', compact('titikList', 'selectedTitikId', 'standards'));
    }

    /**
     * PBI-03: Simpan Hasil Pengukuran + Evaluasi Kelayakan PBI-04
     */
public function store(Request $request)
    {
        $validated = $request->validate([
            'titik_air_id'       => 'required|exists:titik_sumber_air,titik_air_id',
            'tanggal_pengukuran' => 'required|date',
            'jadwal_id'          => 'nullable|integer',
            'ph'                 => 'required|numeric|min:0|max:14',
            'kekeruhan'          => 'required|numeric|min:0|max:1000',
            'tds'                => 'required|numeric|min:0|max:5000',
            'suhu'               => 'required|numeric|min:0|max:100',
            'sisa_klor'          => 'required|numeric|min:0|max:50',
        ], [
            'ph.min' => 'Nilai pH harus berada di antara 0 sampai 14.',
            'ph.max' => 'Nilai pH harus berada di antara 0 sampai 14.',
        ]);

        // Hitung awal untuk status_kelayakan pada record pengukuran
        $hasilEvaluasi = $this->evaluasiService->evaluasi($validated);
        $statusKelayakan = $hasilEvaluasi['status'];

$pengukuran = null;
        $evaluasiById = null;

        DB::transaction(function () use ($validated, &$statusKelayakan, &$pengukuran, &$evaluasiById) {
            $pengukuran = PengukuranKualitasAir::create([
                'titik_air_id'       => $validated['titik_air_id'],
                'petugas_id'         => Auth::id() ?? 1,
                'jadwal_id'          => $validated['jadwal_id'] ?? null,
                'tanggal_pengukuran' => $validated['tanggal_pengukuran'],
                'ph'                 => $validated['ph'],
                'kekeruhan'          => $validated['kekeruhan'],
                'tds'                => $validated['tds'],
                'suhu'               => $validated['suhu'],
                'sisa_klor'          => $validated['sisa_klor'],
                'status_kelayakan'   => $statusKelayakan,
            ]);

            $measurementId = (int) ($pengukuran?->pengukuran_id ?? 0);

            if ($measurementId > 0) {
                // Sinkronisasi evaluasi berbasis measurement_id + status_terkini titik
                $evaluasiById = $this->evaluasiService->evaluasiDanSinkronkanTitik($measurementId);
                $statusFinal = $evaluasiById['status'] ?? $statusKelayakan;

                if ($statusFinal !== $statusKelayakan) {
                    $pengukuran->update(['status_kelayakan' => $statusFinal]);
                    $statusKelayakan = $statusFinal;
                }
            }

            // Kondisi evaluasi PBI-04 saat status kelayakan 'Tidak Layak'
            if ($statusKelayakan === 'Tidak Layak') {
                $titikAirId = (int) $validated['titik_air_id'];
                $catatanEvaluasi = (string) ($evaluasiById['catatan'] ?? '');
            }

            // Penanganan tindak lanjut internal PBI-04 saat status kelayakan 'Tidak Layak'
            if ($statusKelayakan === 'Tidak Layak') {
                $titikAirId = (int) $validated['titik_air_id'];
                $catatanEvaluasi = (string) ($evaluasiById['catatan'] ?? '');
                $rekomendasiTindakan = (string) (
                    $evaluasiById['rekomendasi_tindakan']
                    ?? $this->evaluasiService->rekomendasiTindakan($statusKelayakan)
                );
                $perluTindakanLanjut = (bool) (
                    $evaluasiById['perlu_tindakan_lanjut']
                    ?? $this->evaluasiService->perluTindakanLanjut($statusKelayakan)
                );
            }

            // Pastikan status_terkini & pengukuran_terakhir titik sinkron dengan pengukuran terbaru
            $titik = TitikSumberAir::where('titik_air_id', $validated['titik_air_id'])->first();
            if ($titik) {
                $terbaru = PengukuranKualitasAir::where('titik_air_id', $titik->titik_air_id)
                    ->orderByDesc('tanggal_pengukuran')
                    ->orderByDesc('pengukuran_id')
                    ->first();

                if ($terbaru) {
                    $titik->update([
                        'status_terkini'      => $terbaru->status_kelayakan,
                        'pengukuran_terakhir' => $terbaru->tanggal_pengukuran,
                    ]);
                }
            }

            // Pemicu notifikasi PBI-11 hanya saat status 'Tidak Layak'
            if ($statusKelayakan === 'Tidak Layak') {
                // Panggil fungsi createNotification milik PBI-11 di sini, contoh:
                // app(NotificationService::class)->createNotification([
                //     'titik_air_id'  => $pengukuran->titik_air_id,
                //     'pengukuran_id' => $measurementId,
                //     'status'        => $statusKelayakan,
                //     'catatan'       => $evaluasiById['catatan'] ?? '',
                // ]);
            }
        });
        return redirect()
            ->route('monitoring.show', $validated['titik_air_id'])
            ->with('success', "Hasil pengukuran berhasil disimpan. Status kelayakan: {$statusKelayakan}.");
    }
    /**
     * PBI-05: Halaman Detail Monitoring, Grafik Tren & Riwayat Pengukuran (UC-08 / Gambar 7)
     */
    public function show(Request $request, $id)
    {
        $titik = TitikSumberAir::findOrFail($id);

        $from = $request->query('from');
        $to = $request->query('to');
        $selectedParam = $request->query('parameter', 'kekeruhan');

        $allowedParams = ['kekeruhan', 'ph', 'tds', 'suhu', 'sisa_klor'];
        if (!in_array($selectedParam, $allowedParams, true)) {
            $selectedParam = 'kekeruhan';
        }

        $query = PengukuranKualitasAir::where('titik_air_id', $titik->titik_air_id);

        if ($from) {
            $query->whereDate('tanggal_pengukuran', '>=', $from);
        }
        if ($to) {
            $query->whereDate('tanggal_pengukuran', '<=', $to);
        }

        $riwayatDesc = (clone $query)
            ->orderByDesc('tanggal_pengukuran')
            ->orderByDesc('pengukuran_id')
            ->get();
        $riwayatAsc  = (clone $query)
            ->orderBy('tanggal_pengukuran')
            ->orderBy('pengukuran_id')
            ->get();

        $latest = PengukuranKualitasAir::where('titik_air_id', $titik->titik_air_id)
            ->orderByDesc('tanggal_pengukuran')
            ->orderByDesc('pengukuran_id')
            ->first();

        $selectedMeasurementId = $request->query('pengukuran_id');
        $selectedMeasurement = $latest;
        if ($selectedMeasurementId !== null && is_numeric($selectedMeasurementId)) {
            $found = PengukuranKualitasAir::where('titik_air_id', $titik->titik_air_id)
                ->where('pengukuran_id', (int) $selectedMeasurementId)
                ->first();
            if ($found) {
                $selectedMeasurement = $found;
            }
        }
        $isViewingHistory = $selectedMeasurement && $latest
            && $selectedMeasurement->pengukuran_id !== $latest->pengukuran_id;

        // Standar baku mutu untuk garis batas & status per parameter
        $standards = $this->evaluasiService->getStandarAktif();
        $latestEvaluasi = $latest ? $this->evaluasiService->evaluasiModel($latest, $standards) : null;
        $paramStatuses = $selectedMeasurement ? $this->evaluasiService->evaluasiPerParameter($selectedMeasurement, $standards) : [];
        $hasilEvaluasi = $selectedMeasurement ? $this->evaluasiService->evaluasiModel($selectedMeasurement, $standards) : null;
        $rekapEvaluasi = $hasilEvaluasi ? $this->evaluasiService->ringkasPerParameter($hasilEvaluasi['per_parameter'] ?? []) : null;
        $detailParameter = $selectedMeasurement ? $this->evaluasiService->detailParameter($selectedMeasurement, $standards) : [];
        $prioritasTitik = $this->evaluasiService->tentukanPrioritasTitik(
            $hasilEvaluasi,
            $selectedMeasurement ? null : $titik->status_terkini
        );

        // Ringkasan Min, Max, Rata-rata (PBI-05)
        $ringkasan = [];
        foreach ($allowedParams as $param) {
            $values = $riwayatAsc->pluck($param)->filter(fn ($v) => $v !== null);
            $ringkasan[$param] = [
                'min' => $values->count() ? round($values->min(), 2) : 0,
                'max' => $values->count() ? round($values->max(), 2) : 0,
                'avg' => $values->count() ? round($values->avg(), 2) : 0,
            ];
        }

        // Data grafik tren
        $chartLabels = $riwayatAsc->map(fn ($item) => $item->tanggal_pengukuran->format('d M, H:i'))->values();
        $chartSeries = [];
        foreach ($allowedParams as $param) {
            $chartSeries[$param] = $riwayatAsc->pluck($param)->values();
        }

        return view('monitoring.detail', compact(
            'titik',
            'latest',
            'latestEvaluasi',
            'selectedMeasurement',
            'isViewingHistory',
            'riwayatDesc',
            'standards',
            'paramStatuses',
            'hasilEvaluasi',
            'rekapEvaluasi',
            'detailParameter',
            'prioritasTitik',
            'ringkasan',
            'selectedParam',
            'from',
            'to',
            'chartLabels',
            'chartSeries'
        ));
    }

    /**
     * PBI-05 Endpoint JSON: GET /water-points/{id}/history (sesuai Table 15)
     */
    public function historyApi(Request $request, $id)
    {
        TitikSumberAir::findOrFail($id);

        $query = PengukuranKualitasAir::where('titik_air_id', $id);
        if ($request->filled('from')) {
            $query->whereDate('tanggal_pengukuran', '>=', $request->query('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('tanggal_pengukuran', '<=', $request->query('to'));
        }

        $records = $query->orderBy('tanggal_pengukuran')->orderBy('pengukuran_id')->get();
        $params = ['ph', 'kekeruhan', 'tds', 'suhu', 'sisa_klor'];

        $ringkasan = collect($params)->map(function ($param) use ($records) {
            $vals = $records->pluck($param);
            return [
                'parameter'  => $param,
                'nilai_min'  => $vals->count() ? round($vals->min(), 2) : null,
                'nilai_maks' => $vals->count() ? round($vals->max(), 2) : null,
                'rata_rata'  => $vals->count() ? round($vals->avg(), 2) : null,
            ];
        });

        return response()->json([
            'data'      => $records,
            'ringkasan' => $ringkasan,
        ]);
    }
}