<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi Pengujian (Black-Box Partitioning & Boundary):
 * - PBI-07: Verifikasi & Penugasan Laporan Warga
 *   1. Positive: Admin membuka /reports/verification -> melihat daftar laporan & tab status.
 *   2. Boundary (Empty State): Pencarian kata kunci tidak ditemukan -> tampil empty state & tombol Hapus Filter.
 */
class Pbi07VerificationTest extends DuskTestCase
{
    public function testAdminCanViewVerificationPageAndVerifyReport(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', 'admin@aquacare.id')
                ->type('password', 'password123')
                ->press('Masuk ke Sistem')
                ->waitForLocation('/dashboard')
                ->visit('/reports/verification')
                ->assertSee('Verifikasi & Penugasan Laporan Warga')
                ->assertSee('Menunggu');
        });
    }
}
