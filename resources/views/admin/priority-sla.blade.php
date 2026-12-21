@extends('layouts.app')

@section('title', 'AquaCare - Prioritas dan Pencarian Laporan')
@section('breadcrumb', 'Prioritas dan Pencarian Laporan')

@section('content')
<div class="space-y-4">

    @if(session('success'))
    <div id="sla-flash-toast" class="flex items-center justify-between gap-3 px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    @if($errors->any())
    <div class="flex items-center justify-between gap-3 px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            <span class="font-medium">{{ $errors->first() }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    <!-- Header -->
    <div class="bg-white px-5 py-4 rounded-lg border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-semibold text-slate-900 tracking-tight">Prioritas dan Pencarian Laporan</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Kelola prioritas penanganan, pantau batas waktu SLA, jalankan eskalasi otomatis, dan gabungkan laporan duplikat.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" onclick="openSlaRulesModal()"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition-colors">
                <i class="fa-solid fa-sliders text-slate-500"></i>
                <span>Atur SLA</span>
            </button>

            <form method="POST" action="{{ route('reports.priority-sla.escalate') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-medium transition-colors">
                    <i class="fa-solid fa-bolt"></i>
                    <span>Jalankan Eskalasi Otomatis</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Terlambat</span>
                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            </div>
            <p class="text-2xl font-bold text-rose-700 mt-1 tabular-nums">{{ $summary['terlambat'] }}</p>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Mendekati Tenggat</span>
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
            </div>
            <p class="text-2xl font-bold text-amber-700 mt-1 tabular-nums">{{ $summary['mendekati'] }}</p>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Aman</span>
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            </div>
            <p class="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{{ $summary['aman'] }}</p>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Potensi Duplikat</span>
                <span class="w-2 h-2 rounded-full bg-blue-500"></span>
            </div>
            <p class="text-2xl font-bold text-blue-700 mt-1 tabular-nums">{{ $summary['duplikat_groups'] }}</p>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="bg-white p-3.5 rounded-lg border border-slate-200 space-y-3">
        <div class="flex items-center gap-2 border-b border-slate-100 pb-2">
            <a href="{{ route('reports.priority-sla', ['tab' => 'sla']) }}"
               class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors {{ $activeTab === 'sla' ? 'bg-cyan-50 text-cyan-700 border border-cyan-200 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                Daftar Prioritas &amp; SLA
            </a>
            <a href="{{ route('reports.priority-sla', ['tab' => 'duplicates']) }}"
               class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors inline-flex items-center gap-1.5 {{ $activeTab === 'duplicates' ? 'bg-cyan-50 text-cyan-700 border border-cyan-200 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                <span>Deteksi Duplikat</span>
                <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 text-[10px] font-semibold tabular-nums">{{ $summary['duplikat_groups'] }}</span>
            </a>
        </div>

        @if($activeTab === 'sla')
        <!-- Filter Bar -->
        <form method="GET" action="{{ route('reports.priority-sla') }}" class="flex flex-wrap lg:flex-nowrap items-center gap-2">
            <input type="hidden" name="tab" value="sla">
            <div class="relative flex-1 min-w-[200px]">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari ID, kategori, lokasi, pelapor..."
                       class="w-full pl-8 pr-3 py-1.5 text-xs rounded-md border border-slate-200 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500/30">
            </div>

            <select name="status_sla" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs rounded-md border border-slate-200 bg-white text-slate-700">
                <option value="all">Semua Status SLA</option>
                <option value="terlambat" {{ $filters['status_sla'] === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                <option value="mendekati" {{ $filters['status_sla'] === 'mendekati' ? 'selected' : '' }}>Mendekati</option>
                <option value="aman" {{ $filters['status_sla'] === 'aman' ? 'selected' : '' }}>Aman</option>
            </select>

            <select name="prioritas" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs rounded-md border border-slate-200 bg-white text-slate-700">
                <option value="all">Semua Prioritas</option>
                @foreach(['Tinggi', 'Sedang', 'Rendah'] as $prio)
                    <option value="{{ $prio }}" {{ strtolower($filters['prioritas']) === strtolower($prio) ? 'selected' : '' }}>{{ $prio }}</option>
                @endforeach
            </select>

            <select name="kategori" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs rounded-md border border-slate-200 bg-white text-slate-700">
                <option value="all">Semua Kategori</option>
                @foreach(['Air keruh', 'Air berbau', 'Aliran mati', 'Pipa bocor', 'Lainnya'] as $kat)
                    <option value="{{ $kat }}" {{ $filters['kategori'] === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                @endforeach
            </select>

            <select name="wilayah" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs rounded-md border border-slate-200 bg-white text-slate-700">
                <option value="all">Semua Wilayah</option>
                @foreach($wilayahList as $wil)
                    <option value="{{ $wil }}" {{ $filters['wilayah'] === $wil ? 'selected' : '' }}>{{ $wil }}</option>
                @endforeach
            </select>

            @if($filters['q'] !== '' || $filters['status_sla'] !== 'all' || $filters['prioritas'] !== 'all' || $filters['kategori'] !== 'all' || $filters['wilayah'] !== 'all')
                <a href="{{ route('reports.priority-sla') }}" class="px-2.5 py-1.5 text-xs font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-md whitespace-nowrap">
                    Reset Filter
                </a>
            @endif
        </form>
        @endif
    </div>

    @if($activeTab === 'sla')
    <!-- Table Daftar Prioritas & SLA -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 uppercase font-semibold text-[11px] tracking-wide">
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Pelapor &amp; Wilayah</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Prioritas</th>
                        <th class="px-4 py-3">Batas Waktu SLA</th>
                        <th class="px-4 py-3">Status SLA</th>
                        <th class="px-4 py-3 text-center">Skor Urgensi</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reports as $lap)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-4 py-3 font-mono font-semibold text-slate-800 whitespace-nowrap tabular-nums">
                            {{ $lap->kode_laporan }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="block font-medium text-slate-800">{{ $lap->pelapor->name ?? 'Warga' }}</span>
                            <span class="text-[11px] text-slate-500">{{ $lap->wilayah }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-800">{{ $lap->kategori_masalah }}</span>
                            @if($lap->duplicates_count > 0)
                                <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-semibold tabular-nums">
                                    +{{ $lap->duplicates_count }} laporan warga serupa
                                </span>
                            @endif
                            @if($lap->alasan_eskalasi)
                                <span class="block text-[10px] text-rose-600 mt-0.5">{{ $lap->alasan_eskalasi }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium border
                                {{ $lap->prioritas === 'Tinggi' ? 'bg-rose-50 text-rose-700 border-rose-200' : ($lap->prioritas === 'Sedang' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $lap->prioritas === 'Tinggi' ? 'bg-rose-500' : ($lap->prioritas === 'Sedang' ? 'bg-amber-500' : 'bg-slate-400') }}"></span>
                                {{ $lap->prioritas ?? 'Sedang' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap tabular-nums text-slate-600">
                            @if($lap->batas_waktu_sla)
                                <span class="block font-medium text-slate-800">{{ $lap->batas_waktu_sla->format('d M Y H:i') }}</span>
                                <span class="text-[10px] text-slate-400">{{ $lap->batas_waktu_sla->locale('id')->diffForHumans() }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if($lap->status_sla === 'terlambat')
                                <span class="inline-flex items-center px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-semibold">Terlambat</span>
                            @elseif($lap->status_sla === 'mendekati')
                                <span class="inline-flex items-center px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-semibold">Mendekati</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-semibold">Aman</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center tabular-nums">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-semibold">{{ $lap->skor_urgensi }}</span>
                        </td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <button type="button"
                                    onclick="openPriorityModal({{ $lap->laporan_id }}, '{{ $lap->kode_laporan }}', '{{ $lap->prioritas ?? 'Sedang' }}')"
                                    class="px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50 text-slate-700 font-medium text-xs transition-colors">
                                Ubah Prioritas
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                            Tidak ada laporan aktif yang sesuai dengan filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($reports->hasPages())
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
            {{ $reports->links() }}
        </div>
        @endif
    </div>
    @else
    <!-- Tab Deteksi Duplikat -->
    <div class="space-y-4">
        @forelse($duplicateGroups as $group)
        @php
            $first = $group->first();
        @endphp
        <div class="bg-white rounded-lg border border-slate-200 p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                <div>
                    <span class="text-xs font-semibold text-slate-900">{{ $first->kategori_masalah }} — {{ $first->wilayah }}</span>
                    <span class="ml-2 px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-[11px] font-medium tabular-nums">{{ $group->count() }} laporan serupa</span>
                </div>
            </div>

            <form method="POST" action="{{ route('reports.priority-sla.merge') }}" class="space-y-3">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-slate-500 border-b border-slate-100 text-[11px]">
                                <th class="py-2 pr-3">Laporan Induk</th>
                                <th class="py-2 pr-3">Gabungkan</th>
                                <th class="py-2 pr-3">Kode</th>
                                <th class="py-2 pr-3">Pelapor</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($group as $idx => $item)
                            <tr>
                                <td class="py-2 pr-3">
                                    <input type="radio" name="parent_laporan_id" value="{{ $item->laporan_id }}" {{ $idx === 0 ? 'checked' : '' }} class="text-cyan-600">
                                </td>
                                <td class="py-2 pr-3">
                                    <input type="checkbox" name="duplicate_ids[]" value="{{ $item->laporan_id }}" {{ $idx > 0 ? 'checked' : '' }} class="rounded text-cyan-600">
                                </td>
                                <td class="py-2 pr-3 font-mono font-semibold text-slate-800">{{ $item->kode_laporan }}</td>
                                <td class="py-2 pr-3 text-slate-700">{{ $item->pelapor->name ?? 'Warga' }}</td>
                                <td class="py-2 pr-3 text-slate-600">{{ $item->status_laporan }}</td>
                                <td class="py-2 text-slate-600 truncate max-w-xs">{{ $item->deskripsi }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-3 py-1.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-medium transition-colors">
                        Gabungkan Duplikat ke Induk
                    </button>
                </div>
            </form>
        </div>
        @empty
        <div class="bg-white rounded-lg border border-slate-200 p-10 text-center text-xs text-slate-500">
            Tidak ditemukan kelompok laporan yang berpotensi duplikat saat ini.
        </div>
        @endforelse
    </div>
    @endif

</div>

<!-- Modal Atur SLA -->
<div id="slaRulesModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-lg w-full border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-900">Pengaturan Aturan SLA</h3>
            <button type="button" onclick="closeSlaRulesModal()" class="text-slate-400 hover:text-slate-700">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-5 space-y-4">
            @foreach(['tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah'] as $key => $label)
            @php $rule = $rules->get($key); @endphp
            <form method="POST" action="{{ route('reports.priority-sla.rules.update', $key) }}" class="flex items-end gap-3 border-b border-slate-100 pb-3 last:border-b-0 last:pb-0">
                @csrf
                @method('PUT')
                <div class="w-24">
                    <span class="text-xs font-semibold text-slate-800">{{ $label }}</span>
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] text-slate-500 mb-1">Durasi (Jam)</label>
                    <input type="number" name="durasi_jam" min="1" max="720" value="{{ $rule->durasi_jam ?? 24 }}" required
                           class="w-full px-2.5 py-1.5 text-xs rounded border border-slate-200">
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] text-slate-500 mb-1">Peringatan (%)</label>
                    <input type="number" name="persentase_peringatan" min="10" max="99" value="{{ $rule->persentase_peringatan ?? 80 }}" required
                           class="w-full px-2.5 py-1.5 text-xs rounded border border-slate-200">
                </div>
                <button type="submit" class="px-3 py-1.5 rounded bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-medium">
                    Simpan
                </button>
            </form>
            @endforeach
        </div>
    </div>
</div>

<!-- Modal Ubah Prioritas -->
<div id="priorityModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-md w-full border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-900">Ubah Prioritas <span id="priorityModalCode" class="font-mono text-cyan-700"></span></h3>
            <button type="button" onclick="closePriorityModal()" class="text-slate-400 hover:text-slate-700">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="priorityModalForm" method="POST" action="" class="p-5 space-y-3">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Prioritas Baru</label>
                <select name="prioritas" id="priorityModalSelect" class="w-full px-3 py-2 text-xs rounded-md border border-slate-200">
                    <option value="Tinggi">Tinggi</option>
                    <option value="Sedang">Sedang</option>
                    <option value="Rendah">Rendah</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Alasan Perubahan <span class="text-rose-500">*</span></label>
                <textarea name="alasan" rows="3" required minlength="5" placeholder="Jelaskan alasan perubahan prioritas..."
                          class="w-full px-3 py-2 text-xs rounded-md border border-slate-200"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closePriorityModal()" class="px-3 py-1.5 rounded-md border border-slate-200 text-xs font-medium text-slate-600">Batal</button>
                <button type="submit" class="px-3 py-1.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-medium">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openSlaRulesModal() {
        document.getElementById('slaRulesModal').classList.remove('hidden');
    }
    function closeSlaRulesModal() {
        document.getElementById('slaRulesModal').classList.add('hidden');
    }
    function openPriorityModal(id, code, currentPriority) {
        document.getElementById('priorityModalCode').innerText = code;
        document.getElementById('priorityModalSelect').value = currentPriority || 'Sedang';
        document.getElementById('priorityModalForm').action = `/reports/priority-sla/${id}/priority`;
        document.getElementById('priorityModal').classList.remove('hidden');
    }
    function closePriorityModal() {
        document.getElementById('priorityModal').classList.add('hidden');
    }
</script>
@endsection
