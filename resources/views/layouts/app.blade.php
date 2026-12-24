<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'AquaCare - Platform Monitoring dan Pelaporan Air Bersih')</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        aqua: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        },
                        cyan: {
                            400: '#22d3ee',
                            500: '#06b6d4',
                            600: '#0891b2',
                            700: '#0e7490',
                        },
                        navy: {
                            800: '#172234',
                            850: '#1e293b',
                            900: '#0f172a',
                            950: '#0b1329',
                        }
                    }
                }
            }
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .custom-popup .leaflet-popup-content-wrapper {
            border-radius: 0.75rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            padding: 4px;
        }
    </style>

    @stack('styles')
    @yield('styles')
</head>

<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">

    <div class="flex w-full min-w-0 flex-1 min-h-screen">

        <!-- Sidebar Navigation -->
        <aside id="appSidebar" aria-label="Navigasi utama"
               class="invisible fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] -translate-x-full flex-col bg-navy-950 text-slate-300 shadow-lg transition-transform duration-200 md:visible md:static md:z-auto md:w-64 md:max-w-none md:shrink-0 md:translate-x-0 md:transition-none"
               style="background-color: #0f172a;">

            <!-- Brand Logo -->
            <div class="h-20 px-5 md:px-6 flex items-center gap-3 border-b border-slate-800/80">
                <div class="w-10 h-10 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center font-bold text-xl shadow-inner">
                    <i class="fa-solid fa-droplet"></i>
                </div>

                <div class="flex flex-col">
                    <span class="font-bold text-xl text-white tracking-tight">AquaCare</span>

                    <span class="text-[11px] text-cyan-400 font-medium">
                        @if(Auth::check() && Auth::user()->isAdmin())
                            Panel Administrator
                        @elseif(Auth::check() && Auth::user()->isPetugas())
                            Petugas Lapangan
                        @elseif(Auth::check() && Auth::user()->isWarga())
                            Portal Warga
                        @else
                            Monitoring Air Bersih
                        @endif
                    </span>
                </div>

                <button id="closeMobileSidebar" type="button" aria-label="Tutup menu navigasi"
                        class="ml-auto inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-300 transition hover:bg-slate-800 hover:text-white focus:outline-none focus:ring-2 focus:ring-cyan-400 md:hidden">
                    <i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-4 py-6 space-y-1.5 text-sm font-medium overflow-y-auto">

                @auth
                    @if(Auth::user()->isAdmin())
                        <!-- Menu Administrator -->
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('dashboard') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-chart-pie w-5 text-center text-base"></i>
                            <span>Dashboard</span>
                        </a>

                        <a href="{{ route('water-points.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('water-points.index', 'water-points.create', 'water-points.edit', 'water-points.show') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-faucet-drip w-5 text-center text-base"></i>
                            <span>Titik Sumber Air</span>
                        </a>

                        <a href="{{ route('water-points.map') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('water-points.map') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-map-location-dot w-5 text-center text-base"></i>
                            <span>Peta Sebaran</span>
                        </a>

                        <a href="{{ route('monitoring.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('monitoring.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-flask-vial w-5 text-center text-base"></i>
                            <span>Pengukuran Air</span>
                        </a>

                        <a href="{{ route('exports.water-quality.preview') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('exports.water-quality.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-file-export w-5 text-center text-base"></i>
                            <span>Ekspor Laporan</span>
                        </a>

                        <div class="pt-3 pb-1">
                            <div class="px-3.5 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Pelaporan & Jadwal
                            </div>

                            <a href="{{ route('reports.verification', ['status' => 'all']) }}"
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('reports.verification*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <div class="flex items-center gap-3">
                                    <i class="fa-solid fa-clipboard-check w-5 text-center text-base"></i>
                                    <span>Verifikasi Laporan</span>
                                </div>
                                <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ request()->routeIs('reports.verification*') ? 'bg-white text-cyan-700' : 'bg-amber-500 text-white' }}">
                                    {{ \App\Models\LaporanMasalahAir::where('status_laporan', 'Menunggu')->count() }}
                                </span>
                            </a>

                            <a href="{{ route('admin.reports.statistics.page') }}"
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('admin.reports.statistics*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <i class="fa-solid fa-chart-column w-5 text-center text-base"></i>
                                <span>Statistik Laporan</span>
                            </a>

                            <a href="{{ route('reports.priority-sla') }}"
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('reports.priority-sla*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <i class="fa-solid fa-gauge-high w-5 text-center text-base"></i>
                                <span>Prioritas dan Pencarian Laporan</span>
                            </a>

                            <a href="{{ route('inspections.index', ['status' => 'all']) }}"
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('inspections.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <div class="flex items-center gap-3">
                                    <i class="fa-solid fa-calendar-check w-5 text-center text-base"></i>
                                    <span>Jadwal Pemeriksaan</span>
                                </div>
                                <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ request()->routeIs('inspections.*') ? 'bg-white text-cyan-700' : 'bg-blue-500 text-white' }}">
                                    {{ \App\Models\JadwalPemeriksaan::where('status_pemeriksaan', 'dijadwalkan')->count() }}
                                </span>
                            </a>

                            <a href="{{ route('reports.ratings.index') }}"
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('reports.ratings.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <i class="fa-solid fa-star w-5 text-center text-base"></i>
                                <span>Kepuasan Warga</span>
                            </a>

                            <a href="{{ route('notifications.index') }}"
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('notifications.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <div class="flex items-center gap-3">
                                    <i class="fa-solid fa-bell w-5 text-center text-base"></i>
                                    <span>Notifikasi</span>
                                </div>
                                @php
                                    $sidebarUnreadNotif = app(\App\Services\NotificationService::class)->unreadCount();
                                @endphp
                                @if($sidebarUnreadNotif > 0)
                                    <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ request()->routeIs('notifications.*') ? 'bg-white text-cyan-700' : 'bg-rose-500 text-white' }}">
                                        {{ $sidebarUnreadNotif }}
                                    </span>
                                @endif
                            </a>
                        </div>

                        <div class="pt-3 pb-1">
                            <div class="px-3.5 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Pengaturan & Konten
                            </div>

                            <a href="{{ route('baku-mutu.admin.index') }}"
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('baku-mutu.admin.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <i class="fa-solid fa-sliders w-5 text-center text-base"></i>
                                <span>Baku Mutu Air</span>
                            </a>

                            <a href="{{ route('announcements.index') }}"
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('announcements.*') && !request()->routeIs('announcements.warga*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <i class="fa-solid fa-bullhorn w-5 text-center text-base"></i>
                                <span>Pengumuman</span>
                            </a>

                            <a href="{{ route('admin.users.index') }}"
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <i class="fa-solid fa-users-gear w-5 text-center text-base"></i>
                                <span>Kelola Akun</span>
                            </a>

                            <a href="{{ route('admin.audit-logs') }}"
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('admin.audit-logs*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <i class="fa-solid fa-clock-rotate-left w-5 text-center text-base"></i>
                                <span>Log Aktivitas</span>
                            </a>
                        </div>

                    @elseif(Auth::user()->isPetugas())
                        <!-- Menu Petugas Lapangan -->
                        <a href="{{ route('petugas.tasks.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('petugas.tasks.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-clipboard-list w-5 text-center text-base"></i>
                            <span>Tugas Saya</span>
                        </a>

                        <a href="{{ route('inspections.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('inspections.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-calendar-check w-5 text-center text-base"></i>
                            <span>Jadwal Pemeriksaan</span>
                        </a>

                        <a href="{{ route('monitoring.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('monitoring.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-flask-vial w-5 text-center text-base"></i>
                            <span>Input Pengukuran</span>
                        </a>

                        <a href="{{ route('baku-mutu.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('baku-mutu.index') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-sliders w-5 text-center text-base"></i>
                            <span>Standar Baku Mutu</span>
                        </a>

                        <a href="{{ route('water-points.map') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('water-points.map') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-map-location-dot w-5 text-center text-base"></i>
                            <span>Peta Sebaran</span>
                        </a>

                    @else
                        <!-- Menu Warga -->
                        <a href="{{ route('reports.create') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('reports.create') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-triangle-exclamation w-5 text-center text-base"></i>
                            <span>Lapor Masalah</span>
                        </a>

                        <a href="{{ route('reports.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('reports.index', 'reports.show') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-clock-rotate-left w-5 text-center text-base"></i>
                            <span>Status Laporan</span>
                        </a>

                        <a href="{{ route('announcements.warga') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('announcements.warga*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-book-open w-5 text-center text-base"></i>
                            <span>Edukasi</span>
                        </a>

                        <a href="{{ route('water-points.map') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('water-points.map') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-map-location-dot w-5 text-center text-base"></i>
                            <span>Peta Sebaran</span>
                        </a>
                    @endif

                @else
                    <a href="{{ route('login') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800/60 transition-colors">
                        <i class="fa-solid fa-right-to-bracket w-5 text-center text-base"></i>
                        <span>Masuk ke Akun</span>
                    </a>

                    <a href="{{ route('register') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800/60 transition-colors">
                        <i class="fa-solid fa-user-plus w-5 text-center text-base"></i>
                        <span>Daftar Akun Warga</span>
                    </a>
                @endauth

            </nav>

            <!-- Bottom User Card / Logout -->
            <div class="p-4 border-t border-slate-800 bg-navy-950/60 flex items-center justify-between">
                @auth
                    <div class="flex items-center gap-2.5 overflow-hidden">
                        <div class="w-8 h-8 rounded-full bg-cyan-700 text-white font-bold text-xs flex items-center justify-center shrink-0">
                            {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                        </div>
                        <div class="flex flex-col truncate">
                            <span class="text-xs font-semibold text-white truncate">{{ Auth::user()->name }}</span>
                            <span class="text-[10px] text-slate-400 capitalize">{{ Auth::user()->role }}</span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar" class="text-slate-400 hover:text-rose-400 transition-colors p-1.5 rounded">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-xs font-semibold text-cyan-400 hover:text-cyan-300 flex items-center gap-2">
                        <i class="fa-solid fa-right-to-bracket"></i>
                        <span>Masuk ke Akun</span>
                    </a>
                @endauth
            </div>

        </aside>

        <button id="mobileSidebarOverlay" type="button" aria-label="Tutup menu navigasi" aria-hidden="true" tabindex="-1"
                class="fixed inset-0 z-40 hidden bg-slate-950/55 backdrop-blur-[1px] md:hidden"></button>

        <!-- Main Content Area -->
        <div class="flex min-w-0 flex-1 flex-col bg-slate-100">

            <!-- Top Navbar -->
            <header class="sticky top-0 z-30 flex min-h-16 items-center justify-between gap-2 border-b border-slate-200 bg-white px-3 py-2 shadow-xs md:h-16 md:px-5 md:py-0 lg:px-8">
                <button id="openMobileSidebar" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="appSidebar"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-cyan-500 md:hidden">
                    <i class="fa-solid fa-bars text-lg" aria-hidden="true"></i>
                </button>

                <!-- Breadcrumbs -->
                <div class="flex min-w-0 flex-1 items-center gap-1.5 overflow-hidden text-xs sm:gap-2 sm:text-sm">
                    <span class="hidden shrink-0 text-slate-400 sm:inline">{{ Auth::check() && Auth::user()->isWarga() ? 'Portal Warga' : 'Dashboard' }}</span>
                    <span class="hidden text-slate-300 sm:inline">/</span>
                    <span class="truncate font-medium text-slate-700">@yield('breadcrumb', 'Ringkasan')</span>
                </div>

                <!-- Right Action Bar -->
                <div class="flex shrink-0 items-center gap-2 md:gap-4">
                    @if(Auth::check() && Auth::user()->isAdmin())
                    @php
                        $notifAirTidakLayak = app(\App\Services\NotificationService::class)->unreadCount();
                        $notifMenunggu = \App\Models\LaporanMasalahAir::where('status_laporan', 'Menunggu')->count();
                        $notifSlaTerlambat = \App\Models\LaporanMasalahAir::whereIn('status_laporan', ['Ditugaskan', 'Diproses'])
                            ->where('is_duplikat', false)
                            ->where('status_sla', 'terlambat')
                            ->count();
                        $notifJadwalHariIni = \App\Models\JadwalPemeriksaan::where('status_pemeriksaan', 'dijadwalkan')
                            ->whereDate('tanggal_jadwal', today())
                            ->count();
                        $totalNotif = $notifAirTidakLayak + $notifMenunggu + $notifSlaTerlambat + $notifJadwalHariIni;
                    @endphp
                    <div class="relative">
                        <button type="button" onclick="document.getElementById('adminNotifDropdown').classList.toggle('hidden')"
                                class="hidden items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 transition-colors hover:bg-slate-50 cursor-pointer sm:flex tabular-nums">
                            <span class="w-2 h-2 rounded-full {{ $totalNotif > 0 ? 'bg-rose-500 animate-pulse' : 'bg-emerald-500' }}"></span>
                            <span class="font-medium">{{ $totalNotif }} notifikasi</span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                        </button>

                        <div id="adminNotifDropdown" class="hidden absolute right-0 mt-2 w-72 rounded-lg border border-slate-200 bg-white shadow-lg z-50 overflow-hidden">
                            <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-800">Ringkasan Notifikasi</span>
                                <span class="text-[11px] text-slate-500 tabular-nums">{{ $totalNotif }} aktif</span>
                            </div>
                            <div class="divide-y divide-slate-100 text-xs">
                                <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-4 py-2.5 hover:bg-slate-50 transition-colors">
                                    <span class="text-slate-700">Peringatan Air Tidak Layak</span>
                                    <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-semibold tabular-nums">{{ $notifAirTidakLayak }}</span>
                                </a>
                                <a href="{{ route('reports.verification', ['status' => 'Menunggu']) }}" class="flex items-center justify-between px-4 py-2.5 hover:bg-slate-50 transition-colors">
                                    <span class="text-slate-700">Laporan Menunggu Verifikasi</span>
                                    <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold tabular-nums">{{ $notifMenunggu }}</span>
                                </a>
                                <a href="{{ route('reports.priority-sla') }}" class="flex items-center justify-between px-4 py-2.5 hover:bg-slate-50 transition-colors">
                                    <span class="text-slate-700">Laporan SLA Terlambat</span>
                                    <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-semibold tabular-nums">{{ $notifSlaTerlambat }}</span>
                                </a>
                                <a href="{{ route('inspections.index', ['status' => 'dijadwalkan']) }}" class="flex items-center justify-between px-4 py-2.5 hover:bg-slate-50 transition-colors">
                                    <span class="text-slate-700">Jadwal Pemeriksaan Hari Ini</span>
                                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold tabular-nums">{{ $notifJadwalHariIni }}</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    @endif

                    @auth
                        <div class="flex items-center gap-2 pl-2 sm:gap-2.5 sm:pl-3 border-l border-slate-200">
                            <div class="w-8 h-8 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                            </div>
                            <span class="hidden text-sm font-semibold text-slate-700 capitalize sm:inline">{{ ucfirst(Auth::user()->role) }}</span>
                        </div>
                    @else
                        <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                            <a href="{{ route('login') }}" class="text-xs font-semibold text-cyan-600 hover:underline">Masuk</a>
                            <span class="text-slate-300">|</span>
                            <a href="{{ route('register') }}" class="text-xs font-semibold text-slate-600 hover:underline">Daftar Warga</a>
                        </div>
                    @endauth
                </div>
            </header>

            <!-- Alerts -->
            @if(session('success'))
            <div class="mx-3 mt-4 flex items-start justify-between rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 shadow-xs sm:mx-5 lg:mx-8 lg:mt-6" role="status">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i>
                    <p class="font-medium text-sm">{{ session('success') }}</p>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            @endif

            @if(session('error'))
            <div class="mx-3 mt-4 flex items-start justify-between rounded-lg border border-rose-200 bg-rose-50 p-4 text-rose-800 shadow-xs sm:mx-5 lg:mx-8 lg:mt-6" role="alert">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-exclamation text-rose-500 text-lg"></i>
                    <p class="font-medium text-sm">{{ session('error') }}</p>
                </div>
                <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            @endif

            @if(session('status'))
            <div class="mx-3 mt-4 flex items-start justify-between rounded-lg border border-cyan-200 bg-cyan-50 p-4 text-cyan-800 shadow-xs sm:mx-5 lg:mx-8 lg:mt-6">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-info text-cyan-500 text-lg"></i>
                    <p class="font-medium text-sm">{{ session('status') }}</p>
                </div>
                <button onclick="this.parentElement.remove()" class="text-cyan-500 hover:text-cyan-700">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            @endif

            @if($errors->any())
            <div class="mx-3 mt-4 flex items-start justify-between rounded-lg border border-rose-200 bg-rose-50 p-4 text-rose-800 shadow-xs sm:mx-5 lg:mx-8 lg:mt-6" role="alert">
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-circle-exclamation text-rose-500 text-lg mt-0.5"></i>
                    <div>
                        <p class="font-semibold text-sm">Terjadi Kesalahan:</p>
                        <ul class="list-disc list-inside text-xs mt-1 space-y-0.5 text-rose-700">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            @endif

            <!-- Main Body -->
            <main class="min-w-0 flex-1 p-3 sm:p-5 lg:p-8">
                @yield('content')
            </main>

            <!-- Footer -->
            <footer class="flex flex-col items-start justify-between gap-1 border-t border-slate-200 bg-white px-3 py-4 text-xs text-slate-500 sm:flex-row sm:items-center sm:px-5 lg:px-8">
                <span>AquaCare &copy; 2026 - Platform Monitoring & Pelaporan Air Bersih (SDG 6)</span>
                <span>Sistem Terintegrasi Air Bersih</span>
            </footer>

        </div>
    </div>

    @yield('scripts')
    @stack('scripts')
    <script>
        (() => {
            const sidebar = document.getElementById('appSidebar');
            const openButton = document.getElementById('openMobileSidebar');
            const closeButton = document.getElementById('closeMobileSidebar');
            const overlay = document.getElementById('mobileSidebarOverlay');
            const desktopQuery = window.matchMedia('(min-width: 768px)');

            if (!sidebar || !openButton || !closeButton || !overlay) return;

            function setDrawerOpen(isOpen, restoreFocus = false) {
                const mobile = !desktopQuery.matches;

                if (!mobile) {
                    sidebar.classList.remove('invisible', '-translate-x-full');
                    sidebar.classList.add('visible', 'translate-x-0');
                    sidebar.removeAttribute('inert');
                    sidebar.setAttribute('aria-hidden', 'false');
                    overlay.classList.add('hidden');
                    overlay.setAttribute('aria-hidden', 'true');
                    openButton.setAttribute('aria-expanded', 'false');
                    document.body.classList.remove('overflow-hidden');
                    return;
                }

                sidebar.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
                sidebar.toggleAttribute('inert', !isOpen);
                sidebar.classList.toggle('invisible', !isOpen);
                sidebar.classList.toggle('-translate-x-full', !isOpen);
                sidebar.classList.toggle('visible', isOpen);
                sidebar.classList.toggle('translate-x-0', isOpen);
                overlay.classList.toggle('hidden', !isOpen);
                overlay.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
                openButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                document.body.classList.toggle('overflow-hidden', isOpen);

                if (isOpen) {
                    closeButton.focus();
                } else if (restoreFocus) {
                    openButton.focus();
                }
            }

            openButton.addEventListener('click', () => setDrawerOpen(true));
            closeButton.addEventListener('click', () => setDrawerOpen(false, true));
            overlay.addEventListener('click', () => setDrawerOpen(false, true));

            sidebar.addEventListener('click', event => {
                if (event.target.closest('a')) setDrawerOpen(false);
            });
            sidebar.addEventListener('submit', () => setDrawerOpen(false));

            document.addEventListener('keydown', event => {
                if (!desktopQuery.matches && openButton.getAttribute('aria-expanded') === 'true') {
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        setDrawerOpen(false, true);
                        return;
                    }

                    if (event.key === 'Tab') {
                        const focusable = Array.from(sidebar.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])'));
                        if (focusable.length === 0) return;
                        const first = focusable[0];
                        const last = focusable[focusable.length - 1];
                        if (event.shiftKey && document.activeElement === first) {
                            event.preventDefault();
                            last.focus();
                        } else if (!event.shiftKey && document.activeElement === last) {
                            event.preventDefault();
                            first.focus();
                        }
                    }
                }
            });

            desktopQuery.addEventListener('change', () => setDrawerOpen(false));
            setDrawerOpen(false);
        })();
    </script>
</body>
</html>
