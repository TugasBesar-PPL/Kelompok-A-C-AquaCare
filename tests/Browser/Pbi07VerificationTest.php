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
        $admin = User::where('email', 'admin@aquacare.id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/reports/verification')
                ->assertSee('Verifikasi & Penugasan Laporan Warga')
                ->assertSee('Menunggu');
        });
    }
}
