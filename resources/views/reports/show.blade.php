@extends('layouts.app')

@if ($isResidentView ?? auth()->user()->role === 'warga')

    @section('title', 'Detail Laporan #' . $report->laporan_id . ' | AquaCare')
    @section('breadcrumb', 'Detail Laporan')

    @section('content')
    <div class="mx-auto max-w-6xl">
        <a href="{{ route('reports.index') }}"
           class="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-cyan-700 hover:underline">
            &larr; Kembali ke laporan saya
        </a>

        <section class="mb-6">
            <p class="text-xs font-bold uppercase tracking-widest text-cyan-600">
                Pelacakan Laporan
            </p>

            <h1 class="mt-2 text-2xl font-extrabold text-slate-900 md:text-3xl">
                Detail Laporan #{{ $report->laporan_id }}
            </h1>

            <p class="mt-3 text-sm leading-6 text-slate-600">
                Informasi laporan masalah air dan riwayat penanganannya.
            </p>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-8">
            <h2 class="mb-6 text-lg font-bold text-slate-900">
                Informasi Laporan
            </h2>

            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">ID Laporan</dt>
                    <dd class="text-sm font-semibold text-slate-800">#{{ $report->laporan_id }}</dd>
                </div>

<<<<<<< Updated upstream
                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Status Laporan</dt>
                    <dd>
                        <span class="inline-flex rounded-full bg-cyan-50 px-3 py-1 text-xs font-bold text-cyan-800">
                            {{ $report->status_laporan }}
                        </span>
                    </dd>
=======
                <div class="flex-1 h-1 mx-2 {{ in_array($report->status_laporan, ['Ditugaskan', 'Diproses', 'Selesai']) ? 'bg-cyan-600' : 'bg-slate-200' }}"></div>

                <!-- Step 2: Diverifikasi & Ditugaskan -->
                <div class="flex flex-col items-center">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs 
                        {{ in_array($report->status_laporan, ['Ditugaskan', 'Diproses', 'Selesai']) ? 'bg-cyan-600 text-white ring-4 ring-cyan-100' : ($report->status_laporan === 'Ditolak' ? 'bg-rose-600 text-white ring-4 ring-rose-100' : 'bg-slate-200 text-slate-500') }}">
                        @if($report->status_laporan === 'Ditolak')
                            <i class="fa-solid fa-xmark"></i>
                        @elseif(in_array($report->status_laporan, ['Ditugaskan', 'Diproses', 'Selesai']))
                            <i class="fa-solid fa-check"></i>
                        @else
                            2
                        @endif
                    </div>
                    <span class="text-xs font-bold text-slate-800 mt-1.5">Verifikasi Admin</span>
                    <span class="text-[10px] text-slate-500">{{ $report->status_laporan === 'Ditolak' ? 'Ditolak' : ($report->status_laporan === 'Menunggu' ? 'Menunggu' : 'Ditugaskan') }}</span>
>>>>>>> Stashed changes
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Kategori Masalah</dt>
                    <dd class="text-sm text-slate-800">{{ $report->kategori_masalah }}</dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Wilayah</dt>
                    <dd class="text-sm text-slate-800">{{ $report->wilayah }}</dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Latitude</dt>
                    <dd class="text-sm text-slate-800">{{ data_get($report->lokasi, 'latitude', '—') }}</dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Longitude</dt>
                    <dd class="text-sm text-slate-800">{{ data_get($report->lokasi, 'longitude', '—') }}</dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Alamat Kejadian</dt>
                    <dd class="text-sm leading-6 text-slate-800">{{ data_get($report->lokasi, 'alamat', '—') }}</dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Deskripsi Masalah</dt>
                    <dd class="whitespace-pre-line text-sm leading-6 text-slate-800">{{ $report->deskripsi }}</dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Tanggal Laporan</dt>
                    <dd class="text-sm text-slate-800">
                        {{ $report->tanggal_laporan->format('d/m/Y H:i') }}
                    </dd>
                </div>

                @if ($report->foto_laporan)
                <div class="sm:col-span-2">
                    <dt class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Foto Laporan</dt>
                    <dd>
                        <img
                            class="max-h-[420px] w-full max-w-xl rounded-xl border border-slate-200 bg-slate-50 object-contain"
                            src="{{ route('reports.photo', $report->laporan_id) }}"
                            alt="Foto laporan #{{ $report->laporan_id }}"
                            loading="lazy"
                        >
                    </dd>
                </div>
                @endif
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-8">
            <h2 class="mb-6 text-lg font-bold text-slate-900">Riwayat Penanganan</h2>

            @if (! $historyAvailable)
                <div class="rounded-xl border border-dashed border-slate-300 px-5 py-8 text-center">
                    <p class="text-sm text-slate-500">Riwayat penanganan belum tersedia.</p>
                </div>
            @elseif ($history->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-300 px-5 py-8 text-center">
                    <p class="text-sm text-slate-500">Laporan ini belum memiliki riwayat penanganan.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($history as $item)
                        <article class="rounded-xl border border-slate-200 p-5">
                            <h3 class="font-bold text-slate-800">{{ $item->status_penanganan }}</h3>

                            <p class="mt-1 text-xs text-slate-500">
                                {{ \Illuminate\Support\Carbon::parse($item->tanggal_pembaruan)->format('d/m/Y H:i') }}
                            </p>

<<<<<<< Updated upstream
                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">
                                {{ $item->catatan ?: 'Tidak ada catatan.' }}
                            </p>
=======
                <!-- Hasil Verifikasi & Penugasan -->
                <div class="space-y-3">
                    <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">Hasil Verifikasi Admin</h3>
                    
                    @if($report->adminVerifikator || $report->status_laporan !== 'Menunggu')
                        <div class="bg-cyan-50/50 rounded-xl p-4 border border-cyan-200 space-y-3">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <span class="text-slate-500 block">Admin Verifikator:</span>
                                    <span class="font-bold text-cyan-900">{{ $report->adminVerifikator->name ?? 'Fathir Aulia Helmi (Admin)' }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block">Waktu Verifikasi / Penugasan:</span>
                                    <span class="font-semibold text-slate-700">
                                        {{ $report->tanggal_ditugaskan ? $report->tanggal_ditugaskan->translatedFormat('d M Y, H:i') . ' WIB' : ($report->updated_at ? $report->updated_at->translatedFormat('d M Y, H:i') . ' WIB' : '-') }}
                                    </span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block">Petugas Ditugaskan:</span>
                                    <span class="font-bold text-slate-800">
                                        {{ $report->petugas ? $report->petugas->name . ' (' . ($report->petugas->phone ?? 'Petugas') . ')' : '-' }}
                                    </span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block">Prioritas Penanganan:</span>
                                    <span class="font-bold text-slate-800">{{ $report->prioritas ?? '-' }}</span>
                                </div>
                            </div>
>>>>>>> Stashed changes

                            @if ($item->foto_bukti)
                                <img
                                    class="mt-4 max-h-[420px] w-full max-w-xl rounded-xl border border-slate-200 bg-slate-50 object-contain"
                                    src="{{ route('reports.history-photo', [
                                        'id' => $report->laporan_id,
                                        'penangananId' => $item->penanganan_id
                                    ]) }}"
                                    alt="Foto bukti riwayat {{ $item->status_penanganan }}"
                                    loading="lazy"
                                >
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
    @endsection

@else

    @section('title', 'Detail Verifikasi Laporan | AquaCare')
    @section('breadcrumb', 'Detail Verifikasi Laporan')

    @section('content')
    <div class="mx-auto max-w-6xl">

        <a href="{{ route('reports.verification') }}"
           class="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-cyan-700 hover:underline">
            &larr; Kembali ke daftar verifikasi
        </a>

        <section class="mb-6">
            <p class="text-xs font-bold uppercase tracking-widest text-cyan-600">
                PBI-07 · Verifikasi Laporan
            </p>

            <h1 class="mt-2 text-2xl font-extrabold text-slate-900 md:text-3xl">
                Detail Laporan {{ $report->kode_laporan ?? '#' . $report->laporan_id }}
            </h1>

            <p class="mt-3 text-sm leading-6 text-slate-600">
                Informasi lengkap laporan warga untuk proses verifikasi dan penanganan.
            </p>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-8">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-slate-900">Informasi Laporan</h2>

                <span class="rounded-full bg-cyan-50 px-3 py-1 text-xs font-bold text-cyan-800">
                    {{ $report->status_laporan }}
                </span>
            </div>

            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Kode Laporan</dt>
                    <dd class="text-sm font-semibold text-slate-800">
                        {{ $report->kode_laporan ?? '#' . $report->laporan_id }}
                    </dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Kategori Masalah</dt>
                    <dd class="text-sm text-slate-800">{{ $report->kategori_masalah ?? '—' }}</dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Tanggal Laporan</dt>
                    <dd class="text-sm text-slate-800">
                        {{ $report->tanggal_laporan ? \Illuminate\Support\Carbon::parse($report->tanggal_laporan)->format('d/m/Y H:i') : '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Wilayah</dt>
                    <dd class="text-sm text-slate-800">{{ $report->wilayah ?? '—' }}</dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Lokasi Kejadian</dt>
                    <dd class="text-sm leading-6 text-slate-800">
                        {{ data_get($report->lokasi, 'alamat') ?? (is_string($report->lokasi) ? $report->lokasi : '—') }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Deskripsi Masalah</dt>
                    <dd class="whitespace-pre-line text-sm leading-6 text-slate-800">
                        {{ $report->deskripsi ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Prioritas</dt>
                    <dd class="text-sm font-semibold text-slate-800">
                        {{ $report->prioritas ?? 'Belum ditentukan' }}
                    </dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Titik Sumber Air</dt>
                    <dd class="text-sm text-slate-800">
                        {{ $report->titikAir->nama ?? 'Belum terhubung' }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-8">
            <h2 class="mb-6 text-lg font-bold text-slate-900">Informasi Pelapor</h2>

            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Nama Pelapor</dt>
                    <dd class="text-sm text-slate-800">{{ $report->pelapor->name ?? '—' }}</dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Email</dt>
                    <dd class="text-sm text-slate-800">{{ $report->pelapor->email ?? '—' }}</dd>
                </div>
            </dl>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-8">
            <h2 class="mb-6 text-lg font-bold text-slate-900">Informasi Verifikasi dan Penugasan</h2>

            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Admin Verifikator</dt>
                    <dd class="text-sm text-slate-800">{{ $report->adminVerifikator->name ?? 'Belum diverifikasi' }}</dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Petugas Lapangan</dt>
                    <dd class="text-sm text-slate-800">{{ $report->petugas->name ?? 'Belum ditugaskan' }}</dd>
                </div>

                <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Tanggal Ditugaskan</dt>
                    <dd class="text-sm text-slate-800">
                        {{ $report->tanggal_ditugaskan ? \Illuminate\Support\Carbon::parse($report->tanggal_ditugaskan)->format('d/m/Y H:i') : '—' }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">Catatan Verifikasi</dt>
                    <dd class="whitespace-pre-line text-sm leading-6 text-slate-800">
                        {{ $report->catatan_verifikasi ?: 'Belum ada catatan verifikasi.' }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-8">
            <h2 class="mb-6 text-lg font-bold text-slate-900">Riwayat Penanganan</h2>

            @forelse ($report->riwayatPenanganan ?? [] as $item)
                <article class="mb-4 rounded-xl border border-slate-200 p-5 last:mb-0">
                    <h3 class="font-bold text-slate-800">
                        {{ $item->status_penanganan ?? 'Pembaruan Status' }}
                    </h3>

                    <p class="mt-1 text-xs text-slate-500">
                        {{ $item->tanggal_pembaruan ? \Illuminate\Support\Carbon::parse($item->tanggal_pembaruan)->format('d/m/Y H:i') : '—' }}
                    </p>

                    <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">
                        {{ $item->catatan ?: 'Tidak ada catatan.' }}
                    </p>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 px-5 py-8 text-center">
                    <p class="text-sm text-slate-500">Belum ada riwayat penanganan untuk laporan ini.</p>
                </div>
            @endforelse
        </section>

    </div>
    @endsection

@endif
