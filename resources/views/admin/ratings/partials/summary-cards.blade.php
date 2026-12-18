@php
    $rataRata = (float) ($summary['rata_rata'] ?? 0);
    $jumlah = (int) ($summary['jumlah'] ?? 0);
    $distribusi = $summary['distribusi'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    $filters = $summary['filters'] ?? ['from' => null, 'to' => null];

    if ($filters['from'] && $filters['to']) {
        $periodeLabel = \Carbon\Carbon::parse($filters['from'])->locale('id')->translatedFormat('d M Y')
            . ' – '
            . \Carbon\Carbon::parse($filters['to'])->locale('id')->translatedFormat('d M Y');
    } elseif ($filters['from']) {
        $periodeLabel = 'Mulai ' . \Carbon\Carbon::parse($filters['from'])->locale('id')->translatedFormat('d M Y');
    } elseif ($filters['to']) {
        $periodeLabel = 'Sampai ' . \Carbon\Carbon::parse($filters['to'])->locale('id')->translatedFormat('d M Y');
    } else {
        $periodeLabel = 'Semua Periode';
    }

    if ($jumlah === 0) {
        $predikat = 'Belum ada penilaian';
        $predikatClass = 'bg-slate-100 text-slate-600 border-slate-200';
    } elseif ($rataRata >= 4.5) {
        $predikat = 'Sangat Puas';
        $predikatClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
    } elseif ($rataRata >= 3.5) {
        $predikat = 'Puas';
        $predikatClass = 'bg-cyan-50 text-cyan-700 border-cyan-200';
    } elseif ($rataRata >= 2.5) {
        $predikat = 'Cukup Puas';
        $predikatClass = 'bg-amber-50 text-amber-800 border-amber-200';
    } else {
        $predikat = 'Perlu Perbaikan';
        $predikatClass = 'bg-rose-50 text-rose-700 border-rose-200';
    }

    $satisfiedCount = (int) ($distribusi[5] ?? 0) + (int) ($distribusi[4] ?? 0);
    $satisfiedPct = $jumlah > 0 ? round(($satisfiedCount / $jumlah) * 100) : 0;
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    {{-- Kartu Rata-Rata Rating --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col justify-between gap-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    Rata-Rata Kepuasan
                </p>
                <div class="mt-2 flex items-baseline gap-1.5">
                    <span class="text-3xl font-extrabold text-slate-900 tracking-tight" data-summary-average>
                        {{ number_format($rataRata, 2) }}
                    </span>
                    <span class="text-sm font-semibold text-slate-400">/ 5.00</span>
                </div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-500 border border-amber-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-star text-base"></i>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
            <div class="inline-flex items-center gap-1" aria-label="Rata-rata {{ number_format($rataRata, 2) }} dari 5 bintang">
                @for ($star = 1; $star <= 5; $star++)
                    @if ($rataRata >= $star)
                        <i class="fa-solid fa-star text-sm text-amber-400"></i>
                    @elseif ($rataRata >= ($star - 0.5))
                        <i class="fa-solid fa-star-half-stroke text-sm text-amber-400"></i>
                    @else
                        <i class="fa-regular fa-star text-sm text-slate-300"></i>
                    @endif
                @endfor
            </div>

            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $predikatClass }}">
                {{ $predikat }}
            </span>
        </div>
    </div>

    {{-- Kartu Total Penilaian --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col justify-between gap-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    Total Penilaian Masuk
                </p>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold text-slate-900 tracking-tight" data-summary-count>
                        {{ number_format($jumlah) }}
                    </span>
                    <span class="text-xs font-semibold text-slate-500">ulasan warga</span>
                </div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-comments text-base"></i>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100 text-xs">
            <span class="inline-flex items-center gap-1.5 text-slate-600 font-medium">
                <i class="fa-regular fa-calendar text-slate-400"></i>
                {{ $periodeLabel }}
            </span>

            @if ($jumlah > 0)
                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                    {{ $satisfiedPct }}% positif (★ 4–5)
                </span>
            @endif
        </div>
    </div>

    {{-- Kartu Distribusi Bintang --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <div class="flex items-center justify-between gap-2 mb-3">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                Distribusi Bintang (5–1)
            </p>
            <i class="fa-solid fa-chart-bar text-slate-400 text-xs"></i>
        </div>

        <div class="space-y-2">
            @for ($star = 5; $star >= 1; $star--)
                @php
                    $starCount = (int) ($distribusi[$star] ?? 0);
                    $starPct = $jumlah > 0 ? round(($starCount / $jumlah) * 100) : 0;
                @endphp
                <div class="flex items-center gap-2.5 text-xs">
                    <span class="w-9 inline-flex items-center justify-end gap-1 font-bold text-slate-700 shrink-0">
                        {{ $star }}
                        <i class="fa-solid fa-star text-[10px] text-amber-400"></i>
                    </span>

                    <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden" role="progressbar" aria-valuenow="{{ $starPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Bintang {{ $star }}: {{ $starCount }} penilaian">
                        <div class="h-full rounded-full bg-amber-400 transition-all duration-300" style="width: {{ $starPct }}%"></div>
                    </div>

                    <span class="w-16 text-right text-[11px] font-semibold text-slate-600 tabular-nums shrink-0">
                        {{ $starCount }} <span class="text-slate-400">({{ $starPct }}%)</span>
                    </span>
                </div>
            @endfor
        </div>
    </div>
</div>
