<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BakuMutuController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportProgressPageController;
use App\Http\Controllers\ReportProgressController;
use App\Http\Controllers\MonitoringKualitasAirController;
use App\Http\Controllers\PrioritySlaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ReportStatisticsController;
use App\Http\Controllers\WaterQualityExportController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;

/*
|--------------------------------------------------------------------------
| Web Routes - AquaCare (Platform Monitoring & Pelaporan Air Bersih)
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

        if (! $user->is_active) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda telah dinonaktifkan. Hubungi administrator.',
            ]);
        }

        Auth::login($user, true);

        $destination = match ($user->role) {
            'admin' => 'dashboard',
            'petugas' => 'inspections.index',
            default => 'announcements.warga',
        };

        return redirect()->route($destination)->with('success', "Selamat datang, {$user->name}!");
    } catch (\Throwable $e) {
        return redirect()->route('login')->withErrors([
            'email' => 'Gagal masuk menggunakan akun Google: ' . $e->getMessage(),
        ]);
    }
})->name('google.callback');

// Dashboard operasional hanya untuk administrator (PBI-02).
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/summary', [DashboardController::class, 'summary'])->name('dashboard.summary');
    Route::get('/dashboard/latest-measurements', [DashboardController::class, 'latestMeasurements'])->name('dashboard.latest-measurements');
});

// Notifikasi Peringatan Air Tidak Layak (PBI-11).
Route::middleware(['auth', 'role:admin'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::patch('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
    Route::patch('/{id}/read', [NotificationController::class, 'markAsRead'])->whereNumber('id')->name('read');
});

// Jadwal Pemeriksaan (PBI-09)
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

// PBI-08: Tugas laporan dan pembaruan progres khusus petugas yang ditugaskan.
Route::middleware(['auth', 'role:petugas'])->prefix('petugas/laporan')->name('petugas.reports.')->group(function () {
    Route::get('/', [ReportProgressController::class, 'index'])->name('index');
    Route::get('/{id}', [ReportProgressController::class, 'show'])->whereNumber('id')->name('show');
    Route::patch('/{id}/progres', [ReportProgressController::class, 'update'])->whereNumber('id')->name('progress.update');
    Route::get('/{id}/foto', [ReportProgressController::class, 'photo'])->whereNumber('id')->name('photo');
    Route::get('/{id}/riwayat/{penangananId}/foto', [ReportProgressController::class, 'historyPhoto'])
        ->whereNumber('id')->whereNumber('penangananId')->name('history-photo');
});

// PBI-08: Blade page routes; report data remains served by the JSON API above.
Route::middleware(['auth', 'role:petugas'])->prefix('petugas/tugas-saya')->name('petugas.tasks.')->group(function () {
    Route::get('/', [ReportProgressPageController::class, 'index'])->name('index');
    Route::get('/{id}', [ReportProgressPageController::class, 'show'])->whereNumber('id')->name('show');
});

// ── 2. Panel Administrator (FD-03 & PBI-18) ──────────────────────────────
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {

    // PBI-14: Halaman Statistik Laporan Warga
    Route::get('/report-statistics', [ReportStatisticsController::class, 'page'])
        ->name('admin.reports.statistics.page');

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

    // PBI-17: Log Aktivitas Sistem (Web View)
    Route::prefix('audit-logs')->name('admin.audit-logs.')->group(function () {
        Route::get('/', [AuditLogController::class, 'index'])->name('index');
    });
    // Alias route nama admin.audit-logs untuk kompatibilitas menu
    Route::get('/audit-logs-view', [AuditLogController::class, 'index'])->name('admin.audit-logs');
});

// ── PBI-17: JSON API Log Aktivitas ───────────────────────────────────────
Route::middleware(['auth', 'role:admin'])->prefix('api/audit-logs')->group(function () {
    Route::get('/', [AuditLogController::class, 'apiIndex'])->name('api.audit-logs.index');
});

// ── 3. JSON API Baku Mutu (PBI-18 - Arrival) ──────────────────────────────
Route::prefix('water-standards')->name('baku-mutu.')->group(function () {
    Route::get('/', [BakuMutuController::class, 'index'])->name('index');
    Route::put('/{kode}', [BakuMutuController::class, 'update'])
        ->middleware(['auth', 'role:admin'])
        ->name('update');
    Route::get('/{kode}/history', [BakuMutuController::class, 'history'])->name('history');
});

// ── 4. Verifikasi & Prioritas Laporan (PBI-07 & PBI-16) ──────────────────
Route::middleware(['auth', 'role:admin'])->group(function () {

    // PBI-14: Statistik Laporan Warga
    Route::get('/admin/reports/statistics', [ReportStatisticsController::class, 'index'])
        ->name('admin.reports.statistics');

    Route::get('/reports/verification', [VerificationController::class, 'index'])
        ->name('reports.verification');

    Route::get('/reports/{id}', [VerificationController::class, 'show'])
        ->whereNumber('id')
        ->name('reports.verification.show');

    Route::get('/reports/{id}/photo', [VerificationController::class, 'photo'])
        ->whereNumber('id')
        ->name('reports.verification.photo');

    Route::patch('/reports/{id}/verification', [VerificationController::class, 'update'])
        ->whereNumber('id')
        ->name('reports.verification.update');

    // PBI-16: Prioritas dan Pencarian Laporan
    Route::get('/reports/priority-sla', [PrioritySlaController::class, 'index'])
        ->name('reports.priority-sla');
    Route::put('/reports/priority-sla/rules/{prioritas}', [PrioritySlaController::class, 'updateRule'])
        ->name('reports.priority-sla.rules.update');
    Route::patch('/reports/priority-sla/{id}/priority', [PrioritySlaController::class, 'updatePriority'])
        ->whereNumber('id')
        ->name('reports.priority-sla.priority');
    Route::post('/reports/priority-sla/escalate', [PrioritySlaController::class, 'escalate'])
        ->name('reports.priority-sla.escalate');
    Route::post('/reports/priority-sla/merge', [PrioritySlaController::class, 'merge'])
        ->name('reports.priority-sla.merge');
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
        ->middleware('role:warga')
        ->name('reports.create');

    Route::post('/reports', [ReportController::class, 'store'])
        ->middleware('role:warga')
        ->name('reports.store');
});

// ── 6. Routes Fadhlan (PBI-01 & PBI-12) ──────────────────────────────────
require base_path('routes/water_and_education.php');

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

// ── 8. Ekspor Laporan Kualitas Air (PBI-13) ──────────────────────────────
Route::middleware(['auth', 'role:admin'])
    ->prefix('exports/water-quality')
    ->name('exports.water-quality.')
    ->group(function () {
        Route::get('/preview', [WaterQualityExportController::class, 'preview'])
            ->name('preview');

        Route::get('/', [WaterQualityExportController::class, 'export'])
            ->name('export');
    });

// ── 9. Penilaian Kepuasan Warga (PBI-15) ─────────────────────────────────
Route::post('/reports/{id}/rating', [RatingController::class, 'store'])
    ->whereNumber('id')
    ->middleware(['auth', 'role:warga'])
    ->name('reports.rating.store');

Route::get('/reports/ratings', [RatingController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('reports.ratings.index');
