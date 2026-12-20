<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi Pengujian (Black-Box Partitioning & Boundary) — PBI-16: Prioritas dan Pencarian Laporan
 * 1. Positive: Admin login -> buka /reports/priority-sla -> melihat kartu ringkasan & daftar laporan.
 * 2. Filter & Pencarian: Filter berdasarkan status_sla, prioritas, kategori, wilayah, dan kata kunci q.
 * 3. Atur SLA: Buka modal Atur SLA -> ubah durasi_jam -> simpan.
 * 4. Eskalasi Otomatis: Klik tombol Jalankan Eskalasi Otomatis -> tampil pesan evaluasi selesai.
 * 5. Deteksi Duplikat: Buka tab Deteksi Duplikat -> tampil kelompok duplikat atau empty state.
 */
class Pbi16PrioritySearchTest extends DuskTestCase
{
    public function testAdminCanViewPrioritySlaDashboardAndSummaryCards(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', 'admin@aquacare.id')
                ->type('password', 'password123')
                ->press('Masuk ke Sistem')
                ->waitForLocation('/dashboard')
                ->visit('/reports/priority-sla')
                ->assertSee('Manajemen Prioritas, SLA')
                ->assertSee('Total Terlambat')
                ->assertSee('Mendekati Tenggat')
                ->assertSee('Aman')
                ->assertSee('Potensi Duplikat');
        });
    }

    public function testAdminCanFilterAndResetOnPrioritySlaPage(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/reports/priority-sla?status_sla=terlambat&prioritas=Tinggi&q=TidakAdaData')
                ->assertSee('Reset Filter')
                ->assertSee('Tidak ada laporan aktif yang sesuai dengan filter.')
                ->clickLink('Reset Filter')
                ->assertPathIs('/reports/priority-sla');
        });
    }

    public function testAdminCanOpenSlaRulesModalAndRunAutoEscalation(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/reports/priority-sla')
                ->press('Atur SLA')
                ->waitFor('#slaRulesModal:not(.hidden)')
                ->assertSee('Pengaturan Aturan SLA')
                ->click('#slaRulesModal button[onclick="closeSlaRulesModal()"]')
                ->press('Jalankan Eskalasi Otomatis')
                ->assertSee('Evaluasi selesai:');
        });
    }

    public function testAdminCanSwitchToDuplicatesTab(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/reports/priority-sla')
                ->clickLink('Deteksi Duplikat')
                ->assertPathIs('/reports/priority-sla')
                ->assertQueryStringHas('tab', 'duplicates');
        });
    }
}
