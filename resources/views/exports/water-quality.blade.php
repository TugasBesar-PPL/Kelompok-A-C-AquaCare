@extends('layouts.app')

@section('title', 'Ekspor Laporan Kualitas Air — AquaCare Admin')
@section('breadcrumb', 'Ekspor Laporan Kualitas Air')

@section('content')
@php
    $filters            = $dataset['filters'];
    $rows               = $dataset['rows'];
    $selectedWaterPoint = $dataset['selected_water_point'];
    $isEmpty            = $dataset['meta']['is_empty'];
    $totalRows          = $dataset['meta']['total'];
    $emptyMessage       = $dataset['empty_message'];

    $layakCount      = $rows->where('status', 'Layak')->count();
    $waspadaCount    = $rows->where('status', 'Waspada')->count();
    $tidakLayakCount = $rows->where('status', 'Tidak Layak')->count();

    if ($filters['from'] && $filters['to']) {
        $periodeLabel = \Carbon\Carbon::parse($filters['from'])->translatedFormat('d M Y')
            . ' – '
            . \Carbon\Carbon::parse($filters['to'])->translatedFormat('d M Y');
    } elseif ($filters['from']) {
        $periodeLabel = 'Mulai ' . \Carbon\Carbon::parse($filters['from'])->translatedFormat('d M Y');
    } elseif ($filters['to']) {
        $periodeLabel = 'Sampai ' . \Carbon\Carbon::parse($filters['to'])->translatedFormat('d M Y');
    } else {
        $periodeLabel = 'Semua Periode';
    }

    $titikLabel = $selectedWaterPoint
        ? trim(($selectedWaterPoint['kode_titik'] ? $selectedWaterPoint['kode_titik'] . ' — ' : '') . $selectedWaterPoint['nama'] . ($selectedWaterPoint['wilayah'] ? ' (' . $selectedWaterPoint['wilayah'] . ')' : ''))
        : 'Semua Titik Sumber Air';
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-600 block mb-1">
                LAPORAN MONITORING KUALITAS AIR
            </span>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                Pratinjau Laporan Kualitas Air
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Pilih rentang tanggal dan titik sumber air untuk meninjau hasil pengukuran kualitas air sebelum diekspor.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span id="total-badge" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200/80">
                <i class="fa-solid fa-flask-vial text-cyan-600"></i>
                <span id="total-badge-text">{{ $totalRows }} Pengukuran</span>
            </span>

            <button
                type="button"
                id="btn-export-pdf"
                data-format="pdf"
                @disabled($isEmpty)
                title="{{ $isEmpty ? 'Tidak ada data untuk diekspor' : 'Unduh laporan kualitas air dalam format PDF' }}"
                class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold transition-colors inline-flex items-center gap-2 shadow-xs"
            >
                <i id="btn-export-pdf-icon" class="fa-solid fa-file-pdf"></i>
                <span id="btn-export-pdf-text">Export PDF</span>
            </button>

            <button
                type="button"
                id="btn-export-excel"
                data-format="xlsx"
                @disabled($isEmpty)
                title="{{ $isEmpty ? 'Tidak ada data untuk diekspor' : 'Unduh laporan kualitas air dalam format Excel (.xlsx)' }}"
                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold transition-colors inline-flex items-center gap-2 shadow-xs"
            >
                <i id="btn-export-excel-icon" class="fa-solid fa-file-excel"></i>
                <span id="btn-export-excel-text">Export Excel</span>
            </button>
        </div>
    </div>

    {{-- Kartu Filter --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <form id="export-preview-form" method="GET" action="{{ route('exports.water-quality.preview') }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                {{-- Tanggal Awal (from) --}}
                <div>
                    <label for="filter-from" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Tanggal Awal
                    </label>
                    <input
                        type="date"
                        id="filter-from"
                        name="from"
                        value="{{ $filters['from'] ?? '' }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs text-slate-800 bg-white"
                    >
                </div>

                {{-- Tanggal Akhir (to) --}}
                <div>
                    <label for="filter-to" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Tanggal Akhir
                    </label>
                    <input
                        type="date"
                        id="filter-to"
                        name="to"
                        value="{{ $filters['to'] ?? '' }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs text-slate-800 bg-white"
                    >
                </div>

                {{-- Pilihan Titik Sumber Air (water_point_id) --}}
                <div>
                    <label for="filter-water-point" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Titik Sumber Air
                    </label>
                    <select
                        id="filter-water-point"
                        name="water_point_id"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs text-slate-800 bg-white"
                    >
                        <option value="">Semua Titik Sumber Air</option>
                        @foreach ($waterPoints as $point)
                            <option
                                value="{{ $point->titik_air_id }}"
                                @selected((string) ($filters['water_point_id'] ?? '') === (string) $point->titik_air_id)
                            >
                                {{ $point->kode_titik ? $point->kode_titik . ' — ' : '' }}{{ $point->nama }} ({{ $point->wilayah }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Tombol Aksi Filter --}}
            <div class="flex flex-wrap items-center gap-2.5 mt-4 pt-4 border-t border-slate-100">
                <button
                    type="submit"
                    id="btn-preview"
                    class="px-4 py-2.5 bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-2 shadow-xs"
                >
                    <i id="btn-preview-icon" class="fa-solid fa-eye"></i>
                    <span id="btn-preview-text">Tampilkan Pratinjau</span>
                </button>

                <button
                    type="button"
                    id="btn-reset"
                    class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-2"
                >
                    <i class="fa-solid fa-rotate-left"></i>
                    <span>Reset Filter</span>
                </button>

                <span
                    id="active-filter-indicator"
                    class="{{ ($filters['from'] || $filters['to'] || $filters['water_point_id']) ? '' : 'hidden' }} text-xs text-cyan-600 font-semibold inline-flex items-center gap-1.5 ml-auto"
                >
                    <i class="fa-solid fa-circle-dot text-[10px]"></i>
                    <span>Filter aktif</span>
                </span>
            </div>
        </form>
    </div>

    {{-- Success Banner (Download Berhasil) --}}
    <div
        id="export-success-box"
        class="hidden p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 shadow-xs"
        role="status"
    >
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i>
                <p id="export-success-message" class="font-medium text-sm"></p>
            </div>
            <button
                type="button"
                id="btn-close-success"
                class="text-emerald-500 hover:text-emerald-700"
                aria-label="Tutup pemberitahuan"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    {{-- Error State Banner (AJAX / Validasi / Ekspor) --}}
    <div
        id="preview-error-box"
        class="hidden p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-xs"
        role="alert"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-circle-exclamation text-rose-500 text-lg mt-0.5"></i>
                <div>
                    <p id="preview-error-title" class="font-semibold text-sm">Gagal memuat pratinjau laporan.</p>
                    <ul id="preview-error-list" class="list-disc list-inside text-xs mt-1 space-y-0.5 text-rose-700"></ul>
                </div>
            </div>
            <button
                type="button"
                id="btn-retry-preview"
                class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shrink-0 transition-colors"
            >
                Coba Lagi
            </button>
        </div>
    </div>

    {{-- Informasi Periode Laporan & Ringkasan --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
            <div class="min-w-0">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Periode Laporan</span>
                <p id="info-periode" class="text-sm font-bold text-slate-900 mt-0.5 truncate">{{ $periodeLabel }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-aqua-50 text-aqua-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-faucet-drip"></i>
            </div>
            <div class="min-w-0">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Cakupan Titik Air</span>
                <p id="info-titik" class="text-sm font-bold text-slate-900 mt-0.5 truncate" title="{{ $titikLabel }}">{{ $titikLabel }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-chart-simple"></i>
            </div>
            <div class="min-w-0 flex-1">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Ringkasan Status</span>
                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                        Layak: <span id="stat-layak" class="ml-1">{{ $layakCount }}</span>
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                        Waspada: <span id="stat-waspada" class="ml-1">{{ $waspadaCount }}</span>
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800">
                        Tidak Layak: <span id="stat-tidak-layak" class="ml-1">{{ $tidakLayakCount }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Kartu Tabel Pratinjau Hasil Pengukuran --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Tabel Hasil Pengukuran Kualitas Air</h2>
                <p class="text-xs text-slate-500">Data diurutkan dari pengukuran terbaru sesuai periode dan titik air terpilih.</p>
            </div>
            <p class="text-[11px] text-slate-400 italic">
                * Status kelayakan bersifat indikatif untuk monitoring, bukan pengganti uji laboratorium resmi.
            </p>
        </div>

        {{-- Loading State --}}
        <div id="preview-loading" class="hidden py-16 px-4 text-center" aria-live="polite">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-cyan-50 text-cyan-600 mb-3">
                <i class="fa-solid fa-spinner fa-spin text-xl"></i>
            </div>
            <p class="text-sm font-semibold text-slate-700">Memuat pratinjau laporan...</p>
            <p class="text-xs text-slate-400 mt-1">Mengambil data pengukuran kualitas air sesuai filter Anda.</p>
        </div>

        {{-- Empty State --}}
        <div id="preview-empty" class="{{ $isEmpty ? '' : 'hidden' }} flex flex-col items-center justify-center py-16 px-4">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mb-4 text-slate-400 text-2xl">
                <i class="fa-solid fa-droplet-slash"></i>
            </div>
            <h3 class="text-sm font-bold text-slate-800 mb-1">Data Pengukuran Tidak Ditemukan</h3>
            <p id="preview-empty-message" class="text-xs text-slate-500 text-center max-w-md">
                {{ $emptyMessage ?? 'Tidak ada data pengukuran kualitas air yang tersedia untuk filter ini.' }}
            </p>
        </div>

        {{-- Table Wrapper --}}
        <div id="preview-table-wrapper" class="{{ $isEmpty ? 'hidden' : '' }} overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/70 text-slate-600">
                        <th class="text-[11px] font-bold uppercase tracking-wider px-4 py-3.5">No</th>
                        <th class="text-[11px] font-bold uppercase tracking-wider px-4 py-3.5">Titik Sumber Air</th>
                        <th class="text-[11px] font-bold uppercase tracking-wider px-4 py-3.5">Tanggal Ukur</th>
                        <th class="text-[11px] font-bold uppercase tracking-wider px-4 py-3.5 text-right">pH</th>
                        <th class="text-[11px] font-bold uppercase tracking-wider px-4 py-3.5 text-right">Kekeruhan (NTU)</th>
                        <th class="text-[11px] font-bold uppercase tracking-wider px-4 py-3.5 text-right">TDS (mg/L)</th>
                        <th class="text-[11px] font-bold uppercase tracking-wider px-4 py-3.5 text-right">Suhu (°C)</th>
                        <th class="text-[11px] font-bold uppercase tracking-wider px-4 py-3.5 text-right">Sisa Klor (mg/L)</th>
                        <th class="text-[11px] font-bold uppercase tracking-wider px-4 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody id="preview-table-body" class="divide-y divide-slate-100 text-xs">
                    @foreach ($rows as $index => $row)
                        @php
                            $badgeClass = match($row['status']) {
                                'Layak' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'Waspada' => 'bg-amber-100 text-amber-800 border-amber-200',
                                default => 'bg-rose-100 text-rose-800 border-rose-200',
                            };
                            $tanggalCarbon = $row['tanggal_ukur'] ? \Carbon\Carbon::parse($row['tanggal_ukur']) : null;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3.5 font-semibold text-slate-500">{{ $index + 1 }}</td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-slate-800">
                                    {{ $row['kode_titik'] ? $row['kode_titik'] . ' · ' : '' }}{{ $row['nama_titik'] }}
                                </div>
                                @if (! empty($row['wilayah']))
                                    <div class="text-[11px] text-slate-400">{{ $row['wilayah'] }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($tanggalCarbon)
                                    <div class="font-semibold text-slate-800">{{ $tanggalCarbon->translatedFormat('d M Y') }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $tanggalCarbon->format('H:i') }}</div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right font-mono text-slate-800">{{ $row['ph'] !== null ? number_format((float) $row['ph'], 2) : '-' }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-slate-800">{{ $row['kekeruhan'] !== null ? number_format((float) $row['kekeruhan'], 2) : '-' }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-slate-800">{{ $row['tds'] !== null ? number_format((float) $row['tds'], 1) : '-' }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-slate-800">{{ $row['suhu'] !== null ? number_format((float) $row['suhu'], 1) : '-' }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-slate-800">{{ $row['sisa_klor'] !== null ? number_format((float) $row['sisa_klor'], 2) : '-' }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                                    {{ $row['status'] ?? '-' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const previewEndpoint = @json(route('exports.water-quality.preview'));
    const exportEndpoint  = @json(route('exports.water-quality.export'));

    const form           = document.getElementById('export-preview-form');
    const fromInput      = document.getElementById('filter-from');
    const toInput        = document.getElementById('filter-to');
    const pointSelect    = document.getElementById('filter-water-point');
    const btnPreview     = document.getElementById('btn-preview');
    const btnPreviewIcon = document.getElementById('btn-preview-icon');
    const btnPreviewText = document.getElementById('btn-preview-text');
    const btnReset       = document.getElementById('btn-reset');
    const btnRetry       = document.getElementById('btn-retry-preview');
    const activeBadge    = document.getElementById('active-filter-indicator');

    const btnExportPdf       = document.getElementById('btn-export-pdf');
    const btnExportPdfIcon   = document.getElementById('btn-export-pdf-icon');
    const btnExportPdfText   = document.getElementById('btn-export-pdf-text');
    const btnExportExcel     = document.getElementById('btn-export-excel');
    const btnExportExcelIcon = document.getElementById('btn-export-excel-icon');
    const btnExportExcelText = document.getElementById('btn-export-excel-text');

    const successBox     = document.getElementById('export-success-box');
    const successMessage = document.getElementById('export-success-message');
    const btnCloseSuccess = document.getElementById('btn-close-success');

    const loadingBox     = document.getElementById('preview-loading');
    const emptyBox       = document.getElementById('preview-empty');
    const emptyMessageEl = document.getElementById('preview-empty-message');
    const tableWrapper   = document.getElementById('preview-table-wrapper');
    const tableBody      = document.getElementById('preview-table-body');
    const errorBox       = document.getElementById('preview-error-box');
    const errorTitle     = document.getElementById('preview-error-title');
    const errorList      = document.getElementById('preview-error-list');

    const totalBadgeText = document.getElementById('total-badge-text');
    const infoPeriode    = document.getElementById('info-periode');
    const infoTitik      = document.getElementById('info-titik');
    const statLayak      = document.getElementById('stat-layak');
    const statWaspada    = document.getElementById('stat-waspada');
    const statTidakLayak = document.getElementById('stat-tidak-layak');

    let hasPreviewData = @json(! $isEmpty);
    let isBusy         = false;
    let lastFailedAction = () => fetchPreview();

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDateShort(dateStr) {
        if (!dateStr) return '';
        const match = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!match) return dateStr;
        const year  = Number(match[1]);
        const month = Number(match[2]) - 1;
        const day   = Number(match[3]);
        const date  = new Date(Date.UTC(year, month, day));
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            timeZone: 'UTC',
        }).format(date);
    }

    function formatTime(isoStr) {
        if (!isoStr) return '';
        const match = String(isoStr).match(/T(\d{2}:\d{2})/);
        if (match) return match[1];
        const spaceMatch = String(isoStr).match(/\s(\d{2}:\d{2})/);
        return spaceMatch ? spaceMatch[1] : '';
    }

    function formatNumber(val, decimals) {
        if (val === null || val === undefined || val === '') return '-';
        const num = Number(val);
        return Number.isNaN(num) ? '-' : num.toFixed(decimals);
    }

    function statusBadgeClass(status) {
        if (status === 'Layak') return 'bg-emerald-100 text-emerald-800 border-emerald-200';
        if (status === 'Waspada') return 'bg-amber-100 text-amber-800 border-amber-200';
        return 'bg-rose-100 text-rose-800 border-rose-200';
    }

    function buildQueryString(extraParams = {}) {
        const params = new URLSearchParams();
        Object.entries(extraParams).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== '') {
                params.set(key, value);
            }
        });
        if (fromInput.value) params.set('from', fromInput.value);
        if (toInput.value) params.set('to', toInput.value);
        if (pointSelect.value) params.set('water_point_id', pointSelect.value);
        return params.toString();
    }

    function syncExportButtonsState() {
        const shouldDisable = isBusy || !hasPreviewData;
        btnExportPdf.disabled   = shouldDisable;
        btnExportExcel.disabled = shouldDisable;

        btnExportPdf.title = shouldDisable && !isBusy
            ? 'Tidak ada data untuk diekspor'
            : 'Unduh laporan kualitas air dalam format PDF';
        btnExportExcel.title = shouldDisable && !isBusy
            ? 'Tidak ada data untuk diekspor'
            : 'Unduh laporan kualitas air dalam format Excel (.xlsx)';
    }

    function setLoading(isLoading) {
        isBusy              = isLoading;
        btnPreview.disabled = isLoading;
        btnReset.disabled   = isLoading;
        syncExportButtonsState();

        if (isLoading) {
            btnPreviewIcon.className = 'fa-solid fa-spinner fa-spin';
            btnPreviewText.textContent = 'Memuat...';
            errorBox.classList.add('hidden');
            successBox.classList.add('hidden');
            emptyBox.classList.add('hidden');
            tableWrapper.classList.add('hidden');
            loadingBox.classList.remove('hidden');
        } else {
            btnPreviewIcon.className = 'fa-solid fa-eye';
            btnPreviewText.textContent = 'Tampilkan Pratinjau';
            loadingBox.classList.add('hidden');
            if (hasPreviewData) {
                tableWrapper.classList.remove('hidden');
                emptyBox.classList.add('hidden');
            } else {
                emptyBox.classList.remove('hidden');
                tableWrapper.classList.add('hidden');
            }
        }
    }

    function setExportLoading(format, isLoading) {
        isBusy              = isLoading;
        btnPreview.disabled = isLoading;
        btnReset.disabled   = isLoading;
        syncExportButtonsState();

        if (isLoading) {
            errorBox.classList.add('hidden');
            successBox.classList.add('hidden');

            if (format === 'pdf') {
                btnExportPdfIcon.className = 'fa-solid fa-spinner fa-spin';
                btnExportPdfText.textContent = 'Menyiapkan PDF...';
            } else {
                btnExportExcelIcon.className = 'fa-solid fa-spinner fa-spin';
                btnExportExcelText.textContent = 'Menyiapkan Excel...';
            }
        } else {
            btnExportPdfIcon.className = 'fa-solid fa-file-pdf';
            btnExportPdfText.textContent = 'Export PDF';
            btnExportExcelIcon.className = 'fa-solid fa-file-excel';
            btnExportExcelText.textContent = 'Export Excel';
        }
    }

    function showSuccess(message) {
        successMessage.textContent = message;
        successBox.classList.remove('hidden');
    }

    function showError(title, messages = [], retryHandler = () => fetchPreview()) {
        lastFailedAction       = retryHandler;
        errorTitle.textContent = title;
        errorList.innerHTML    = '';
        messages.forEach((msg) => {
            const li = document.createElement('li');
            li.textContent = msg;
            errorList.appendChild(li);
        });
        errorBox.classList.remove('hidden');
    }

    function extractValidationMessages(payload) {
        const messages = [];
        if (payload && payload.errors && typeof payload.errors === 'object') {
            Object.values(payload.errors).forEach((errs) => {
                if (Array.isArray(errs)) {
                    errs.forEach((m) => messages.push(m));
                }
            });
        }
        return messages;
    }

    function extractFilename(contentDisposition, fallbackName) {
        if (!contentDisposition) return fallbackName;
        const utf8Match = contentDisposition.match(/filename\*=UTF-8''([^;\n]+)/i);
        if (utf8Match && utf8Match[1]) {
            return decodeURIComponent(utf8Match[1]);
        }
        const asciiMatch = contentDisposition.match(/filename="?([^";\n]+)"?/i);
        if (asciiMatch && asciiMatch[1]) {
            return asciiMatch[1];
        }
        return fallbackName;
    }

    function updateSummaryInfo(payload) {
        const filters = payload.filters || {};
        const rows    = Array.isArray(payload.data) ? payload.data : [];
        const total   = payload.meta?.total ?? rows.length;

        hasPreviewData = total > 0;
        syncExportButtonsState();

        totalBadgeText.textContent = `${total} Pengukuran`;

        if (filters.from && filters.to) {
            infoPeriode.textContent = `${formatDateShort(filters.from)} – ${formatDateShort(filters.to)}`;
        } else if (filters.from) {
            infoPeriode.textContent = `Mulai ${formatDateShort(filters.from)}`;
        } else if (filters.to) {
            infoPeriode.textContent = `Sampai ${formatDateShort(filters.to)}`;
        } else {
            infoPeriode.textContent = 'Semua Periode';
        }

        const sp = payload.selected_water_point;
        if (sp) {
            const label = `${sp.kode_titik ? sp.kode_titik + ' — ' : ''}${sp.nama}${sp.wilayah ? ' (' + sp.wilayah + ')' : ''}`;
            infoTitik.textContent = label;
            infoTitik.title = label;
        } else {
            infoTitik.textContent = 'Semua Titik Sumber Air';
            infoTitik.title = 'Semua Titik Sumber Air';
        }

        const hasFilter = Boolean(filters.from || filters.to || filters.water_point_id);
        activeBadge.classList.toggle('hidden', !hasFilter);

        let layak = 0, waspada = 0, tidakLayak = 0;
        rows.forEach((r) => {
            if (r.status === 'Layak') layak++;
            else if (r.status === 'Waspada') waspada++;
            else if (r.status === 'Tidak Layak') tidakLayak++;
        });
        statLayak.textContent      = layak;
        statWaspada.textContent    = waspada;
        statTidakLayak.textContent = tidakLayak;
    }

    function renderRows(payload) {
        const rows = Array.isArray(payload.data) ? payload.data : [];
        updateSummaryInfo(payload);

        if (rows.length === 0) {
            tableBody.innerHTML = '';
            tableWrapper.classList.add('hidden');
            emptyMessageEl.textContent = payload.message || 'Tidak ada data pengukuran kualitas air yang sesuai dengan filter yang dipilih.';
            emptyBox.classList.remove('hidden');
            return;
        }

        const html = rows.map((row, idx) => {
            const titleText = `${row.kode_titik ? escapeHtml(row.kode_titik) + ' · ' : ''}${escapeHtml(row.nama_titik ?? row.titik ?? '-')}`;
            const wilayahHtml = row.wilayah
                ? `<div class="text-[11px] text-slate-400">${escapeHtml(row.wilayah)}</div>`
                : '';
            const tanggalDisplay = row.tanggal_ukur_date || formatDateShort(row.tanggal_ukur);
            const jamDisplay     = row.tanggal_ukur_time || formatTime(row.tanggal_ukur);
            const tanggalHtml = row.tanggal_ukur
                ? `<div class="font-semibold text-slate-800">${escapeHtml(tanggalDisplay)}</div>
                   <div class="text-[11px] text-slate-400">${escapeHtml(jamDisplay)}</div>`
                : '<span class="text-slate-400">-</span>';

            return `
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="px-4 py-3.5 font-semibold text-slate-500">${idx + 1}</td>
                    <td class="px-4 py-3.5">
                        <div class="font-semibold text-slate-800">${titleText}</div>
                        ${wilayahHtml}
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">${tanggalHtml}</td>
                    <td class="px-4 py-3.5 text-right font-mono text-slate-800">${escapeHtml(formatNumber(row.ph, 2))}</td>
                    <td class="px-4 py-3.5 text-right font-mono text-slate-800">${escapeHtml(formatNumber(row.kekeruhan, 2))}</td>
                    <td class="px-4 py-3.5 text-right font-mono text-slate-800">${escapeHtml(formatNumber(row.tds, 1))}</td>
                    <td class="px-4 py-3.5 text-right font-mono text-slate-800">${escapeHtml(formatNumber(row.suhu, 1))}</td>
                    <td class="px-4 py-3.5 text-right font-mono text-slate-800">${escapeHtml(formatNumber(row.sisa_klor, 2))}</td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border ${statusBadgeClass(row.status)}">
                            ${escapeHtml(row.status ?? '-')}
                        </span>
                    </td>
                </tr>
            `;
        }).join('');

        tableBody.innerHTML = html;
        emptyBox.classList.add('hidden');
        tableWrapper.classList.remove('hidden');
    }

    async function fetchPreview() {
        const qs  = buildQueryString();
        const url = qs ? `${previewEndpoint}?${qs}` : previewEndpoint;

        setLoading(true);

        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            const payload = await response.json().catch(() => null);

            if (!response.ok) {
                showError(
                    payload?.message || `Gagal memuat pratinjau (HTTP ${response.status}).`,
                    extractValidationMessages(payload),
                    () => fetchPreview()
                );
                return;
            }

            window.history.replaceState({}, '', url);
            renderRows(payload);
        } catch (err) {
            showError(
                'Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.',
                [],
                () => fetchPreview()
            );
        } finally {
            setLoading(false);
        }
    }

    async function downloadExport(format) {
        const qs  = buildQueryString({ format });
        const url = `${exportEndpoint}?${qs}`;

        setExportLoading(format, true);

        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                const payload = await response.json().catch(() => null);
                showError(
                    payload?.message || `Gagal mengekspor laporan ${format.toUpperCase()} (HTTP ${response.status}).`,
                    extractValidationMessages(payload),
                    () => downloadExport(format)
                );
                return;
            }

            const blob = await response.blob();
            const fallbackFilename = `laporan-kualitas-air.${format}`;
            const filename = extractFilename(
                response.headers.get('Content-Disposition'),
                fallbackFilename
            );

            const downloadUrl = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = downloadUrl;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(downloadUrl);

            showSuccess(`Berkas ${filename} berhasil diunduh.`);
        } catch (err) {
            showError(
                `Gagal mengunduh berkas ${format.toUpperCase()}. Periksa koneksi lalu coba lagi.`,
                [],
                () => downloadExport(format)
            );
        } finally {
            setExportLoading(format, false);
        }
    }

    // Jika Admin mengubah filter setelah kondisi kosong, aktifkan kembali tombol agar bisa langsung ekspor
    [fromInput, toInput, pointSelect].forEach((input) => {
        input.addEventListener('change', () => {
            if (!hasPreviewData) {
                hasPreviewData = true;
                syncExportButtonsState();
            }
        });
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        fetchPreview();
    });

    btnReset.addEventListener('click', () => {
        fromInput.value   = '';
        toInput.value     = '';
        pointSelect.value = '';
        fetchPreview();
    });

    btnExportPdf.addEventListener('click', () => {
        downloadExport('pdf');
    });

    btnExportExcel.addEventListener('click', () => {
        downloadExport('xlsx');
    });

    btnRetry.addEventListener('click', () => {
        lastFailedAction();
    });

    btnCloseSuccess.addEventListener('click', () => {
        successBox.classList.add('hidden');
    });
});
</script>
@endpush
