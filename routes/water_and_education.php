<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WaterPointController;
use App\Http\Controllers\AnnouncementController;

/*
|--------------------------------------------------------------------------
| AquaCare - Rute PBI Fadhlan (Sprint 1):
| - PBI-01: Manajemen Data Titik Sumber Air
| - PBI-12: Pengumuman & Edukasi Air Bersih
|--------------------------------------------------------------------------
*/

// ==========================================
// 1. ENDPOINT REST API (PBI-01 & PBI-12)
// ==========================================
Route::prefix('api')->group(function () {

    // PBI-01: Titik Sumber Air
    Route::get('/water-points', [WaterPointController::class, 'index']);
    Route::get('/water-points/{id}', [WaterPointController::class, 'show']);

    // PBI-10: Peta Sebaran Titik Air (API)
    Route::middleware(['auth'])->get('/map/water-points', [WaterPointController::class, 'map']);

    // PBI-12: Pengumuman & Edukasi Air Bersih
    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::get('/announcements/{id}', [AnnouncementController::class, 'show']);

    Route::middleware(['auth', 'role:admin'])->group(function () {
        Route::post('/water-points', [WaterPointController::class, 'store']);
        Route::put('/water-points/{id}', [WaterPointController::class, 'update']);
        Route::delete('/water-points/{id}', [WaterPointController::class, 'destroy']);

        Route::post('/announcements', [AnnouncementController::class, 'store']);
        Route::put('/announcements/{id}', [AnnouncementController::class, 'update']);
        Route::delete('/announcements/{id}', [AnnouncementController::class, 'destroy']);
    });
});

// ==========================================
// 2. WEB UI ROUTES (Blade Views Interaktif)
// ==========================================
Route::middleware(['web'])->group(function () {

    // PBI-10: Peta Sebaran Titik Air (Warga, Petugas, Admin yang sudah login)
    Route::middleware(['auth'])->group(function () {
        Route::get('/peta-titik-air', [WaterPointController::class, 'map'])->name('water-points.map');
        Route::get('/map/water-points', [WaterPointController::class, 'map'])->name('api.water-points.map');
    });

    // PBI-12: Portal Edukasi Air Bersih untuk Warga
    Route::get('/edukasi', [AnnouncementController::class, 'portalWarga'])->name('announcements.warga');
    Route::get('/edukasi/{id}', [AnnouncementController::class, 'show'])->name('announcements.warga.show');

    // Admin Panel (PBI-01 & PBI-12)
    Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
        Route::resource('water-points', WaterPointController::class);
        Route::resource('announcements', AnnouncementController::class);
    });
});
