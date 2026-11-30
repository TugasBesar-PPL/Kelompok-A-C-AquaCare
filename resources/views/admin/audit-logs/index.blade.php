@extends('layouts.app')

@section('title', 'Log Aktivitas Sistem - AquaCare Admin')
@section('breadcrumb-parent', 'ADMIN')
@section('breadcrumb-title', 'Log Aktivitas Sistem')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">

    {{-- Top Info Header --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-600 block mb-1">
                PBI-17: AUDIT TRAIL
            </span>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                Log Aktivitas Sistem
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Pantau dan telusuri jejak aktivitas penting yang terjadi di sistem AquaCare.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700">
                <i class="fa-solid fa-list-check text-cyan-600"></i>
                Total {{ $logs->total() }} Catatan
            </span>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" id="filter-form">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                {{-- Filter Tanggal Mulai --}}
                <div>
                    <label for="from" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Tanggal Mulai
                    </label>
                    <input type="date" name="from" id="from" value="{{ request('from') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs text-slate-800 bg-white">
                </div>

                {{-- Filter Tanggal Akhir --}}
                <div>
                    <label for="to" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Tanggal Akhir
                    </label>
                    <input type="date" name="to" id="to" value="{{ request('to') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs text-slate-800 bg-white">
                </div>

                {{-- Filter Pengguna --}}
                <div>
                    <label for="user_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Pengguna
                    </label>
                    <select name="user_id" id="user_id"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs text-slate-800 bg-white">
                        <option value="">Semua Pengguna</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->name }} ({{ ucfirst($user->role) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Filter Aksi --}}
                <div>
                    <label for="aksi" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Jenis Aksi
                    </label>
                    <select name="aksi" id="aksi"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs text-slate-800 bg-white">
                        <option value="">Semua Aksi</option>
                        @foreach ($aksiList as $aksi)
                            <option value="{{ $aksi }}" {{ request('aksi') === $aksi ? 'selected' : '' }}>
                                {{ ucfirst(str_replace('_', ' ', $aksi)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Filter Buttons --}}
            <div class="flex flex-wrap items-center gap-2 mt-4 pt-3 border-t border-slate-100">
                <button type="submit"
                        class="px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-filter"></i>
                    <span>Terapkan Filter</span>
                </button>

                <a href="{{ route('admin.audit-logs.index') }}"
                   class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-rotate-left"></i>
                    <span>Reset Filter</span>
                </a>

                @if (request()->hasAny(['from', 'to', 'user_id', 'aksi']))
                    <span class="text-xs text-cyan-600 font-semibold inline-flex items-center gap-1 ml-auto">
                        <i class="fa-solid fa-circle-dot"></i>
                        Filter aktif
                    </span>
                @endif
            </div>
        </form>
    </div>

    {{-- Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        @if ($logs->isEmpty())
            {{-- Empty State --}}
            <div class="flex flex-col items-center justify-center py-16 px-4">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mb-4 text-slate-400 text-2xl">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                @if (request()->hasAny(['from', 'to', 'user_id', 'aksi']))
                    <h3 class="text-sm font-bold text-slate-800 mb-1">Tidak ada hasil</h3>
                    <p class="text-xs text-slate-500 text-center max-w-sm">
                        Tidak ditemukan log aktivitas yang sesuai dengan filter yang diterapkan. Coba ubah kriteria filter Anda.
                    </p>
                @else
                    <h3 class="text-sm font-bold text-slate-800 mb-1">Belum ada aktivitas</h3>
                    <p class="text-xs text-slate-500 text-center max-w-sm">
                        Log aktivitas akan muncul di sini saat ada perubahan data penting dalam sistem.
                    </p>
                @endif
            </div>
        @else
            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/60 text-slate-600">
                            <th class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">Waktu</th>
                            <th class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">Pelaku</th>
                            <th class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">Aksi</th>
                            <th class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">Entitas</th>
                            <th class="text-xs font-bold uppercase tracking-wider px-5 py-3.5">ID Entitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($logs as $log)
                            @php
                                $waktuLog = $log->waktu ?? $log->created_at ?? now();
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                {{-- Waktu --}}
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="text-xs font-semibold text-slate-800">
                                        {{ $waktuLog->translatedFormat('d M Y') }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $waktuLog->format('H:i') }} WIB
                                    </div>
                                </td>

                                {{-- Pelaku --}}
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-lg bg-cyan-500/10 text-cyan-600 flex items-center justify-center text-xs font-bold shrink-0">
                                            {{ strtoupper(substr($log->user->name ?? '?', 0, 2)) }}
                                        </div>
                                        <div>
                                            <span class="text-xs font-semibold text-slate-800 block">
                                                {{ $log->user->name ?? 'Sistem' }}
                                            </span>
                                            @if($log->user)
                                                <span class="text-[10px] text-slate-400 capitalize">
                                                    {{ $log->user->role }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- Aksi (Semantic Badge) --}}
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @php
                                        $aksiLower = strtolower($log->aksi);
                                        $badgeStyle = 'bg-slate-100 text-slate-700 border-slate-200';

                                        if (str_contains($aksiLower, 'create') || str_contains($aksiLower, 'tambah')) {
                                            $badgeStyle = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                        } elseif (str_contains($aksiLower, 'update') || str_contains($aksiLower, 'ubah')) {
                                            $badgeStyle = 'bg-blue-50 text-blue-700 border-blue-200';
                                        } elseif (str_contains($aksiLower, 'delete') || str_contains($aksiLower, 'hapus')) {
                                            $badgeStyle = 'bg-rose-50 text-rose-700 border-rose-200';
                                        } elseif (str_contains($aksiLower, 'verify') || str_contains($aksiLower, 'verifikasi') || str_contains($aksiLower, 'terima')) {
                                            $badgeStyle = 'bg-cyan-50 text-cyan-700 border-cyan-200';
                                        } elseif (str_contains($aksiLower, 'reject') || str_contains($aksiLower, 'tolak')) {
                                            $badgeStyle = 'bg-amber-50 text-amber-700 border-amber-200';
                                        } elseif (str_contains($aksiLower, 'assign') || str_contains($aksiLower, 'tugas')) {
                                            $badgeStyle = 'bg-purple-50 text-purple-700 border-purple-200';
                                        } elseif (str_contains($aksiLower, 'status')) {
                                            $badgeStyle = 'bg-indigo-50 text-indigo-700 border-indigo-200';
                                        }
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold border {{ $badgeStyle }}">
                                        {{ ucfirst(str_replace('_', ' ', $log->aksi)) }}
                                    </span>
                                </td>

                                {{-- Entitas --}}
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="text-xs font-medium text-slate-700">
                                        {{ ucfirst(str_replace('_', ' ', $log->entitas)) }}
                                    </span>
                                </td>

                                {{-- ID Entitas --}}
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="text-xs font-bold font-mono text-slate-600 bg-slate-100 px-2 py-0.5 rounded-md">
                                        #{{ $log->entitas_id }}
                                    </span>
                                    @if(!empty($log->keterangan))
                                        <p class="text-[11px] text-slate-400 mt-1 max-w-xs truncate" title="{{ $log->keterangan }}">
                                            {{ $log->keterangan }}
                                        </p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($logs->hasPages())
                <div class="border-t border-slate-200/80 px-5 py-4">
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                        <p class="text-xs text-slate-500">
                            Menampilkan <span class="font-bold text-slate-700">{{ $logs->firstItem() }}</span>–<span class="font-bold text-slate-700">{{ $logs->lastItem() }}</span> dari <span class="font-bold text-slate-700">{{ $logs->total() }}</span> aktivitas
                        </p>
                        <div class="flex items-center gap-1">
                            {{-- Previous --}}
                            @if ($logs->onFirstPage())
                                <span class="px-3 py-1.5 text-xs text-slate-400 bg-slate-100 rounded-lg cursor-not-allowed">
                                    Sebelumnya
                                </span>
                            @else
                                <a href="{{ $logs->previousPageUrl() }}" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors">
                                    Sebelumnya
                                </a>
                            @endif

                            {{-- Page Numbers --}}
                            @foreach ($logs->getUrlRange(max(1, $logs->currentPage() - 2), min($logs->lastPage(), $logs->currentPage() + 2)) as $page => $url)
                                @if ($page == $logs->currentPage())
                                    <span class="px-3 py-1.5 text-xs font-bold text-white bg-cyan-600 rounded-lg shadow-xs">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $url }}" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach

                            {{-- Next --}}
                            @if ($logs->hasMorePages())
                                <a href="{{ $logs->nextPageUrl() }}" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors">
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
