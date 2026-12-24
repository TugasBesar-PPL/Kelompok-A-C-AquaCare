@extends('layouts.app')

@section('title', 'Statistik Laporan Warga — AquaCare Admin')
@section('breadcrumb', 'Statistik Laporan')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-600 block mb-1">PBI-14 · STATISTIK WARGA</span>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Statistik Laporan Warga</h1>
            <p class="text-xs text-slate-500 mt-1">Pantau jumlah laporan dan rata-rata durasi penyelesaian berdasarkan periode dan kelompok.</p>
        </div>
        <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200/80">
            <i class="fa-solid fa-chart-column text-cyan-600"></i>
            <span>Ringkasan laporan</span>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <form id="report-statistics-filter" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label for="statistics-from" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal Awal</label>
                    <input type="date" id="statistics-from" name="from"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs text-slate-800 bg-white">
                </div>
                <div>
                    <label for="statistics-to" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal Akhir</label>
                    <input type="date" id="statistics-to" name="to"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs text-slate-800 bg-white">
                </div>
                <div>
                    <label for="statistics-group-by" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kelompokkan Berdasarkan</label>
                    <select id="statistics-group-by" name="group_by"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs text-slate-800 bg-white">
                        <option value="kategori_masalah">Kategori Masalah</option>
                        <option value="wilayah">Wilayah</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" id="statistics-apply"
                            class="px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1.5 shadow-xs">
                        <i class="fa-solid fa-filter"></i><span>Terapkan Filter</span>
                    </button>
                    <button type="button" id="statistics-reset"
                            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-rotate-left"></i><span>Reset Filter</span>
                    </button>
                </div>
                <span id="statistics-period-label" class="text-[11px] text-slate-500"></span>
            </div>
        </form>
    </div>

    <div id="statistics-error" class="hidden rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 shadow-xs" role="alert"></div>
    <div id="statistics-loading" class="hidden rounded-xl border border-cyan-100 bg-cyan-50 px-4 py-3 text-xs font-medium text-cyan-800" role="status" aria-live="polite">
        <i class="fa-solid fa-spinner fa-spin mr-2"></i>Memuat statistik laporan...
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <section class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex items-start justify-between gap-3" aria-labelledby="statistics-total-label">
            <div>
                <p id="statistics-total-label" class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Jumlah Laporan</p>
                <div class="mt-2 flex items-baseline gap-2">
                    <span id="statistics-total" class="text-3xl font-extrabold text-slate-900 tracking-tight">—</span>
                    <span class="text-xs font-semibold text-slate-500">laporan</span>
                </div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-file-lines"></i>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex items-start justify-between gap-3" aria-labelledby="statistics-average-label">
            <div>
                <p id="statistics-average-label" class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Rata-Rata Durasi Penyelesaian</p>
                <div class="mt-2 flex items-baseline gap-2">
                    <span id="statistics-average" class="text-3xl font-extrabold text-slate-900 tracking-tight">—</span>
                    <span class="text-sm font-semibold text-slate-400">jam</span>
                </div>
                <p id="statistics-average-note" class="mt-2 text-[11px] text-slate-500">Dihitung dari laporan selesai dengan tanggal yang valid.</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-clock"></i>
            </div>
        </section>
    </div>

    <div id="statistics-empty" class="hidden rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400">
            <i class="fa-regular fa-folder-open"></i>
        </div>
        <h2 class="text-sm font-bold text-slate-800">Tidak ada laporan pada periode ini</h2>
        <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">Coba pilih rentang tanggal lain untuk melihat statistik laporan warga.</p>
    </div>

    <div id="statistics-results" class="grid grid-cols-1 gap-6">
        <section class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">Jumlah Laporan per Kelompok</h2>
                <p id="statistics-chart-caption" class="mt-0.5 text-xs text-slate-500">Grafik mengikuti kelompok yang dipilih.</p>
            </div>
            <div class="relative h-72">
                <canvas id="report-statistics-chart" aria-label="Grafik batang jumlah laporan" role="img"></canvas>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Rincian Statistik</h2>
                <p class="text-xs text-slate-500 mt-0.5">Jumlah laporan untuk setiap kelompok pada filter aktif.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[420px] text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/60 text-slate-600">
                            <th id="statistics-table-label-heading" scope="col" class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">Kelompok</th>
                            <th scope="col" class="text-xs font-bold uppercase tracking-wider px-5 py-3.5 text-right">Jumlah Laporan</th>
                        </tr>
                    </thead>
                    <tbody id="statistics-table-body" class="divide-y divide-slate-100">
                        <tr><td colspan="2" class="px-5 py-8 text-center text-xs text-slate-500">Memuat data statistik...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(() => {
    const endpoint = @json(route('admin.reports.statistics'));
    const form = document.getElementById('report-statistics-filter');
    const fromInput = document.getElementById('statistics-from');
    const toInput = document.getElementById('statistics-to');
    const groupInput = document.getElementById('statistics-group-by');
    const applyButton = document.getElementById('statistics-apply');
    const loading = document.getElementById('statistics-loading');
    const error = document.getElementById('statistics-error');
    const empty = document.getElementById('statistics-empty');
    const results = document.getElementById('statistics-results');
    const tableBody = document.getElementById('statistics-table-body');
    const total = document.getElementById('statistics-total');
    const average = document.getElementById('statistics-average');
    const averageNote = document.getElementById('statistics-average-note');
    const periodLabel = document.getElementById('statistics-period-label');
    const tableLabelHeading = document.getElementById('statistics-table-label-heading');
    const chartCaption = document.getElementById('statistics-chart-caption');
    const chartCanvas = document.getElementById('report-statistics-chart');
    const numberFormat = new Intl.NumberFormat('id-ID');
    const decimalFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    let chart = null;
    let currentRequest = null;

    const groupLabel = () => groupInput.value === 'wilayah' ? 'Wilayah' : 'Kategori Masalah';
    const formatDate = (value) => {
        if (!value) return null;
        const [year, month, day] = value.split('-').map(Number);
        return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
            .format(new Date(year, month - 1, day));
    };

    function setTableRows(rows) {
        tableBody.replaceChildren();
        if (rows.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 2;
            cell.className = 'px-5 py-8 text-center text-xs text-slate-500';
            cell.textContent = 'Belum ada kelompok laporan untuk ditampilkan.';
            row.appendChild(cell);
            tableBody.appendChild(row);
            return;
        }

        rows.forEach((item) => {
            const row = document.createElement('tr');
            row.className = 'hover:bg-slate-50/70 transition-colors';
            const labelCell = document.createElement('td');
            labelCell.className = 'px-5 py-3.5 text-xs font-semibold text-slate-800';
            labelCell.textContent = item.label;
            const countCell = document.createElement('td');
            countCell.className = 'px-5 py-3.5 text-xs font-bold text-slate-800 text-right tabular-nums';
            countCell.textContent = numberFormat.format(item.jumlah);
            row.append(labelCell, countCell);
            tableBody.appendChild(row);
        });
    }

    function setTableMessage(message) {
        tableBody.replaceChildren();
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 2;
        cell.className = 'px-5 py-8 text-center text-xs text-rose-700';
        cell.textContent = message;
        row.appendChild(cell);
        tableBody.appendChild(row);
    }

    function clearStatisticsAfterError(message) {
        total.textContent = '—';
        average.textContent = '—';
        averageNote.textContent = 'Statistik tidak tersedia karena permintaan gagal.';
        periodLabel.textContent = '';
        empty.classList.add('hidden');
        results.classList.remove('hidden');
        setTableMessage(message);

        if (chart) {
            chart.destroy();
            chart = null;
        }
    }

    function renderChart(rows) {
        const labels = rows.map((item) => item.label);
        const values = rows.map((item) => item.jumlah);

        if (chart) {
            chart.destroy();
            chart = null;
        }

        chart = new Chart(chartCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Jumlah laporan',
                    data: values,
                    backgroundColor: 'rgba(8, 145, 178, 0.72)',
                    borderColor: '#0891b2',
                    borderWidth: 1,
                    borderRadius: 6,
                    maxBarThickness: 48,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    }

    function renderStatistics(data) {
        total.textContent = numberFormat.format(data.jumlah);
        tableLabelHeading.textContent = groupLabel();
        chartCaption.textContent = `Jumlah laporan berdasarkan ${groupLabel().toLowerCase()}.`;
        const start = formatDate(data.filters.from);
        const end = formatDate(data.filters.to);
        periodLabel.textContent = start && end ? `${start} – ${end}` : start ? `Mulai ${start}` : end ? `Sampai ${end}` : 'Semua Periode';

        if (data.rata_rata_durasi_jam === null) {
            average.textContent = '—';
            averageNote.textContent = 'Belum ada data penyelesaian yang valid pada periode ini.';
        } else {
            average.textContent = decimalFormat.format(data.rata_rata_durasi_jam);
            averageNote.textContent = `Dihitung dari ${numberFormat.format(data.laporan_selesai_dihitung)} laporan selesai dengan tanggal valid.`;
        }

        const noReports = data.is_empty || data.jumlah === 0;
        empty.classList.toggle('hidden', !noReports);
        results.classList.toggle('hidden', noReports);
        if (noReports) {
            setTableRows([]);
            if (chart) {
                chart.destroy();
                chart = null;
            }
            return;
        }

        setTableRows(data.grouped);
        renderChart(data.grouped);
    }

    async function loadStatistics() {
        if (currentRequest) currentRequest.abort();
        currentRequest = new AbortController();
        const request = currentRequest;
        const query = new URLSearchParams({ group_by: groupInput.value });
        if (fromInput.value) query.set('from', fromInput.value);
        if (toInput.value) query.set('to', toInput.value);

        error.classList.add('hidden');
        error.textContent = '';
        loading.classList.remove('hidden');
        applyButton.disabled = true;
        applyButton.classList.add('opacity-60', 'cursor-wait');

        try {
            const response = await fetch(`${endpoint}?${query.toString()}`, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                const validationMessage = payload.errors
                    ? Object.values(payload.errors).flat().join(' ')
                    : null;
                throw new Error(validationMessage || payload.message || 'Statistik laporan gagal dimuat.');
            }
            renderStatistics(payload.data);
        } catch (exception) {
            if (exception.name === 'AbortError') return;
            const message = exception.message || 'Terjadi kesalahan saat mengambil statistik laporan.';
            clearStatisticsAfterError(message);
            error.textContent = message;
            error.classList.remove('hidden');
        } finally {
            if (currentRequest === request) {
                currentRequest = null;
                loading.classList.add('hidden');
                applyButton.disabled = false;
                applyButton.classList.remove('opacity-60', 'cursor-wait');
            }
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        loadStatistics();
    });
    [fromInput, toInput, groupInput].forEach((input) => input.addEventListener('change', loadStatistics));
    document.getElementById('statistics-reset').addEventListener('click', () => {
        form.reset();
        loadStatistics();
    });

    loadStatistics();
})();
</script>
@endpush
