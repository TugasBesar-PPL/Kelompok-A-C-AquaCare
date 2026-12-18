@extends('layouts.app')

@section('title', 'Notifikasi Peringatan Air - AquaCare Admin')
@section('breadcrumb', 'Notifikasi Peringatan')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">

    <!-- Header Banner -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-rose-600 block mb-1">
                PERINGATAN KUALITAS AIR (PBI-11)
            </span>
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">
                Notifikasi Air Tidak Layak
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Peringatan otomatis ketika hasil pengukuran kualitas air pada titik sumber air berstatus <strong>Tidak Layak</strong>.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold {{ $unreadCount > 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                <span class="w-2 h-2 rounded-full {{ $unreadCount > 0 ? 'bg-rose-500 animate-pulse' : 'bg-emerald-500' }}"></span>
                <span>{{ $unreadCount }} belum dibaca</span>
            </span>

            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <i class="fa-solid fa-check-double"></i>
                        <span>Tandai Semua Dibaca</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Filter Status Baca -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center justify-between gap-3 shadow-xs">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="font-semibold text-slate-500 mr-1">Filter Status:</span>
            <a href="{{ route('notifications.index') }}"
               class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ $selectedIsRead === null || $selectedIsRead === '' ? 'bg-navy-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua ({{ $totalCount }})
            </a>
            <a href="{{ route('notifications.index', ['is_read' => '0']) }}"
               class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ (string) $selectedIsRead === '0' || $selectedIsRead === 'false' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                Belum Dibaca ({{ $unreadCount }})
            </a>
            <a href="{{ route('notifications.index', ['is_read' => '1']) }}"
               class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ (string) $selectedIsRead === '1' || $selectedIsRead === 'true' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                Sudah Dibaca ({{ max(0, $totalCount - $unreadCount) }})
            </a>
        </div>

        <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-cyan-600 hover:text-cyan-700 inline-flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left text-[11px]"></i>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

    <!-- Daftar Notifikasi -->
    <div class="space-y-3">
        @forelse($notifications as $notif)
            <div class="bg-white rounded-2xl border {{ $notif->is_read ? 'border-slate-200/80 opacity-85' : 'border-rose-200 ring-1 ring-rose-100' }} p-5 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4 transition-all">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $notif->is_read ? 'bg-slate-100 text-slate-500' : 'bg-rose-100 text-rose-600' }}">
                        <i class="fa-solid {{ $notif->is_read ? 'fa-bell-slash' : 'fa-triangle-exclamation' }}"></i>
                    </div>

                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                {{ $notif->status }}
                            </span>
                            @if($notif->titikAir)
                                <span class="text-xs font-bold text-slate-800">
                                    {{ $notif->titikAir->kode_titik }} — {{ $notif->titikAir->nama }}
                                </span>
                                <span class="text-xs text-slate-400">• {{ $notif->titikAir->wilayah }}</span>
                            @endif
                            @if(! $notif->is_read)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-cyan-100 text-cyan-800">
                                    Baru / Belum Dibaca
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">
                                    Sudah Dibaca
                                </span>
                            @endif
                        </div>

                        <p class="text-sm text-slate-700 leading-relaxed">
                            {{ $notif->pesan }}
                        </p>

                        <div class="flex flex-wrap items-center gap-4 text-[11px] text-slate-400 pt-1">
                            <span>
                                <i class="fa-regular fa-clock mr-1"></i>
                                Dibuat: {{ $notif->created_at ? $notif->created_at->format('d M Y, H:i') : '-' }}
                            </span>
                            @if($notif->read_at)
                                <span>
                                    <i class="fa-solid fa-check mr-1 text-emerald-500"></i>
                                    Dibaca: {{ $notif->read_at->format('d M Y, H:i') }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if($notif->titik_air_id)
                        <a href="{{ route('monitoring.show', $notif->titik_air_id) }}"
                           class="px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">
                            <i class="fa-solid fa-flask-vial mr-1 text-cyan-600"></i> Lihat Titik
                        </a>
                    @endif

                    @if(! $notif->is_read)
                        <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="px-3.5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold shadow-xs transition-colors">
                                <i class="fa-solid fa-check mr-1"></i> Tandai Dibaca
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center space-y-2 shadow-xs">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-xl">
                    <i class="fa-regular fa-bell"></i>
                </div>
                <h2 class="text-sm font-bold text-slate-700">Belum ada notifikasi peringatan</h2>
                <p class="text-xs text-slate-400">
                    Notifikasi akan otomatis dibuat saat ada pengukuran kualitas air dengan status Tidak Layak.
                </p>
            </div>
        @endforelse
    </div>

    @if($notifications->hasPages())
        <div class="bg-white rounded-2xl border border-slate-200/80 px-4 py-3 shadow-xs">
            {{ $notifications->links() }}
        </div>
    @endif

</div>
@endsection
