@extends('layouts.app')

@section('title', $titik->nama . ' — Detail Monitoring AquaCare')
@section('breadcrumb', 'Pengukuran Air / ' . $titik->kode_titik . ' ' . $titik->nama)

@section('content')
@php
    $activeMeasurement = $selectedMeasurement ?? $latest;
    $headerStatus = $latestEvaluasi['status'] ?? $titik->status_terkini;
    $headerBadge = match($headerStatus) {
        'Layak' => 'bg-emerald-100 text-emerald-800',
        'Waspada' => 'bg-amber-100 text-amber-800',
        default => 'bg-rose-100 text-rose-800',
    };
@endphp

<!-- Header sesuai Mockup Gambar 7 -->
<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold text-slate-900">{{ $titik->nama }}</h1>
            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $headerBadge }}">
                {{ $headerStatus }}
            </span>
        </div>
        <p class="text-sm text-slate-500 mt-1">
            {{ $titik->wilayah }} ·
            @if ($latest)
                Pengukuran terakhir {{ $latest->tanggal_pengukuran->format('d M Y, H:i') }}
            @else
                Belum ada pengukuran
            @endif
        </p>
    </div>

    <div class="flex items-center gap-2">
        <a href="{{ route('monitoring.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition-colors shadow-xs">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Pengukuran</span>
        </a>
        <a href="{{ route('monitoring.create', ['titik_air_id' => $titik->titik_air_id]) }}"
           class="px-4 py-2 rounded-lg bg-[#0f3443] text-white text-sm font-semibold hover:bg-[#164a5f]">
            + Input Pengukuran
        </a>
    </div>
</div>

<!-- 5 Kartu Parameter (Pengukuran Aktif / Terpilih) -->
@if ($isViewingHistory && $activeMeasurement)
    <div class="mb-4 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
        <div class="text-sm text-teal-900">
            Menampilkan riwayat pengukuran tanggal
            <strong>{{ $activeMeasurement->tanggal_pengukuran->format('d M Y, H:i') }}</strong>
            <span class="text-teal-700">(#{{ $activeMeasurement->pengukuran_id }})</span>
        </div>
        <a href="{{ route('monitoring.show', array_filter(['id' => $titik->titik_air_id, 'from' => $from, 'to' => $to])) }}"
           class="px-3 py-1 rounded-lg bg-teal-700 text-white text-xs font-semibold hover:bg-teal-800">
            Kembali ke Pengukuran Terbaru
        </a>
    </div>
@endif

<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
    @foreach ($standards as $kode => $meta)
        @php
            $val = $activeMeasurement ? $activeMeasurement->{$kode} : '-';
            $st = $paramStatuses[$kode] ?? 'Layak';
            $borderClass = $st === 'Waspada' ? 'border-amber-400' : ($st === 'Tidak Layak' ? 'border-rose-400' : 'border-slate-200');
            $pillClass = $st === 'Waspada' ? 'bg-amber-100 text-amber-800' : ($st === 'Tidak Layak' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800');
        @endphp
        <div class="bg-white rounded-xl border {{ $borderClass }} p-4 shadow-sm">
            <div class="text-xs font-medium text-slate-500">{{ $meta['label'] }}</div>
            <div class="mt-1 flex items-baseline gap-1">
                <span class="text-2xl font-bold text-slate-900">{{ $val }}</span>
                @if ($meta['unit'])
                    <span class="text-xs text-slate-500">{{ $meta['unit'] }}</span>
                @endif
            </div>
            <span class="mt-2 inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $pillClass }}">
                {{ $activeMeasurement ? $st : 'Belum ada data' }}
            </span>
        </div>
    @endforeach
</div>

@if (!empty($hasilEvaluasi))
@php
        $evalStatus = $hasilEvaluasi['status'] ?? 'Tidak Layak';
        $evalBorderClass = match($evalStatus) {
            'Layak' => 'border-emerald-300',
            'Waspada' => 'border-amber-300',
            default => 'border-rose-300',
        };
        $prioKode = $prioritasTitik['kode'] ?? 'P4';
        $prioBadgeClass = match($prioKode) {
            'P1' => 'bg-rose-600 text-white',
            'P2' => 'bg-orange-100 text-orange-800 border border-orange-200',
            'P3' => 'bg-amber-100 text-amber-800 border border-amber-200',
            default => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
        };
    @endphp
    <div class="bg-white rounded-xl border border-slate-200 p-4 mb-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-bold text-slate-900">
                    Status Evaluasi Kelayakan: {{ $hasilEvaluasi['status'] }}
                </span>
                @if (!empty($prioritasTitik))
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $prioBadgeClass }}">
                        {{ $prioritasTitik['tampilan'] }}
                    </span>
                @endif
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $hasilEvaluasi['perlu_tindakan_lanjut'] ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                {{ $hasilEvaluasi['perlu_tindakan_lanjut'] ? 'Perlu Tindak Lanjut' : 'Dalam Batas Aman' }}
            </span>
        </div>

        @if (!empty($prioritasTitik['alasan']))
            <p class="text-xs font-medium text-slate-600 mt-1.5">{{ $prioritasTitik['alasan'] }}</p>
        @endif

        <p class="text-sm text-slate-700 mt-2 mb-1">{{ $hasilEvaluasi['catatan'] }}</p>
        <p class="text-xs text-slate-500">Rekomendasi: {{ $hasilEvaluasi['rekomendasi_tindakan'] }}</p>

        @if (!empty($rekapEvaluasi))
    <div class="flex flex-wrap gap-3 mt-3 text-xs text-slate-600">
        <span>Total: <strong class="text-slate-900">{{ $rekapEvaluasi['total'] }}</strong></span>
        <span>·</span>
        <span>Layak: <strong class="text-emerald-700">{{ $rekapEvaluasi['layak'] }}</strong></span>
        <span>·</span>
        <span>Waspada: <strong class="text-amber-700">{{ $rekapEvaluasi['waspada'] }}</strong></span>
        <span>·</span>
        <span>Tidak Layak: <strong class="text-rose-700">{{ $rekapEvaluasi['tidak_layak'] }}</strong></span>
    </div>
@endif

        @if (!empty($hasilEvaluasi['parameter_kosong']))
            <div class="mt-3 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800">
                Parameter belum terisi / tidak valid: {{ implode(', ', $hasilEvaluasi['parameter_kosong']) }}.
            </div>
        @elseif (!empty($hasilEvaluasi['parameter_bermasalah']))
            <div class="mt-3 rounded-lg bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-700">
                Parameter di luar rentang layak: {{ implode(', ', $hasilEvaluasi['parameter_bermasalah']) }}.
            </div>
        @endif

        @if (!empty($detailParameter))
    <div class="mt-4 pt-3 border-t border-slate-100">
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-semibold text-slate-700">Rincian Ambang Batas Parameter</span>
            <button type="button"
                    id="toggleDetailParamBtn"
                    onclick="const tbl = document.getElementById('detailParamTable'); tbl.classList.toggle('hidden'); this.textContent = tbl.classList.contains('hidden') ? 'Tampilkan Rincian' : 'Sembunyikan Rincian';"
                    class="text-xs font-medium text-teal-700 hover:underline">
                Sembunyikan Rincian
            </button>
        </div>

        <div id="detailParamTable" class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Parameter</th>
                        <th class="py-2 px-3">Nilai</th>
                        <th class="py-2 px-3">Batas Layak</th>
                        <th class="py-2 px-3">Batas Waspada</th>
                        <th class="py-2 pl-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($detailParameter as $item)
                        @php
                            $unitSuffix = !empty($item['unit']) ? ' ' . $item['unit'] : '';
                            $itemBadge = match($item['status']) {
                                'Layak' => 'bg-emerald-100 text-emerald-800',
                                'Waspada' => 'bg-amber-100 text-amber-800',
                                default => 'bg-rose-100 text-rose-800',
                            };
                        @endphp
                        <tr>
                            <td class="py-2 pr-3">
                                <div class="font-medium text-slate-800">{{ $item['label'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $item['kode'] }}</div>
                            </td>
                            <td class="py-2 px-3">
                                {{ $item['nilai'] !== null ? $item['nilai'] . $unitSuffix : '-' }}
                            </td>
                            <td class="py-2 px-3">
                                {{ $item['batas_layak']['min'] }} - {{ $item['batas_layak']['max'] }}{{ $unitSuffix }}
                            </td>
                            <td class="py-2 px-3">
                                {{ $item['batas_waspada']['min'] }} - {{ $item['batas_waspada']['max'] }}{{ $unitSuffix }}
                            </td>
                            <td class="py-2 pl-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $itemBadge }}">
                                    {{ $item['status'] }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
        @endif
    </div>
@else
    <div class="bg-white rounded-xl border border-dashed border-slate-300 p-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="text-sm font-semibold text-slate-800">Belum Ada Hasil Evaluasi Kelayakan</div>
            <p class="text-xs text-slate-500 mt-0.5">
                Lakukan input pengukuran pertama untuk melihat status kelayakan dan rincian ambang batas parameter.
            </p>
        </div>
        <a href="{{ route('monitoring.create', ['titik_air_id' => $titik->titik_air_id]) }}"
           class="inline-flex items-center justify-center px-3.5 py-1.5 rounded-lg bg-teal-700 text-white text-xs font-semibold hover:bg-teal-800 whitespace-nowrap">
            + Input Pengukuran Pertama
        </a>
    </div>
@endif

<!-- Filter Rentang Tanggal (PBI-05 UC-08) -->
<form method="GET" action="{{ route('monitoring.show', $titik->titik_air_id) }}"
      class="bg-white rounded-xl border border-slate-200 p-4 mb-6 flex flex-wrap items-end gap-4 shadow-sm">
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
        <input type="date" name="from" value="{{ $from }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
        <input type="date" name="to" value="{{ $to }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
    </div>
    <button type="submit" class="px-4 py-1.5 rounded-lg bg-teal-700 text-white text-sm font-medium hover:bg-teal-800">
        Terapkan Filter
    </button>
    @if ($from || $to)
        <a href="{{ route('monitoring.show', $titik->titik_air_id) }}"
           class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm text-slate-600 hover:bg-slate-50">
            Reset
        </a>
    @endif
</form>

<!-- Ringkasan Nilai Minimum, Maksimum, dan Rata-rata (PBI-05) -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-500">Nilai Minimum (<span id="statParamLabel1">Kekeruhan</span>)</div>
        <div class="text-xl font-bold text-slate-900 mt-1" id="statMin">{{ $ringkasan['kekeruhan']['min'] }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-500">Nilai Maksimum (<span id="statParamLabel2">Kekeruhan</span>)</div>
        <div class="text-xl font-bold text-slate-900 mt-1" id="statMax">{{ $ringkasan['kekeruhan']['max'] }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-500">Rata-rata (<span id="statParamLabel3">Kekeruhan</span>)</div>
        <div class="text-xl font-bold text-slate-900 mt-1" id="statAvg">{{ $ringkasan['kekeruhan']['avg'] }}</div>
    </div>
</div>

<!-- Grafik Tren & Tabel Riwayat Pengukuran (2 Kolom sesuai Mockup Gambar 7) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Grafik Tren (Kiri) -->
    <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="text-base font-bold text-slate-900" id="chartTitle">Tren Kekeruhan</h2>
            <div class="flex flex-wrap gap-1.5" id="paramTabs">
                @foreach ($standards as $kode => $meta)
                    <button type="button" data-param="{{ $kode }}"
                            class="param-btn px-3 py-1 rounded-lg text-xs font-semibold border {{ $kode === 'kekeruhan' ? 'bg-[#0f3443] text-white border-[#0f3443]' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                        {{ $meta['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        @if ($riwayatDesc->isEmpty())
            <div class="py-16 text-center text-sm text-slate-500">
                Tidak ada pengukuran pada rentang tanggal tersebut.
            </div>
        @else
            <div class="h-72">
                <canvas id="trendChart"></canvas>
            </div>
        @endif
    </div>

    <!-- Riwayat Pengukuran (Kanan) -->
    <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">Riwayat Pengukuran</h2>
            <p class="text-xs text-slate-500 mt-0.5">Klik salah satu baris untuk melihat detail evaluasi pengukuran tersebut.</p>
        </div>

        @if ($riwayatDesc->isEmpty())
            <div class="py-16 text-center text-sm text-slate-500">
                Belum ada riwayat pengukuran.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2 pr-2">Tanggal</th>
                            <th class="py-2 px-1.5">pH</th>
                            <th class="py-2 px-1.5">Keruh</th>
                            <th class="py-2 px-1.5">TDS</th>
                            <th class="py-2 px-1.5">Suhu</th>
                            <th class="py-2 px-1.5">Klor</th>
                            <th class="py-2 pl-1.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($riwayatDesc as $row)
                            @php
                                $rowBadge = match($row->status_kelayakan) {
                                    'Layak' => 'bg-emerald-100 text-emerald-800',
                                    'Waspada' => 'bg-amber-100 text-amber-800',
                                    default => 'bg-rose-100 text-rose-800',
                                };
                                $isSelected = $activeMeasurement && $activeMeasurement->pengukuran_id === $row->pengukuran_id;
                                $rowUrl = route('monitoring.show', array_filter([
                                    'id' => $titik->titik_air_id,
                                    'pengukuran_id' => $row->pengukuran_id,
                                    'from' => $from,
                                    'to' => $to,
                                ]));
                            @endphp
                            <tr onclick="window.location='{{ $rowUrl }}'"
                                class="cursor-pointer transition-colors {{ $isSelected ? 'bg-teal-50' : 'hover:bg-slate-50' }}">
                                <td class="py-2.5 pr-2 whitespace-nowrap">
                                    <a href="{{ $rowUrl }}" class="font-medium {{ $isSelected ? 'text-teal-800' : 'text-slate-800' }} hover:underline">
                                        {{ $row->tanggal_pengukuran->format('d M, H:i') }}
                                    </a>
                                    @if ($latest && $latest->pengukuran_id === $row->pengukuran_id)
                                        <span class="ml-1 inline-block px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-semibold text-slate-600">Terbaru</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-1.5">{{ $row->ph }}</td>
                                <td class="py-2.5 px-1.5">{{ $row->kekeruhan }}</td>
                                <td class="py-2.5 px-1.5">{{ $row->tds }}</td>
                                <td class="py-2.5 px-1.5">{{ $row->suhu }}</td>
                                <td class="py-2.5 px-1.5">{{ $row->sisa_klor }}</td>
                                <td class="py-2.5 pl-1.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $rowBadge }}">
                                        {{ $row->status_kelayakan }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if ($riwayatDesc->isNotEmpty())
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-annotation@3.0.1"></script>
<script>
const labels = @json($chartLabels);
const seriesData = @json($chartSeries);
const standardsMeta = @json($standards);
const summaryData = @json($ringkasan);

    const ctx = document.getElementById('trendChart').getContext('2d');

    function buildConfig(paramKey) {
        const meta = standardsMeta[paramKey];
        const limitMax = meta.max;
        const unit = meta.unit ? ` ${meta.unit}` : '';

        return {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: `${meta.label}${unit ? ' (' + meta.unit + ')' : ''}`,
                    data: seriesData[paramKey],
                    borderColor: '#0f766e',
                    backgroundColor: 'rgba(15, 118, 110, 0.15)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointBackgroundColor: '#0f766e',
                    tension: 0.2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    annotation: {
                        annotations: {
                            bakuMutuLine: {
                                type: 'line',
                                yMin: limitMax,
                                yMax: limitMax,
                                borderColor: '#991b1b',
                                borderWidth: 1.5,
                                borderDash: [5, 5],
                                label: {
                                    display: true,
                                    content: `Batas baku mutu ${limitMax}${unit}`,
                                    position: 'end',
                                    backgroundColor: 'transparent',
                                    color: '#991b1b',
                                    font: { size: 11, weight: 'bold' }
                                }
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        };
    }

    let trendChart = new Chart(ctx, buildConfig('kekeruhan'));

    document.querySelectorAll('.param-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const paramKey = btn.dataset.param;
            const meta = standardsMeta[paramKey];

            document.querySelectorAll('.param-btn').forEach(b => {
                b.className = 'param-btn px-3 py-1 rounded-lg text-xs font-semibold border bg-white text-slate-700 border-slate-300 hover:bg-slate-50';
            });
            btn.className = 'param-btn px-3 py-1 rounded-lg text-xs font-semibold border bg-[#0f3443] text-white border-[#0f3443]';

            document.getElementById('chartTitle').textContent = `Tren ${meta.label}`;
            document.getElementById('statParamLabel1').textContent = meta.label;
            document.getElementById('statParamLabel2').textContent = meta.label;
            document.getElementById('statParamLabel3').textContent = meta.label;
            document.getElementById('statMin').textContent = summaryData[paramKey].min;
            document.getElementById('statMax').textContent = summaryData[paramKey].max;
            document.getElementById('statAvg').textContent = summaryData[paramKey].avg;

            trendChart.destroy();
            trendChart = new     Chart(ctx, buildConfig(paramKey));
        });
    });
</script>
@endpush
@endif
@endsection
