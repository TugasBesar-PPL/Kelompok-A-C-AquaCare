@extends('layouts.app')

@section('title', 'Tugas Saya | AquaCare')
@section('breadcrumb', 'Tugas Saya')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-cyan-700">Penanganan Laporan</p>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 md:text-3xl">Tugas Saya</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Daftar laporan warga yang ditugaskan kepada Anda.</p>
        </div>
        <button id="refreshTasks" type="button" class="inline-flex items-center justify-center gap-2 self-start rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 sm:self-auto">
            <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
            <span>Muat ulang</span>
        </button>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-6" aria-live="polite">
        <div id="tasksLoading" class="flex items-center justify-center gap-3 py-14 text-sm font-medium text-slate-500">
            <i class="fa-solid fa-circle-notch animate-spin text-lg text-cyan-600" aria-hidden="true"></i>
            <span>Memuat tugas Anda...</span>
        </div>

        <div id="tasksError" class="hidden rounded-xl border border-rose-200 bg-rose-50 p-5 text-rose-800" role="alert">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-600" aria-hidden="true"></i>
                <div class="flex-1">
                    <p class="font-bold">Tugas gagal dimuat</p>
                    <p id="tasksErrorMessage" class="mt-1 text-sm"></p>
                    <button id="retryTasks" type="button" class="mt-3 text-sm font-bold text-rose-800 underline decoration-rose-300 underline-offset-2 hover:text-rose-950">Coba lagi</button>
                </div>
            </div>
        </div>

        <div id="tasksEmpty" class="hidden py-14 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-cyan-50 text-cyan-700">
                <i class="fa-solid fa-clipboard-check text-2xl" aria-hidden="true"></i>
            </span>
            <h2 class="mt-4 text-lg font-bold text-slate-800">Belum ada laporan yang ditugaskan</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">Laporan yang ditugaskan kepada Anda akan tampil di halaman ini.</p>
        </div>

        <div id="tasksList" class="hidden grid grid-cols-1 gap-4 lg:grid-cols-2"></div>
    </section>
</div>
@endsection

@section('scripts')
<script>
(() => {
    const endpoint = @json(route('petugas.reports.index'));
    const detailTemplate = @json(route('petugas.tasks.show', ['id' => '__report_id__']));
    const loading = document.getElementById('tasksLoading');
    const error = document.getElementById('tasksError');
    const errorMessage = document.getElementById('tasksErrorMessage');
    const empty = document.getElementById('tasksEmpty');
    const list = document.getElementById('tasksList');
    const refreshButton = document.getElementById('refreshTasks');

    const statusStyles = {
        Ditugaskan: 'bg-blue-50 text-blue-800 ring-blue-600/15',
        Diproses: 'bg-cyan-50 text-cyan-800 ring-cyan-600/15',
        Selesai: 'bg-emerald-50 text-emerald-800 ring-emerald-600/15',
        Ditolak: 'bg-rose-50 text-rose-800 ring-rose-600/15',
    };
    const priorityStyles = {
        Tinggi: 'text-rose-700 bg-rose-50',
        Sedang: 'text-amber-700 bg-amber-50',
        Rendah: 'text-emerald-700 bg-emerald-50',
    };

    function formatDate(value) {
        if (!value) return '—';
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(date);
    }

    function makeElement(tag, className, text) {
        const element = document.createElement(tag);
        element.className = className;
        if (text !== undefined && text !== null) element.textContent = text;
        return element;
    }

    function makeCard(report) {
        const card = makeElement('article', 'flex h-full flex-col rounded-xl border border-slate-200 bg-white p-5 transition hover:border-cyan-300 hover:shadow-md');
        const top = makeElement('div', 'flex flex-wrap items-start justify-between gap-3');
        const identity = makeElement('div', 'min-w-0');
        identity.append(makeElement('p', 'text-xs font-bold uppercase tracking-wider text-cyan-700', report.kode_laporan || ('Laporan #' + report.laporan_id)));
        identity.append(makeElement('h2', 'mt-1 text-base font-bold text-slate-900', report.kategori_masalah || 'Laporan masalah air'));

        const status = makeElement('span', 'inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset ' + (statusStyles[report.status_laporan] || 'bg-slate-100 text-slate-700 ring-slate-500/10'), report.status_laporan || 'Status tidak tersedia');
        top.append(identity, status);
        card.append(top);

        const details = makeElement('dl', 'mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2');
        const fields = [
            ['Wilayah', report.wilayah || '—'],
            ['Pelapor', report.pelapor || '—'],
            ['Titik sumber air', report.titik_air || '—'],
            ['Tanggal laporan', formatDate(report.tanggal_laporan)],
        ];
        fields.forEach(([label, value]) => {
            const item = makeElement('div', 'min-w-0');
            item.append(makeElement('dt', 'text-[11px] font-bold uppercase tracking-wider text-slate-400', label));
            item.append(makeElement('dd', 'mt-1 truncate text-sm font-medium text-slate-700', value));
            details.append(item);
        });
        card.append(details);

        const footer = makeElement('div', 'mt-auto flex items-center justify-between gap-3 border-t border-slate-100 pt-4');
        const priority = makeElement('span', 'rounded-md px-2.5 py-1 text-xs font-bold ' + (priorityStyles[report.prioritas] || 'bg-slate-100 text-slate-600'), 'Prioritas: ' + (report.prioritas || 'Belum diatur'));
        const link = makeElement('a', 'inline-flex items-center gap-2 rounded-lg bg-cyan-700 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-cyan-800 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2', 'Buka detail');
        link.href = detailTemplate.replace('__report_id__', encodeURIComponent(report.laporan_id));
        link.setAttribute('aria-label', 'Buka detail laporan ' + (report.kode_laporan || report.laporan_id));
        link.insertAdjacentHTML('beforeend', ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>');
        footer.append(priority, link);
        card.append(footer);
        return card;
    }

    async function loadTasks() {
        loading.classList.remove('hidden');
        error.classList.add('hidden');
        empty.classList.add('hidden');
        list.classList.add('hidden');
        list.replaceChildren();
        refreshButton.disabled = true;
        refreshButton.classList.add('opacity-60', 'cursor-wait');

        try {
            const response = await fetch(endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const body = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(body.message || 'Tidak dapat mengambil daftar tugas.');
            const reports = Array.isArray(body.data) ? body.data : [];
            loading.classList.add('hidden');

            if (reports.length === 0) {
                empty.classList.remove('hidden');
                return;
            }

            reports.forEach(report => list.append(makeCard(report)));
            list.classList.remove('hidden');
        } catch (exception) {
            loading.classList.add('hidden');
            errorMessage.textContent = exception.message || 'Terjadi kesalahan saat memuat tugas.';
            error.classList.remove('hidden');
        } finally {
            refreshButton.disabled = false;
            refreshButton.classList.remove('opacity-60', 'cursor-wait');
        }
    }

    document.getElementById('retryTasks').addEventListener('click', loadTasks);
    refreshButton.addEventListener('click', loadTasks);
    loadTasks();
})();
</script>
@endsection
