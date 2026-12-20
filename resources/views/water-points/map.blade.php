@extends('layouts.app')

@section('title', 'AquaCare - Peta Sebaran Titik Air')
@section('breadcrumb', 'Peta Sebaran Titik Air')

@section('content')
<div class="space-y-6">

    <!-- Header & Filter Bar -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Peta Sebaran Titik Air</h1>
            <p class="text-xs text-slate-500 mt-1">
                Visualisasi lokasi titik sumber air dengan indikator warna sesuai status kelayakan terkini.
            </p>
        </div>

        <form method="GET" action="{{ route('water-points.map') }}" class="flex flex-wrap items-center gap-2.5">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama / alamat..."
                       class="pl-8 pr-3 py-2 text-xs border border-slate-300 rounded-lg bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500">
            </div>

            <select name="status" aria-label="Filter status kelayakan" class="text-xs border border-slate-300 rounded-lg px-3 py-2 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                <option value="">Semua Status</option>
                <option value="Layak" {{ ($filters['status'] ?? '') == 'Layak' ? 'selected' : '' }}>Layak</option>
                <option value="Waspada" {{ ($filters['status'] ?? '') == 'Waspada' ? 'selected' : '' }}>Waspada</option>
                <option value="Tidak Layak" {{ ($filters['status'] ?? '') == 'Tidak Layak' ? 'selected' : '' }}>Tidak Layak</option>
                <option value="Belum Diuji" {{ ($filters['status'] ?? '') == 'Belum Diuji' ? 'selected' : '' }}>Belum Diuji</option>
            </select>

            <select name="wilayah" aria-label="Filter wilayah" class="text-xs border border-slate-300 rounded-lg px-3 py-2 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                <option value="">Semua Wilayah</option>
                @foreach($daftarWilayah as $wil)
                    <option value="{{ $wil }}" {{ ($filters['wilayah'] ?? '') == $wil ? 'selected' : '' }}>{{ $wil }}</option>
                @endforeach
            </select>

            <button type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold rounded-lg shadow-xs transition">
                <i class="fa-solid fa-filter text-[11px]"></i> Terapkan Filter
            </button>

            <a href="{{ route('water-points.map') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium rounded-lg transition">
                Reset
            </a>
        </form>
    </div>

    <!-- Map & Legend Container -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <!-- Legend Bar -->
        @php
            $statusCounts = [
                'Layak' => $points->where('status_terkini', 'Layak')->count(),
                'Waspada' => $points->where('status_terkini', 'Waspada')->count(),
                'Tidak Layak' => $points->where('status_terkini', 'Tidak Layak')->count(),
                'Belum Diuji' => $points->filter(fn ($p) => empty($p->status_terkini) || $p->status_terkini === 'Belum Diuji')->count(),
            ];
        @endphp
        <div class="bg-slate-50 px-5 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between text-xs text-slate-600 gap-3">
            <div class="flex flex-wrap items-center gap-4">
                <span class="font-semibold text-slate-700">Legenda Status:</span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-emerald-500 inline-block ring-2 ring-emerald-200"></span> Layak <span class="font-semibold text-slate-800">({{ $statusCounts['Layak'] }})</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-amber-500 inline-block ring-2 ring-amber-200"></span> Waspada <span class="font-semibold text-slate-800">({{ $statusCounts['Waspada'] }})</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-rose-500 inline-block ring-2 ring-rose-200"></span> Tidak Layak <span class="font-semibold text-slate-800">({{ $statusCounts['Tidak Layak'] }})</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-slate-400 inline-block ring-2 ring-slate-200"></span> Belum Diuji <span class="font-semibold text-slate-800">({{ $statusCounts['Belum Diuji'] }})</span>
                </span>
            </div>
            <div class="text-xs text-slate-500">
                Titik ditampilkan: <span class="font-bold text-slate-800">{{ count($points) }}</span>
            </div>
        </div>

        @if($points->isEmpty())
            <div class="p-12 text-center space-y-2">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-lg">
                    <i class="fa-solid fa-map-location-dot"></i>
                </div>
                <p class="text-sm font-semibold text-slate-700">Tidak ada titik sumber air yang sesuai dengan filter.</p>
                <p class="text-xs text-slate-500">Silakan ubah pilihan status atau wilayah, atau klik Reset untuk melihat semua titik.</p>
            </div>
        @else
            <div id="map" class="w-full h-[560px] z-10"></div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
@if($points->isNotEmpty())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const waterPoints = @json($points);

        const defaultLat = waterPoints[0].latitude || -6.9745210;
        const defaultLng = waterPoints[0].longitude || 107.6301240;

        const map = L.map('map').setView([defaultLat, defaultLng], 14);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        function getColorByStatus(status) {
            switch ((status || '').toLowerCase()) {
                case 'layak': return '#10B981';
                case 'waspada': return '#F59E0B';
                case 'tidak layak': return '#EF4444';
                default: return '#94A3B8';
            }
        }

        function formatDate(dateStr) {
            if (!dateStr) return 'Belum pernah diuji';
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return dateStr;
            return d.toLocaleDateString('id-ID', {
                day: '2-digit', month: 'short', year: 'numeric',
                hour: '2-digit', minute: '2-digit'
            });
        }

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        const markers = [];

        waterPoints.forEach(point => {
            const color = getColorByStatus(point.status_terkini);

            const marker = L.circleMarker([point.latitude, point.longitude], {
                radius: 10,
                fillColor: color,
                color: '#FFFFFF',
                weight: 3,
                opacity: 1,
                fillOpacity: 0.95
            }).addTo(map);

            const popupContent = `
                <div class="p-1.5 text-slate-800 text-xs leading-relaxed min-w-[210px] max-w-[250px]">
                    <div class="font-bold text-sm text-slate-900 mb-0.5">${escapeHtml(point.nama)}</div>
                    <div class="text-[11px] text-slate-500 mb-2">${escapeHtml(point.jenis)} &bull; ${escapeHtml(point.wilayah)}</div>
                    <div class="text-[11px] text-slate-600 mb-2.5">
                        <i class="fa-solid fa-location-dot text-slate-400 mr-1"></i>${escapeHtml(point.alamat)}
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                        <span class="text-[11px] text-slate-500">Status:</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white" style="background-color: ${color}">
                            ${escapeHtml(point.status_terkini || 'Belum Diuji')}
                        </span>
                    </div>
                    <div class="mt-1.5 text-[10px] text-slate-400">
                        Uji Terakhir: ${escapeHtml(formatDate(point.pengukuran_terakhir))}
                    </div>
                    <div class="mt-2.5 pt-2 border-t border-slate-100">
                        <a href="/monitoring/titik/${point.titik_air_id}"
                           class="inline-flex items-center gap-1 text-[11px] font-semibold text-cyan-600 hover:text-cyan-700">
                            Lihat Detail Monitoring <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>
            `;

            marker.bindPopup(popupContent, { className: 'custom-popup' });
            markers.push(marker);
        });

        if (markers.length > 0) {
            const group = new L.featureGroup(markers);
            map.fitBounds(group.getBounds().pad(0.15));
        }
    });
</script>
@endif
@endpush
