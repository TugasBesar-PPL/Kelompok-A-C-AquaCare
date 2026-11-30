@extends('layouts.app')

@section('title', 'AquaCare - Log Aktivitas Sistem')
@section('breadcrumb', 'Log Aktivitas')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Log Aktivitas Sistem (Audit Trail)</h1>
            <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                Riwayat catatan audit seluruh tindakan sistem, verifikasi laporan, dan perubahan data oleh administrator dan petugas.
            </p>
        </div>
        <div class="text-xs font-semibold text-slate-500 bg-slate-100 px-3 py-1.5 rounded-lg border border-slate-200">
            Total Log: <span class="font-bold text-slate-800">{{ $logs->total() }}</span>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5">Aksi</th>
                        <th class="px-5 py-3.5">Entitas</th>
                        <th class="px-5 py-3.5">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-5 py-3.5 whitespace-nowrap text-slate-500 font-mono text-[11px]">
                            {{ $log->waktu ? $log->waktu->translatedFormat('d M Y, H:i:s') : $log->created_at->translatedFormat('d M Y, H:i:s') }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap font-bold text-slate-800">
                            {{ $log->user->name ?? 'Sistem' }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-cyan-100 text-cyan-800">
                                {{ $log->aksi }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap font-mono text-slate-600">
                            {{ $log->entitas }} #{{ $log->entitas_id }}
                        </td>
                        <td class="px-5 py-3.5 text-slate-600 max-w-md">
                            {{ $log->keterangan ?? '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-400">
                            Belum ada riwayat log aktivitas yang tercatat.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $logs->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
<<<<<<< Updated upstream

=======
>>>>>>> Stashed changes
