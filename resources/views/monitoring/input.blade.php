@extends('layouts.app')

@section('title', 'Input Hasil Pengukuran — AquaCare')
@section('breadcrumb', 'Pengukuran Air / Input Pengukuran')

@section('content')
<div class="max-w-6xl mx-auto">
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Input Hasil Pengukuran Kualitas Air</h1>
            <p class="text-sm text-slate-500 mt-1">Catat hasil pengukuran lima parameter pada titik sumber air untuk evaluasi kelayakan otomatis.</p>
        </div>
        <a href="{{ route('monitoring.index') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition-colors shadow-xs whitespace-nowrap">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Pengukuran</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri: Form Input -->
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <form action="{{ route('monitoring.store') }}" method="POST" class="space-y-5" id="formInputPengukuran">
                @csrf

                <div>
                    <label for="titik_air_id" class="block text-sm font-medium text-slate-700 mb-1.5">Titik Sumber Air *</label>
                    <select id="titik_air_id" name="titik_air_id" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-teal-600/20 focus:border-teal-600">
                        <option value="">-- Pilih Titik Sumber Air --</option>
                        @foreach ($titikList as $titik)
                            <option value="{{ $titik->titik_air_id }}"
                                {{ (string) old('titik_air_id', $selectedTitikId) === (string) $titik->titik_air_id ? 'selected' : '' }}>
                                {{ $titik->kode_titik }} — {{ $titik->nama }} ({{ $titik->wilayah }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="tanggal_pengukuran" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal & Jam Pengukuran *</label>
                        <input id="tanggal_pengukuran" type="datetime-local" name="tanggal_pengukuran" required
                               value="{{ old('tanggal_pengukuran', now()->format('Y-m-d\TH:i')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600/20 focus:border-teal-600">
                    </div>
                    <div>
                        <label for="jadwal_id" class="block text-sm font-medium text-slate-700 mb-1.5">ID Jadwal Pemeriksaan (Opsional)</label>
                        <input id="jadwal_id" type="number" name="jadwal_id" value="{{ old('jadwal_id') }}" placeholder="Kosongkan jika insidental"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600/20 focus:border-teal-600">
                    </div>
                </div>

                <div class="border-t border-slate-200 pt-5">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-sm font-semibold text-slate-800">Parameter Kualitas Air</h2>
                        <span class="text-xs text-slate-400">Semua parameter wajib diisi</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="param_ph" class="text-sm font-medium text-slate-700">pH (0 - 14) *</label>
                                <span id="badge_ph" class="hidden px-2 py-0.5 rounded-full text-[11px] font-semibold"></span>
                            </div>
                            <input id="param_ph" type="number" step="0.01" min="0" max="14" name="ph" required value="{{ old('ph') }}"
                                   placeholder="Contoh: 7.0"
                                   data-param="ph"
                                   class="param-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600/20 focus:border-teal-600">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="param_kekeruhan" class="text-sm font-medium text-slate-700">Kekeruhan (NTU) *</label>
                                <span id="badge_kekeruhan" class="hidden px-2 py-0.5 rounded-full text-[11px] font-semibold"></span>
                            </div>
                            <input id="param_kekeruhan" type="number" step="0.01" min="0" name="kekeruhan" required value="{{ old('kekeruhan') }}"
                                   placeholder="Contoh: 4.0"
                                   data-param="kekeruhan"
                                   class="param-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600/20 focus:border-teal-600">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="param_tds" class="text-sm font-medium text-slate-700">TDS (mg/L) *</label>
                                <span id="badge_tds" class="hidden px-2 py-0.5 rounded-full text-[11px] font-semibold"></span>
                            </div>
                            <input id="param_tds" type="number" step="0.01" min="0" name="tds" required value="{{ old('tds') }}"
                                   placeholder="Contoh: 245"
                                   data-param="tds"
                                   class="param-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600/20 focus:border-teal-600">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="param_suhu" class="text-sm font-medium text-slate-700">Suhu (°C) *</label>
                                <span id="badge_suhu" class="hidden px-2 py-0.5 rounded-full text-[11px] font-semibold"></span>
                            </div>
                            <input id="param_suhu" type="number" step="0.01" min="0" name="suhu" required value="{{ old('suhu') }}"
                                   placeholder="Contoh: 26.5"
                                   data-param="suhu"
                                   class="param-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600/20 focus:border-teal-600">
                        </div>

                        <div class="sm:col-span-2">
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="param_sisa_klor" class="text-sm font-medium text-slate-700">Sisa Klor (mg/L) *</label>
                                <span id="badge_sisa_klor" class="hidden px-2 py-0.5 rounded-full text-[11px] font-semibold"></span>
                            </div>
                            <input id="param_sisa_klor" type="number" step="0.01" min="0" name="sisa_klor" required value="{{ old('sisa_klor') }}"
                                   placeholder="Contoh: 0.4"
                                   data-param="sisa_klor"
                                   class="param-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600/20 focus:border-teal-600">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#0f3443] text-white text-sm font-semibold hover:bg-[#164a5f] transition-colors">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Pengukuran</span>
                    </button>
                    <a href="{{ route('monitoring.index') }}"
                       class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                        Batal
                    </a>
                </div>
            </form>
        </div>

        <!-- Kolom Kanan: Preview Status & Acuan Baku Mutu -->
        <div class="lg:col-span-5 space-y-5">
            <!-- Kartu Preview Status Kelayakan -->
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900">Estimasi Status Kelayakan</h2>
                    <span id="previewOverallBadge" class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                        Menunggu input
                    </span>
                </div>
                <p id="previewOverallNote" class="text-xs text-slate-500 mt-2">
                    Isi kelima parameter di samping untuk melihat perkiraan status sebelum disimpan.
                </p>
            </div>

            <!-- Kartu Acuan Baku Mutu Aktif -->
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="mb-3">
                    <h2 class="text-sm font-bold text-slate-900">Acuan Baku Mutu Aktif</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Nilai di luar rentang Waspada akan otomatis berstatus Tidak Layak.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-2 pr-2">Parameter</th>
                                <th class="py-2 px-2">Layak</th>
                                <th class="py-2 pl-2">Waspada</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($standards as $kode => $meta)
                                @php $unit = !empty($meta['unit']) ? ' ' . $meta['unit'] : ''; @endphp
                                <tr>
                                    <td class="py-2.5 pr-2 font-medium text-slate-800">{{ $meta['label'] }}</td>
                                    <td class="py-2.5 px-2 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-medium">
                                            {{ $meta['min'] }} - {{ $meta['max'] }}{{ $unit }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 pl-2 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-medium">
                                            {{ $meta['waspada_min'] }} - {{ $meta['waspada_max'] }}{{ $unit }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Catatan Singkat -->
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 space-y-1.5">
                <div class="font-semibold text-slate-800">Informasi Penyimpanan</div>
                <p>• Status kelayakan dihitung otomatis oleh sistem saat data disimpan.</p>
                <p>• Status terkini titik sumber air akan mengikuti hasil pengukuran dengan tanggal terbaru.</p>
                <p>• Data lama tetap tersimpan dan bisa dilihat kembali di halaman riwayat titik sumber air.</p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const activeStandards = @json($standards);
    const paramInputs = document.querySelectorAll('.param-input');
    const overallBadge = document.getElementById('previewOverallBadge');
    const overallNote = document.getElementById('previewOverallNote');

    const pillClasses = {
        'Layak': 'px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800',
        'Waspada': 'px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800',
        'Tidak Layak': 'px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800',
    };

    const overallClasses = {
        'Layak': 'px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800',
        'Waspada': 'px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800',
        'Tidak Layak': 'px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800',
    };

    function evaluateValue(val, std) {
        if (val >= std.min && val <= std.max) return 'Layak';
        if (val >= std.waspada_min && val <= std.waspada_max) return 'Waspada';
        return 'Tidak Layak';
    }

    function updatePreview() {
        const statuses = [];
        const bermasalah = [];

        paramInputs.forEach((input) => {
            const key = input.dataset.param;
            const std = activeStandards[key];
            const badge = document.getElementById('badge_' + key);
            if (!std || !badge) return;

            if (input.value === '' || isNaN(parseFloat(input.value))) {
                badge.className = 'hidden';
                badge.textContent = '';
                return;
            }

            const status = evaluateValue(parseFloat(input.value), std);
            badge.className = pillClasses[status];
            badge.textContent = status;
            statuses.push(status);

            if (status !== 'Layak') {
                bermasalah.push(std.label);
            }
        });

        if (statuses.length === 0) {
            overallBadge.className = 'px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600';
            overallBadge.textContent = 'Menunggu input';
            overallNote.textContent = 'Isi kelima parameter di samping untuk melihat perkiraan status sebelum disimpan.';
            return;
        }

        let overall = 'Layak';
        if (statuses.includes('Tidak Layak')) {
            overall = 'Tidak Layak';
        } else if (statuses.includes('Waspada')) {
            overall = 'Waspada';
        }

        overallBadge.className = overallClasses[overall];
        overallBadge.textContent = overall;

        if (statuses.length < 5) {
            overallNote.textContent = `Baru ${statuses.length} dari 5 parameter terisi. Lengkapi semua field untuk hasil akhir.`;
        } else if (bermasalah.length === 0) {
            overallNote.textContent = 'Seluruh parameter berada dalam rentang baku mutu layak.';
        } else {
            overallNote.textContent = `Parameter di luar rentang layak: ${bermasalah.join(', ')}.`;
        }
    }

    paramInputs.forEach((input) => input.addEventListener('input', updatePreview));
    updatePreview();
</script>
@endpush
@endsection
