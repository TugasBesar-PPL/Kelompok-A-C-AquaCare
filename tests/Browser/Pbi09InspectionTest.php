<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi Pengujian (Black-Box Partitioning & Boundary):
 * - PBI-09: Penjadwalan Pemeriksaan Rutin
 *   1. Positive: Admin membuka /inspections -> melihat daftar jadwal & tombol + Jadwal Baru.
 *   2. Negative (RBAC): Petugas membuka /inspections -> tombol + Jadwal Baru tidak tampil.
 */
class Pbi09InspectionTest extends DuskTestCase
{
    public function testAdminCanAccessInspectionsAndSeeCreateButton(): void
    {
        $admin = User::where('email', 'admin@aquacare.id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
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
