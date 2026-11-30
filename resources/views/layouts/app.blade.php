<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'AquaCare - Platform Monitoring dan Pelaporan Air Bersih')</title>

<<<<<<< Updated upstream
=======
    <!-- Tailwind CSS CDN -->
>>>>>>> Stashed changes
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
                            800: '#1e293b',
                            850: '#172234',
                            900: '#0f172a',
                            950: '#0b1329',
                        }
                    }
                }
            }
        }
    </script>

<<<<<<< Updated upstream
=======
    <!-- Fonts & Icons -->
>>>>>>> Stashed changes
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<<<<<<< Updated upstream
    <!-- Leaflet CSS & JS -->
=======
    <!-- Leaflet CSS & JS (untuk peta picker & sebaran) -->
>>>>>>> Stashed changes
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
<<<<<<< Updated upstream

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

    <div class="flex flex-1 min-h-screen">

        <!-- Sidebar Navigation -->
        <aside class="w-64 bg-navy-950 text-slate-300 flex flex-col shrink-0 shadow-lg"
               style="background-color: #0f172a;">

            <!-- Brand Logo -->
            <div class="h-20 px-6 flex items-center gap-3 border-b border-slate-800/80">
                <div class="w-10 h-10 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center font-bold text-xl shadow-inner">
                    <i class="fa-solid fa-droplet"></i>
                </div>

                <div class="flex flex-col">
                    <span class="font-bold text-xl text-white tracking-tight">AquaCare</span>

                    <span class="text-[11px] text-cyan-400 font-medium">
=======
        .custom-popup .leaflet-popup-content-wrapper {
            border-radius: 0.75rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            padding: 4px;
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen flex flex-col">

    <div class="flex flex-1 min-h-screen">
        <!-- Sidebar Navigation -->
        <aside class="w-64 bg-navy-900 text-slate-300 flex flex-col shrink-0 shadow-lg" style="background-color: #0f172a;">
            <!-- Brand Logo -->
            <div class="h-16 px-6 flex items-center gap-3 border-b border-slate-800">
                <div class="w-9 h-9 rounded-lg bg-cyan-500/20 text-cyan-400 flex items-center justify-center font-bold text-xl">
                    <i class="fa-solid fa-droplet"></i>
                </div>
                <div class="flex flex-col">
                    <span class="font-bold text-lg text-white tracking-wide">AquaCare</span>
                    <span class="text-[10px] text-cyan-400 uppercase font-semibold tracking-wider">
>>>>>>> Stashed changes
                        @if(Auth::check() && Auth::user()->isAdmin())
                            Panel Administrator
                        @elseif(Auth::check() && Auth::user()->isPetugas())
                            Petugas Lapangan
                        @elseif(Auth::check() && Auth::user()->isWarga())
                            Portal Warga
                        @else
                            Air Bersih & Sanitasi
                        @endif
                    </span>
                </div>
            </div>

            <!-- Navigation Links -->
<<<<<<< Updated upstream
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
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('water-points.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-faucet-drip w-5 text-center text-base"></i>
                            <span>Titik Sumber Air</span>
                        </a>

                        <a href="{{ route('monitoring.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('monitoring.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-flask-vial w-5 text-center text-base"></i>
                            <span>Pengukuran Air</span>
                        </a>

                        <div class="pt-3 pb-1">
                            <div class="px-3.5 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Pelaporan & Jadwal
                            </div>

                            <a href="{{ route('reports.verification') }}"
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('reports.verification*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <div class="flex items-center gap-3">
                                    <i class="fa-solid fa-clipboard-check w-5 text-center text-base"></i>
                                    <span>Verifikasi Laporan</span>
                                </div>
                                <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ request()->routeIs('reports.verification*') ? 'bg-white text-cyan-700' : 'bg-amber-500 text-white' }}">
                                    {{ \App\Models\LaporanMasalahAir::where('status_laporan', 'Menunggu')->count() }}
                                </span>
                            </a>

                            <a href="{{ route('inspections.index') }}"
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('inspections.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <div class="flex items-center gap-3">
                                    <i class="fa-solid fa-calendar-check w-5 text-center text-base"></i>
                                    <span>Jadwal Pemeriksaan</span>
                                </div>
                                <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ request()->routeIs('inspections.*') ? 'bg-white text-cyan-700' : 'bg-blue-500 text-white' }}">
                                    {{ \App\Models\JadwalPemeriksaan::where('status_pemeriksaan', 'dijadwalkan')->count() }}
                                </span>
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
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('admin.audit-logs') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                                <i class="fa-solid fa-clock-rotate-left w-5 text-center text-base"></i>
                                <span>Log Aktivitas</span>
                            </a>
                        </div>

                    @elseif(Auth::user()->isPetugas())
                        <!-- Menu Petugas Lapangan -->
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

=======
            <nav class="flex-1 px-4 py-5 space-y-1.5 text-sm font-medium overflow-y-auto">
                @if(!Auth::check() || Auth::user()->isAdmin())
                    <a href="{{ route('dashboard') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('dashboard') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                        <i class="fa-solid fa-chart-pie w-5 text-center text-base"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('water-points.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('water-points.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                        <i class="fa-solid fa-faucet-drip w-5 text-center text-base"></i>
                        <span>Titik Sumber Air</span>
                    </a>

                    <a href="{{ route('monitoring.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('monitoring.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                        <i class="fa-solid fa-flask-vial w-5 text-center text-base"></i>
                        <span>Pengukuran Air</span>
                    </a>

                    <div class="pt-2 pb-1">
                        <div class="px-3.5 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Pelaporan & Jadwal
                        </div>
                        <a href="{{ route('reports.verification') }}" 
                           class="flex items-center justify-between px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('reports.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-clipboard-check w-5 text-center text-base"></i>
                                <span>Verifikasi Laporan</span>
                            </div>
                            <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ request()->routeIs('reports.*') ? 'bg-white text-cyan-700' : 'bg-amber-500 text-white' }}">
                                {{ \App\Models\LaporanMasalahAir::where('status_laporan', 'Menunggu')->count() }}
                            </span>
                        </a>

                        <a href="{{ route('inspections.index') }}" 
                           class="flex items-center justify-between px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('inspections.*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-calendar-check w-5 text-center text-base"></i>
                                <span>Jadwal Pemeriksaan</span>
                            </div>
                            <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ request()->routeIs('inspections.*') ? 'bg-white text-cyan-700' : 'bg-blue-500 text-white' }}">
                                {{ \App\Models\JadwalPemeriksaan::where('status_pemeriksaan', 'dijadwalkan')->count() }}
                            </span>
                        </a>
                    </div>

                    <div class="pt-2 pb-1">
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

                        <a href="{{ route('audit-logs') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg mt-1 transition-colors {{ request()->routeIs('audit-logs') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                            <i class="fa-solid fa-clock-rotate-left w-5 text-center text-base"></i>
                            <span>Log Aktivitas</span>
                        </a>
                    </div>
                @elseif(Auth::user()->isPetugas())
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
                @else
                    <a href="{{ route('home') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('home') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                        <i class="fa-solid fa-house w-5 text-center text-base"></i>
                        <span>Beranda</span>
                    </a>
                    <a href="#"
                       onclick="alert('Fitur Form Lapor Masalah Air sedang dalam tahap integrasi.'); return false;"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors hover:bg-slate-800 text-slate-300 hover:text-white">
                        <i class="fa-solid fa-triangle-exclamation w-5 text-center text-base"></i>
                        <span>Lapor Masalah</span>
                    </a>
                    <a href="#"
                       onclick="alert('Fitur Status Laporan Warga sedang dalam tahap integrasi.'); return false;"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors hover:bg-slate-800 text-slate-300 hover:text-white">
                        <i class="fa-solid fa-clock-rotate-left w-5 text-center text-base"></i>
                        <span>Status Laporan</span>
                    </a>
                    <a href="{{ route('announcements.warga') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors {{ request()->routeIs('announcements.warga*') ? 'bg-cyan-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300 hover:text-white' }}">
                        <i class="fa-solid fa-book-open w-5 text-center text-base"></i>
                        <span>Edukasi</span>
                    </a>
                @endif
>>>>>>> Stashed changes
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

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 bg-slate-100">
<<<<<<< Updated upstream

=======
>>>>>>> Stashed changes
            <!-- Top Navbar -->
            <header class="h-16 bg-white border-b border-slate-200 px-8 flex items-center justify-between shadow-xs sticky top-0 z-30">
                <!-- Breadcrumbs -->
                <div class="flex items-center gap-2 text-sm">
<<<<<<< Updated upstream
                    <span class="text-slate-400">{{ Auth::check() && Auth::user()->isWarga() ? 'Portal Warga' : 'Dashboard' }}</span>
=======
                    <span class="text-slate-400">{{ Auth::check() && Auth::user()->isWarga() ? 'Beranda' : 'Dashboard' }}</span>
>>>>>>> Stashed changes
                    <span class="text-slate-300">/</span>
                    <span class="font-medium text-slate-700">@yield('breadcrumb', 'Ringkasan')</span>
                </div>

                <!-- Right Action Bar -->
                <div class="flex items-center gap-4">
                    @if(Auth::check() && Auth::user()->isAdmin())
                    <div class="flex items-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs px-3 py-1.5 rounded-full cursor-pointer transition-colors border border-slate-200">
                        <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                        <span class="font-semibold">4 notifikasi</span>
                    </div>
                    @endif

                    @auth
                        <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                            <div class="w-8 h-8 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                            </div>
                            <span class="text-sm font-semibold text-slate-700 capitalize">{{ ucfirst(Auth::user()->role) }}</span>
                        </div>
                    @else
                        <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                            <a href="{{ route('login') }}" class="text-xs font-semibold text-cyan-600 hover:underline">Masuk</a>
<<<<<<< Updated upstream
                            <span class="text-slate-300">|</span>
                            <a href="{{ route('register') }}" class="text-xs font-semibold text-slate-600 hover:underline">Daftar Warga</a>
=======
>>>>>>> Stashed changes
                        </div>
                    @endauth
                </div>
            </header>

            <!-- Alerts -->
            @if(session('success'))
            <div class="mx-8 mt-6 p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start justify-between shadow-xs" role="status">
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
<<<<<<< Updated upstream
            <div class="mx-8 mt-6 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 flex items-start justify-between shadow-xs" role="alert">
=======
            <div class="mx-8 mt-6 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 flex items-start justify-between shadow-xs">
>>>>>>> Stashed changes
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
            <div class="mx-8 mt-6 p-4 rounded-lg bg-cyan-50 border border-cyan-200 text-cyan-800 flex items-start justify-between shadow-xs">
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
            <div class="mx-8 mt-6 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 flex items-start justify-between shadow-xs" role="alert">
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
            <main class="flex-1 p-8">
                @yield('content')
            </main>

            <!-- Footer -->
            <footer class="px-8 py-4 border-t border-slate-200 bg-white text-xs text-slate-500 flex justify-between items-center">
                <span>AquaCare &copy; 2026 - Platform Monitoring & Pelaporan Air Bersih (SDG 6)</span>
                <span>Sistem Terintegrasi Air Bersih</span>
            </footer>

        </div>
    </div>

    @yield('scripts')
    @stack('scripts')
</body>
</html>
