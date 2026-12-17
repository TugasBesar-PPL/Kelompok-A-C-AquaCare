@extends('layouts.app')

@section('title', 'Penilaian Kepuasan Warga — AquaCare Admin')
@section('breadcrumb', 'Kepuasan Warga')

@section('content')
@php
    $rows = $summary['data'] ?? [];
    $paginator = $summary['paginator'];
    $jumlah = (int) ($summary['jumlah'] ?? 0);
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-600 block mb-1">
                PBI-15 · EVALUASI LAYANAN
            </span>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                Penilaian Kepuasan Warga
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Pantau rata-rata kepuasan, distribusi bintang, serta masukan warga terhadap penanganan laporan masalah air.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200/80">
                <i class="fa-solid fa-star text-amber-500"></i>
                <span>{{ number_format($jumlah) }} Penilaian</span>
            </span>
        </div>
    </div>

    {{-- Kartu Ringkasan & Distribusi Bintang --}}
    @include('admin.ratings.partials.summary-cards', ['summary' => $summary])

    {{-- Tabel Daftar Penilaian --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Daftar Penilaian Warga</h2>
                <p class="text-xs text-slate-500 mt-0.5">Diurutkan dari penilaian terbaru yang dikirim warga.</p>
            </div>
        </div>

        @if (count($rows) === 0)
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mb-4 text-slate-400 text-2xl">
                    <i class="fa-regular fa-star"></i>
                </div>
                <h3 class="text-sm font-bold text-slate-800 mb-1">Belum ada penilaian</h3>
                <p class="text-xs text-slate-500 max-w-sm">
                    Penilaian kepuasan warga akan tampil di sini setelah warga menilai laporan yang telah selesai ditangani.
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/60 text-slate-600">
                            <th class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">Waktu</th>
                            <th class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">Laporan</th>
                            <th class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">Pelapor</th>
                            <th class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">Rating</th>
                            <th class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">Komentar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            @php
                                $wargaName = $row['warga']['name'] ?? 'Warga';
                                $initials = strtoupper(mb_substr($wargaName, 0, 2));
                                $score = (int) ($row['rating'] ?? 0);
                                $scoreBadge = match (true) {
                                    $score >= 4 => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    $score === 3 => 'bg-amber-50 text-amber-800 border-amber-200',
                                    default => 'bg-rose-50 text-rose-700 border-rose-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors align-top">
                                {{-- Waktu --}}
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="text-xs font-semibold text-slate-800">
                                        {{ $row['created_at_date'] ?? '—' }}
                                    </div>
                                    @if (! empty($row['created_at_time']))
                                        <div class="text-[11px] text-slate-400">
                                            {{ $row['created_at_time'] }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Laporan --}}
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <a href="{{ route('reports.verification.show', $row['laporan_id']) }}"
                                       class="text-xs font-bold text-cyan-700 hover:underline">
                                        {{ $row['kode_laporan'] ?? '#' . $row['laporan_id'] }}
                                    </a>
                                    <div class="text-[11px] text-slate-600 mt-0.5">
                                        {{ $row['kategori_masalah'] ?? '—' }}
                                    </div>
                                    @if (! empty($row['wilayah']))
                                        <div class="text-[10px] text-slate-400">
                                            {{ $row['wilayah'] }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Pelapor --}}
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-lg bg-cyan-500/10 text-cyan-700 flex items-center justify-center text-[11px] font-bold shrink-0">
                                            {{ $initials }}
                                        </div>
                                        <span class="text-xs font-semibold text-slate-800">
                                            {{ $wargaName }}
                                        </span>
                                    </div>
                                </td>

                                {{-- Rating --}}
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="inline-flex items-center gap-0.5" aria-label="Rating {{ $score }} dari 5">
                                            @for ($star = 1; $star <= 5; $star++)
                                                <i class="fa-solid fa-star text-xs {{ $star <= $score ? 'text-amber-400' : 'text-slate-200' }}"></i>
                                            @endfor
                                        </div>
                                        <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-bold {{ $scoreBadge }}">
                                            {{ $score }}/5
                                        </span>
                                    </div>
                                </td>

                                {{-- Komentar --}}
                                <td class="px-5 py-3.5 max-w-md">
                                    @if (filled($row['komentar'] ?? null))
                                        <p class="text-xs leading-5 text-slate-700 whitespace-pre-line break-words">{{ $row['komentar'] }}</p>
                                    @else
                                        <span class="text-xs italic text-slate-400">Tanpa komentar</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($paginator->hasPages())
                <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/40">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-slate-500">
                            Menampilkan <span class="font-semibold text-slate-700">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-slate-700">{{ $paginator->lastItem() }}</span>
                            dari <span class="font-semibold text-slate-700">{{ $paginator->total() }}</span> penilaian
                        </p>

                        <div class="flex flex-wrap items-center gap-1.5">
                            @if ($paginator->onFirstPage())
                                <span class="px-3 py-1.5 text-xs text-slate-400 bg-slate-100 rounded-lg cursor-not-allowed">
                                    Sebelumnya
                                </span>
                            @else
                                <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors">
                                    Sebelumnya
                                </a>
                            @endif

                            @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span class="px-3 py-1.5 text-xs font-bold text-white bg-cyan-600 rounded-lg shadow-xs">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $url }}" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach

                            @if ($paginator->hasMorePages())
                                <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors">
                                    Berikutnya
                                </a>
                            @else
                                <span class="px-3 py-1.5 text-xs text-slate-400 bg-slate-100 rounded-lg cursor-not-allowed">
                                    Berikutnya
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </div>

</div>
@endsection
