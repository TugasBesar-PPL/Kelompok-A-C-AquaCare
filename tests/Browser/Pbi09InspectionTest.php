<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi Pengujian (Black-Box Partitioning & Boundary):
 * - PBI-09: Penjadwalan Pemeriksaan Rutin
 *   1. Positive: Admin login -> buka /inspections -> lihat daftar jadwal & buka modal + Jadwal Baru.
 *   2. Negative (RBAC): Petugas login -> buka /inspections -> tombol + Jadwal Baru tidak tampil.
 */
class Pbi09InspectionTest extends DuskTestCase
{
    public function testAdminCanAccessInspectionsAndSeeCreateButton(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', 'admin@aquacare.id')
                ->type('password', 'password123')
                ->press('Masuk ke Sistem')
                ->waitForLocation('/dashboard')
                ->visit('/inspections')
                ->assertSee('Penjadwalan Pemeriksaan Rutin')
                ->assertSee('+ Jadwal Baru');
        });
    }

    public function testPetugasCannotSeeCreateScheduleButton(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', 'budi@aquacare.id')
                ->type('password', 'password123')
                ->press('Masuk ke Sistem')
                ->waitForLocation('/inspections')
                ->assertSee('Penjadwalan Pemeriksaan Rutin')
                ->assertDontSee('+ Jadwal Baru');
        });
    }
}
