<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk ke AquaCare</title>
    <script src="https://cdn.tailwindcss.com"></script>
<<<<<<< Updated upstream
=======
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        aqua: {
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                        },
                        navy: {
                            900: '#0f172a',
                            950: '#090d16',
                        }
                    }
                }
            }
        }
    </script>
>>>>>>> Stashed changes
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-4 text-slate-800">
    <main class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl">
        <header class="bg-slate-900 px-8 py-8 text-center text-white">
            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-cyan-500/20 text-2xl text-cyan-400">💧</div>
            <h1 class="text-2xl font-black">AquaCare</h1>
            <p class="mt-1 text-xs text-slate-300">Platform Monitoring & Pelaporan Air Bersih</p>
        </header>

<<<<<<< Updated upstream
        <div class="space-y-6 p-8">
            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
=======
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
        
        <!-- Header -->
        <div class="bg-navy-900 px-8 py-7 text-center text-white relative">
            <div class="w-12 h-12 rounded-xl bg-cyan-500/20 text-cyan-400 mx-auto flex items-center justify-center font-bold text-2xl mb-3">
                <i class="fa-solid fa-droplet"></i>
            </div>
            <h1 class="text-2xl font-black tracking-tight">AquaCare</h1>
            <p class="text-xs text-slate-300 mt-1 font-medium">Platform Monitoring & Pelaporan Air Bersih</p>
        </div>

        <div class="p-8 space-y-5">

            <!-- Flash Error -->
            @if($errors->any())
            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-xs">
                @foreach($errors->all() as $err)
                    <p class="flex items-center gap-2"><i class="fa-solid fa-circle-exclamation text-rose-500"></i> {{ $err }}</p>
                @endforeach
            </div>
            @endif

            @if(session('success'))
            <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-xs">
                <p class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-600"></i> {{ session('success') }}</p>
            </div>
>>>>>>> Stashed changes
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
<<<<<<< Updated upstream
                    <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wider">Email Akun</label>
                    <input id="email" type="email" name="email" value="{{ old('email', 'admin@aquacare.id') }}" required autofocus class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100">
=======
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email Akun</label>
                    <div class="relative">
                        <i class="fa-solid fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="email" name="email" value="{{ old('email', 'admin@aquacare.id') }}" required 
                               class="w-full pl-10 pr-4 py-3 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 placeholder-slate-400 bg-white" 
                               placeholder="nama@aquacare.id">
                    </div>
>>>>>>> Stashed changes
                </div>
                <div>
<<<<<<< Updated upstream
                    <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-wider">Password</label>
                    <input id="password" type="password" name="password" value="password123" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100">
                </div>
                <button type="submit" class="w-full rounded-xl bg-cyan-600 py-3 text-sm font-bold text-white hover:bg-cyan-700">Masuk ke Sistem</button>
            </form>

            <p class="text-center text-xs text-slate-500">Belum punya akun warga? <a href="{{ route('register') }}" class="font-bold text-cyan-700 underline">Daftar sekarang</a></p>

            <section class="border-t border-slate-200 pt-5">
                <p class="mb-3 text-center text-[11px] font-bold uppercase tracking-wider text-slate-400">Akses Cepat Pengujian (Evaluasi)</p>
                <div class="grid grid-cols-3 gap-2 text-center text-xs font-semibold">
                    <a href="{{ route('quick-login', 'admin') }}" class="rounded-xl bg-slate-900 px-2 py-3 text-cyan-300">Admin</a>
                    <a href="{{ route('quick-login', 'petugas') }}" class="rounded-xl bg-slate-100 px-2 py-3 text-slate-700">Petugas</a>
                    <a href="{{ route('quick-login', 'warga') }}" class="rounded-xl bg-slate-100 px-2 py-3 text-slate-700">Warga</a>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
