<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BakuMutuController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\MonitoringKualitasAirController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InspectionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - AquaCare (Platform Monitoring & Pelaporan Air Bersih)
<<<<<<< Updated upstream
| PIC: Arrival Sudrajat (FD-01, FD-02, FD-03, PBI-06, PBI-07 & PBI-18)
=======
>>>>>>> Stashed changes
|--------------------------------------------------------------------------
*/

// Home / Root Redirect
Route::get('/', function () {
    if (Auth::check()) {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->route('dashboard');
        } elseif ($user->isPetugas()) {
            return redirect()->route('inspections.index');
        }
<<<<<<< Updated upstream

=======
>>>>>>> Stashed changes
        return redirect()->route('announcements.warga');
    }

    return redirect()->route('login');
})->name('home');

// ── 1. Authentication Routes (FD-01, FD-02 & Google OAuth) ──────────────────
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/quick-login/{role?}', [AuthController::class, 'quickLogin'])->name('quick-login');

<<<<<<< Updated upstream
// Dashboard operasional hanya untuk administrator.
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('dashboard');

Route::get('/inspections', [InspectionController::class, 'index'])
    ->middleware(['auth', 'role:admin,petugas'])
    ->name('inspections.index');

Route::middleware(['auth', 'role:admin,petugas'])->group(function () {
    Route::post('/inspections', [InspectionController::class, 'store'])->name('inspections.store');
    Route::patch('/inspections/{id}', [InspectionController::class, 'update'])->whereNumber('id')->name('inspections.update');
});

Route::patch('/inspections/{id}/status', [InspectionController::class, 'updateStatus'])
    ->whereNumber('id')
    ->middleware(['auth', 'role:admin,petugas'])
    ->name('inspections.status');

// ── 2. Panel Administrator (FD-03 & PBI-18) ──────────────────────────────
=======
// Google OAuth Routes
Route::get('/auth/google/redirect', function () {
    return Socialite::driver('google')->redirect();
})->name('google.redirect');

Route::get('/auth/google/callback', function () {
    try {
        $googleUser = Socialite::driver('google')->user();

        $user = User::firstOrCreate([
            'email' => $googleUser->getEmail(),
        ], [
            'name' => $googleUser->getName(),
            'password' => bcrypt(str()->random(24)),
            'role' => 'warga',
            'is_active' => true,
        ]);

        Auth::login($user, true);

        return redirect()->route('dashboard')->with('success', "Selamat datang, {$user->name}!");
    } catch (\Throwable $e) {
        return redirect()->route('login')->withErrors([
            'email' => 'Gagal masuk menggunakan akun Google: ' . $e->getMessage(),
        ]);
    }
})->name('google.callback');

// ── 2. Panel Administrator (FD-03 & PBI-18 - Arrival) ─────────────────────
>>>>>>> Stashed changes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {

    // PBI-18: Baku Mutu Parameter Air
    Route::prefix('water-standards')->name('baku-mutu.admin.')->group(function () {
        Route::get('/', [BakuMutuController::class, 'manage'])->name('index');
        Route::get('/{kode}/edit', [BakuMutuController::class, 'editPage'])->name('edit');
        Route::put('/{kode}', [BakuMutuController::class, 'updateWeb'])->name('update');
        Route::get('/{kode}/riwayat', [BakuMutuController::class, 'historyPage'])->name('history');
    });

    // FD-03: Kelola Akun Petugas & Peran
    Route::prefix('users')->name('admin.users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::patch('/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
        Route::patch('/{id}/role', [UserController::class, 'updateRole'])->name('update-role');
    });

    // PBI-17: Log Aktivitas Sistem (Audit Trail)
    Route::get('/audit-logs', function () {
        $logs = \App\Models\AuditLog::with('user')->orderBy('waktu', 'desc')->paginate(20);
        return view('admin.audit_logs', compact('logs'));
<<<<<<< Updated upstream
    })->name('admin.audit-logs');
=======
    })->name('audit-logs');
>>>>>>> Stashed changes
});

// ── 3. JSON API Baku Mutu (PBI-18 - Arrival) ──────────────────────────────
Route::prefix('water-standards')->name('baku-mutu.')->group(function () {
    Route::get('/', [BakuMutuController::class, 'index'])->name('index');
    Route::put('/{kode}', [BakuMutuController::class, 'update'])->name('update');
    Route::get('/{kode}/history', [BakuMutuController::class, 'history'])->name('history');
});

// ── 4. Verifikasi Laporan (PBI-07) ───────────────────────────────────────
Route::middleware(['auth', 'role:admin'])->group(function () {

    Route::get('/reports/verification', [VerificationController::class, 'index'])
        ->name('reports.verification');

    Route::get('/reports/{id}', [VerificationController::class, 'show'])
        ->whereNumber('id')
        ->name('reports.verification.show');

    Route::patch('/reports/{id}/verification', [VerificationController::class, 'update'])
        ->whereNumber('id')
        ->name('reports.verification.update');
});

// ── 5. Laporan Warga (PBI-06) ────────────────────────────────────────────
Route::middleware('auth')->group(function () {

    Route::get('/my-reports', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('/my-reports/{id}/photo', [ReportController::class, 'reportPhoto'])
        ->whereNumber('id')
        ->name('reports.photo');

    Route::get('/my-reports/{id}/history/{penangananId}/photo', [ReportController::class, 'historyPhoto'])
        ->whereNumber('id')
        ->whereNumber('penangananId')
        ->name('reports.history-photo');

    Route::get('/my-reports/{id}', [ReportController::class, 'show'])
        ->whereNumber('id')
        ->name('reports.show');

    Route::get('/reports/create', [ReportController::class, 'create'])
        ->name('reports.create');

    Route::post('/reports', [ReportController::class, 'store'])
        ->name('reports.store');
});

// ── 6. Routes Fadhlan (PBI-01 & PBI-12) ──────────────────────────────────
require base_path('routes/water_and_education.php');

<<<<<<< Updated upstream
// ── 7. Monitoring Kualitas Air (PBI-03 & PBI-05) ─────────────────────────
Route::get('/monitoring', [MonitoringKualitasAirController::class, 'index'])
    ->name('monitoring.index');

Route::get('/monitoring/input', [MonitoringKualitasAirController::class, 'create'])
    ->middleware(['auth', 'role:admin,petugas'])
    ->name('monitoring.create');

Route::post('/monitoring/input', [MonitoringKualitasAirController::class, 'store'])
    ->middleware(['auth', 'role:admin,petugas'])
    ->name('monitoring.store');

Route::get('/monitoring/titik/{id}', [MonitoringKualitasAirController::class, 'show'])
    ->name('monitoring.show');

Route::get('/water-points/{id}/history', [MonitoringKualitasAirController::class, 'historyApi'])
    ->name('water-points.history');
=======
// ── 5. Monitoring Kualitas Air (PBI-03 & PBI-05 - Krisna/Arenko) ──────────
Route::get('/monitoring', [MonitoringKualitasAirController::class, 'index'])->name('monitoring.index');
Route::get('/monitoring/input', [MonitoringKualitasAirController::class, 'create'])->name('monitoring.create');
Route::post('/monitoring/input', [MonitoringKualitasAirController::class, 'store'])->name('monitoring.store');
Route::get('/monitoring/titik/{id}', [MonitoringKualitasAirController::class, 'show'])->name('monitoring.show');
Route::get('/water-points/{id}/history', [MonitoringKualitasAirController::class, 'historyApi'])->name('water-points.history');

// ── 6. Dashboard Admin (Mockup Gambar 8) ──────────────────────────────────
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard/summary', [DashboardController::class, 'summary'])->name('dashboard.summary');
Route::get('/dashboard/latest-measurements', [DashboardController::class, 'latestMeasurements'])->name('dashboard.latest-measurements');

// ── 7. Verifikasi & Penugasan Laporan (PBI-07 - Fathir) ───────────────────
Route::get('/reports/verification', [VerificationController::class, 'index'])->name('reports.verification');
Route::patch('/reports/{id}/verification', [VerificationController::class, 'update'])->name('reports.verification.update');
Route::get('/reports/{id}', [VerificationController::class, 'show'])->name('reports.show');

// ── 8. Penjadwalan Pemeriksaan Rutin (PBI-09 - Fathir) ────────────────────
Route::get('/inspections', [InspectionController::class, 'index'])->name('inspections.index');
Route::post('/inspections', [InspectionController::class, 'store'])->name('inspections.store');
Route::patch('/inspections/{id}', [InspectionController::class, 'update'])->name('inspections.update');
Route::patch('/inspections/{id}/status', [InspectionController::class, 'updateStatus'])->name('inspections.status');
>>>>>>> Stashed changes
