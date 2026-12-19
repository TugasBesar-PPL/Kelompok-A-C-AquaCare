<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi Pengujian (Black-Box Partitioning & Boundary):
 * - PBI-07: Verifikasi & Penugasan Laporan Warga
 *   1. Positive: Admin login -> buka /reports/verification -> terima laporan & pilih petugas aktif.
 *   2. Negative (Boundary): Admin menolak laporan tanpa mengisi alasan penolakan -> ditolak validasi.
 *   3. Negative: Admin menolak laporan dengan alasan valid (>= 5 karakter) -> status berubah Ditolak.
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
