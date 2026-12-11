@extends('layouts.app')

@section('title', 'Detail Penanganan Laporan | AquaCare')
@section('breadcrumb', 'Detail Penanganan')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    <a href="{{ route('petugas.tasks.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-cyan-700 hover:text-cyan-900 hover:underline">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Tugas Saya
    </a>

    <div id="detailLoading" class="rounded-2xl border border-slate-200 bg-white p-12 text-center shadow-sm" aria-live="polite">
        <i class="fa-solid fa-circle-notch animate-spin text-2xl text-cyan-600" aria-hidden="true"></i>
        <p class="mt-3 text-sm font-medium text-slate-500">Memuat detail penanganan...</p>
    </div>

    <div id="detailError" class="hidden rounded-2xl border border-rose-200 bg-rose-50 p-6 text-rose-800" role="alert">
        <div class="flex items-start gap-3">
            <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-600" aria-hidden="true"></i>
            <div>
                <h1 class="font-bold">Detail laporan tidak dapat dimuat</h1>
                <p id="detailErrorMessage" class="mt-1 text-sm leading-6"></p>
                <button id="retryDetail" type="button" class="mt-3 text-sm font-bold underline underline-offset-2">Coba lagi</button>
            </div>
        </div>
    </div>

    <div id="reportContent" class="hidden space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p id="reportCode" class="text-xs font-bold uppercase tracking-widest text-cyan-700"></p>
                    <h1 id="reportCategory" class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 md:text-3xl"></h1>
                    <p id="reportDescription" class="mt-3 break-words whitespace-pre-line text-sm leading-6 text-slate-600"></p>
                </div>
                <span id="reportStatus" class="inline-flex shrink-0 items-center rounded-full px-3 py-1.5 text-xs font-bold ring-1 ring-inset"></span>
            </div>
            <dl class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-4">
                <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Wilayah</dt><dd id="reportRegion" class="mt-1 text-sm font-semibold text-slate-700"></dd></div>
                <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Prioritas</dt><dd id="reportPriority" class="mt-1 text-sm font-semibold text-slate-700"></dd></div>
                <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tanggal laporan</dt><dd id="reportDate" class="mt-1 text-sm font-semibold text-slate-700"></dd></div>
                <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tanggal selesai</dt><dd id="reportCompletedDate" class="mt-1 text-sm font-semibold text-slate-700"></dd></div>
                <div class="sm:col-span-2 lg:col-span-4"><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Lokasi kejadian</dt><dd id="reportLocation" class="mt-1 break-words text-sm leading-6 text-slate-700"></dd></div>
            </dl>
        </section>

        <section class="grid grid-cols-1 gap-6 lg:grid-cols-5">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-3 md:p-6">
                <h2 class="text-base font-bold text-slate-900"><i class="fa-solid fa-image mr-2 text-cyan-700" aria-hidden="true"></i>Foto dari Pelapor</h2>
                <div id="reportPhotoEmpty" class="mt-4 hidden rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">Foto laporan tidak tersedia.</div>
                <img id="reportPhoto" class="mt-4 hidden max-h-[480px] w-full rounded-xl border border-slate-200 bg-slate-50 object-contain" alt="Foto yang dilampirkan pelapor" loading="lazy">
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2 md:p-6">
                <h2 class="text-base font-bold text-slate-900"><i class="fa-solid fa-user mr-2 text-cyan-700" aria-hidden="true"></i>Informasi Pelapor</h2>
                <dl class="mt-4 space-y-4">
                    <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nama</dt><dd id="reporterName" class="mt-1 text-sm font-semibold text-slate-700"></dd></div>
                    <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Email</dt><dd id="reporterEmail" class="mt-1 break-all text-sm text-slate-700"></dd></div>
                    <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Petugas</dt><dd id="assignedOfficer" class="mt-1 text-sm text-slate-700"></dd></div>
                    <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Titik sumber air</dt><dd id="waterPoint" class="mt-1 text-sm text-slate-700"></dd></div>
                </dl>
            </article>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-7">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Riwayat Penanganan</h2>
                    <p class="mt-1 text-sm text-slate-500">Catatan progres yang sudah disimpan untuk laporan ini.</p>
                </div>
                <span id="historyCount" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600"></span>
            </div>
            <div id="historyEmpty" class="mt-5 hidden rounded-xl border border-dashed border-slate-300 px-5 py-8 text-center text-sm text-slate-500">Belum ada riwayat penanganan.</div>
            <div id="historyList" class="mt-5 space-y-4"></div>
        </section>

        <section id="progressSection" class="rounded-2xl border border-cyan-200 bg-white p-5 shadow-sm md:p-7">
            <div class="mb-5">
                <p class="text-xs font-bold uppercase tracking-widest text-cyan-700">Pembaruan Petugas</p>
                <h2 class="mt-1 text-lg font-bold text-slate-900">Perbarui Progres Penanganan</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">Isi catatan setiap kali memperbarui progres. Foto bukti diperlukan saat laporan diselesaikan.</p>
            </div>

            <div id="submitSuccess" class="mb-5 hidden rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"></div>
            <div id="submitError" class="mb-5 hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert"></div>

            <form id="progressForm" class="space-y-5" novalidate>
                <div>
                    <label for="progressStatus" class="mb-1.5 block text-sm font-bold text-slate-700">Status progres <span class="text-rose-600">*</span></label>
                    <select id="progressStatus" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm outline-none transition focus:border-cyan-600 focus:ring-2 focus:ring-cyan-100">
                        <option value="Diproses">Diproses</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                    <p id="statusError" class="mt-1 hidden text-xs font-medium text-rose-700"></p>
                </div>

                <div>
                    <label for="progressNote" class="mb-1.5 block text-sm font-bold text-slate-700">Catatan penanganan <span class="text-rose-600">*</span></label>
                    <textarea id="progressNote" name="catatan" rows="4" maxlength="5000" required placeholder="Jelaskan pemeriksaan atau tindakan yang sudah dilakukan..." class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm leading-6 text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-cyan-600 focus:ring-2 focus:ring-cyan-100"></textarea>
                    <p id="noteError" class="mt-1 hidden text-xs font-medium text-rose-700"></p>
                </div>

                <div id="evidenceField" class="hidden">
                    <label for="evidencePhoto" class="mb-1.5 block text-sm font-bold text-slate-700">Foto bukti penyelesaian <span class="text-rose-600">*</span></label>
                    <input id="evidencePhoto" name="foto_bukti" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white text-sm text-slate-600 file:mr-4 file:cursor-pointer file:border-0 file:bg-cyan-50 file:px-4 file:py-2.5 file:text-sm file:font-bold file:text-cyan-800 hover:file:bg-cyan-100">
                    <p class="mt-1.5 text-xs text-slate-500">Format JPG, JPEG, atau PNG. Ukuran maksimum 5 MB.</p>
                    <p id="photoError" class="mt-1 hidden text-xs font-medium text-rose-700"></p>
                    <div id="evidencePreviewWrap" class="mt-4 hidden">
                        <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Pratinjau foto</p>
                        <img id="evidencePreview" class="max-h-72 w-full rounded-xl border border-slate-200 bg-slate-50 object-contain" alt="Pratinjau foto bukti">
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500"><span class="text-rose-600">*</span> Wajib diisi</p>
                    <button id="submitProgress" type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-cyan-700 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-cyan-800 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                        <i id="submitIcon" class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                        <span id="submitLabel">Simpan progres</span>
                    </button>
                </div>
            </form>
        </section>

        <section id="completedNotice" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-900">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600" aria-hidden="true"></i>
                <div><h2 class="font-bold">Laporan sudah selesai</h2><p class="mt-1 text-sm leading-6">Progres untuk laporan ini telah ditutup.</p></div>
            </div>
        </section>
    </div>
</div>
@endsection

@section('scripts')
<script>
(() => {
    const detailEndpoint = @json(route('petugas.reports.show', ['id' => $reportId]));
    const updateEndpoint = @json(route('petugas.reports.progress.update', ['id' => $reportId]));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const loading = document.getElementById('detailLoading');
    const errorPanel = document.getElementById('detailError');
    const errorMessage = document.getElementById('detailErrorMessage');
    const content = document.getElementById('reportContent');
    const historyList = document.getElementById('historyList');
    const historyEmpty = document.getElementById('historyEmpty');
    const progressSection = document.getElementById('progressSection');
    const completedNotice = document.getElementById('completedNotice');
    const form = document.getElementById('progressForm');
    const statusSelect = document.getElementById('progressStatus');
    const evidenceField = document.getElementById('evidenceField');
    const photoInput = document.getElementById('evidencePhoto');
    const previewWrap = document.getElementById('evidencePreviewWrap');
    const preview = document.getElementById('evidencePreview');
    const successPanel = document.getElementById('submitSuccess');
    const submitError = document.getElementById('submitError');
    const submitButton = document.getElementById('submitProgress');
    const submitLabel = document.getElementById('submitLabel');
    const submitIcon = document.getElementById('submitIcon');
    let currentReport = null;
    let previewUrl = null;

    const statusStyles = {
        Ditugaskan: 'bg-blue-50 text-blue-800 ring-blue-600/15',
        Diproses: 'bg-cyan-50 text-cyan-800 ring-cyan-600/15',
        Selesai: 'bg-emerald-50 text-emerald-800 ring-emerald-600/15',
        Ditolak: 'bg-rose-50 text-rose-800 ring-rose-600/15',
    };

    function setText(id, value, fallback = '—') {
        document.getElementById(id).textContent = value === undefined || value === null || value === '' ? fallback : String(value);
    }

    function formatDate(value) {
        if (!value) return '—';
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
    }

    function locationText(location) {
        if (!location) return '—';
        if (typeof location === 'string') return location;
        const address = location.alamat || location.address || location.alamat_lengkap || location.formatted_address;
        const coordinates = [location.latitude, location.longitude].filter(value => value !== undefined && value !== null && value !== '').join(', ');
        return [address, coordinates ? 'Koordinat: ' + coordinates : null].filter(Boolean).join(' · ') || '—';
    }

    function makeStatusBadge(status) {
        const badge = document.getElementById('reportStatus');
        badge.className = 'inline-flex shrink-0 items-center rounded-full px-3 py-1.5 text-xs font-bold ring-1 ring-inset ' + (statusStyles[status] || 'bg-slate-100 text-slate-700 ring-slate-500/10');
        badge.textContent = status || 'Status tidak tersedia';
    }

    function setPrivateImage(image, emptyState, url, alt) {
        image.classList.add('hidden');
        emptyState?.classList.add('hidden');
        image.onerror = () => {
            image.classList.add('hidden');
            emptyState?.classList.remove('hidden');
        };
        if (!url) {
            emptyState?.classList.remove('hidden');
            return;
        }
        image.alt = alt;
        image.src = url;
        image.classList.remove('hidden');
    }

    function renderHistory(items) {
        historyList.replaceChildren();
        const history = Array.isArray(items) ? items : [];
        document.getElementById('historyCount').textContent = history.length + ' pembaruan';
        historyEmpty.classList.toggle('hidden', history.length > 0);

        history.forEach(item => {
            const article = document.createElement('article');
            article.className = 'rounded-xl border border-slate-200 p-4 sm:p-5';
            const heading = document.createElement('div');
            heading.className = 'flex flex-wrap items-start justify-between gap-2';
            const title = document.createElement('h3');
            title.className = 'font-bold text-slate-800';
            title.textContent = item.status_penanganan || 'Pembaruan status';
            const date = document.createElement('time');
            date.className = 'text-xs text-slate-500';
            date.textContent = formatDate(item.tanggal_pembaruan);
            heading.append(title, date);
            article.append(heading);

            const officer = document.createElement('p');
            officer.className = 'mt-1 text-xs text-slate-500';
            officer.textContent = 'Petugas: ' + (item.petugas || '—');
            article.append(officer);

            const note = document.createElement('p');
            note.className = 'mt-3 whitespace-pre-line text-sm leading-6 text-slate-700';
            note.textContent = item.catatan || 'Tidak ada catatan.';
            article.append(note);

            if (item.foto_bukti_url) {
                const image = document.createElement('img');
                image.className = 'mt-4 max-h-80 w-full rounded-xl border border-slate-200 bg-slate-50 object-contain';
                image.alt = 'Foto bukti ' + (item.status_penanganan || 'penanganan');
                image.loading = 'lazy';
                image.src = item.foto_bukti_url;
                image.onerror = () => image.replaceWith(Object.assign(document.createElement('p'), {
                    className: 'mt-3 text-xs text-slate-500',
                    textContent: 'Foto bukti tidak dapat dimuat.',
                }));
                article.append(image);
            }

            historyList.append(article);
        });
    }

    function renderReport(report) {
        currentReport = report;
        setText('reportCode', report.kode_laporan || ('Laporan #' + report.laporan_id));
        setText('reportCategory', report.kategori_masalah, 'Laporan masalah air');
        setText('reportDescription', report.deskripsi, 'Tidak ada deskripsi.');
        setText('reportRegion', report.wilayah);
        setText('reportPriority', report.prioritas || 'Belum diatur');
        setText('reportDate', formatDate(report.tanggal_laporan));
        setText('reportCompletedDate', formatDate(report.tanggal_selesai));
        setText('reportLocation', locationText(report.lokasi));
        setText('reporterName', report.pelapor?.name);
        setText('reporterEmail', report.pelapor?.email);
        setText('assignedOfficer', report.petugas?.name);
        setText('waterPoint', report.titik_air);
        makeStatusBadge(report.status_laporan);

        const photo = document.getElementById('reportPhoto');
        const photoEmpty = document.getElementById('reportPhotoEmpty');
        setPrivateImage(photo, photoEmpty, report.foto_pelapor_url, 'Foto laporan ' + (report.kode_laporan || report.laporan_id));
        renderHistory(report.riwayat_penanganan);

        const isOpen = ['Ditugaskan', 'Diproses'].includes(report.status_laporan);
        progressSection.classList.toggle('hidden', !isOpen);
        completedNotice.classList.toggle('hidden', isOpen);
    }

    async function loadDetail(showLoading = true) {
        errorPanel.classList.add('hidden');
        if (showLoading && !currentReport) loading.classList.remove('hidden');
        try {
            const response = await fetch(detailEndpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const body = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(body.message || (response.status === 404 ? 'Laporan tidak ditemukan atau tidak ditugaskan kepada Anda.' : 'Tidak dapat mengambil detail laporan.'));
            if (!body.data) throw new Error('Data detail laporan tidak tersedia.');
            renderReport(body.data);
            content.classList.remove('hidden');
            loading.classList.add('hidden');
        } catch (exception) {
            loading.classList.add('hidden');
            errorMessage.textContent = exception.message || 'Terjadi kesalahan saat memuat detail laporan.';
            errorPanel.classList.remove('hidden');
            if (currentReport) content.classList.remove('hidden');
        }
    }

    function setFieldError(id, message) {
        const element = document.getElementById(id);
        element.textContent = message;
        element.classList.toggle('hidden', !message);
    }

    function clearErrors() {
        ['statusError', 'noteError', 'photoError'].forEach(id => setFieldError(id, ''));
        submitError.classList.add('hidden');
        submitError.textContent = '';
        successPanel.classList.add('hidden');
    }

    function updateEvidenceVisibility() {
        const required = statusSelect.value === 'Selesai';
        evidenceField.classList.toggle('hidden', !required);
        photoInput.required = required;
        if (!required) {
            photoInput.value = '';
            previewWrap.classList.add('hidden');
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
        setFieldError('photoError', '');
    }

    function setSubmitting(isSubmitting) {
        submitButton.disabled = isSubmitting;
        submitButton.setAttribute('aria-busy', isSubmitting ? 'true' : 'false');
        submitLabel.textContent = isSubmitting ? 'Menyimpan...' : 'Simpan progres';
        submitIcon.className = isSubmitting ? 'fa-solid fa-circle-notch animate-spin' : 'fa-solid fa-floppy-disk';
    }

    statusSelect.addEventListener('change', updateEvidenceVisibility);
    photoInput.addEventListener('change', () => {
        clearErrors();
        const file = photoInput.files?.[0];
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        previewWrap.classList.add('hidden');
        if (!file) return;

        const allowedTypes = ['image/jpeg', 'image/png'];
        if (!allowedTypes.includes(file.type) || file.size > 5 * 1024 * 1024) {
            setFieldError('photoError', file.size > 5 * 1024 * 1024 ? 'Ukuran foto maksimal 5 MB.' : 'Format foto harus JPG, JPEG, atau PNG.');
            photoInput.value = '';
            return;
        }
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        previewWrap.classList.remove('hidden');
    });

    form.addEventListener('input', event => {
        if (event.target.id === 'progressNote') setFieldError('noteError', '');
        submitError.classList.add('hidden');
        successPanel.classList.add('hidden');
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        clearErrors();

        const note = document.getElementById('progressNote').value.trim();
        if (!note) {
            setFieldError('noteError', 'Catatan penanganan wajib diisi.');
            document.getElementById('progressNote').focus();
            return;
        }
        if (statusSelect.value === 'Selesai' && !photoInput.files?.length) {
            setFieldError('photoError', 'Foto bukti wajib diunggah saat laporan diselesaikan.');
            photoInput.focus();
            return;
        }
        if (!csrfToken) {
            submitError.textContent = 'Token keamanan tidak tersedia. Muat ulang halaman dan coba kembali.';
            submitError.classList.remove('hidden');
            return;
        }

        const formData = new FormData(form);
        formData.set('catatan', note);
        formData.append('_method', 'PATCH');
        setSubmitting(true);

        try {
            const response = await fetch(updateEndpoint, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: formData,
                credentials: 'same-origin',
            });
            const body = await response.json().catch(() => ({}));

            if (response.status === 422) {
                const errors = body.errors || {};
                if (errors.status?.[0]) setFieldError('statusError', errors.status[0]);
                if (errors.catatan?.[0]) setFieldError('noteError', errors.catatan[0]);
                if (errors.foto_bukti?.[0]) setFieldError('photoError', errors.foto_bukti[0]);
                const generalError = body.message || 'Periksa kembali data yang Anda masukkan.';
                submitError.textContent = generalError;
                submitError.classList.remove('hidden');
                return;
            }
            if (!response.ok) throw new Error(body.message || 'Progres gagal disimpan. Periksa koneksi lalu coba lagi.');

            form.reset();
            updateEvidenceVisibility();
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
            successPanel.textContent = body.message || 'Progres berhasil disimpan.';
            successPanel.classList.remove('hidden');
            await loadDetail(false);
            successPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (exception) {
            submitError.textContent = exception.message || 'Terjadi kesalahan saat menyimpan progres.';
            submitError.classList.remove('hidden');
        } finally {
            setSubmitting(false);
        }
    });

    document.getElementById('retryDetail').addEventListener('click', () => loadDetail(true));
    updateEvidenceVisibility();
    loadDetail();
})();
</script>
@endsection
