<?php

namespace Tests\Browser;

use App\Models\AuditLog;
use App\Models\LaporanMasalahAir;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi07VerificationTest extends DuskTestCase
{
    public function testAdminCanAcceptAndAssignReportToActiveOfficer(): void
    {
        $scenario = $this->createScenario(withActiveOfficer: true);

        try {
            $this->browse(function (Browser $browser) use ($scenario): void {
                $browser->loginAs($scenario['admin'])
                    ->visit(route('reports.verification'))
                    ->assertSee($scenario['report']->kode_laporan)
                    ->click("button[onclick*='{$scenario['report']->kode_laporan}']")
                    ->waitFor('#verificationModal:not(.hidden)')
                    ->select('#officerSelect', (string) $scenario['activeOfficer']->id)
                    ->click('#btnSubmitVerifikasi')
                    ->waitForText('berhasil diterima dan ditugaskan')
                    ->assertSee('Ditugaskan')
                    ->assertSee($scenario['activeOfficer']->name);
            });

            $scenario['report']->refresh();
            $this->assertSame('Ditugaskan', $scenario['report']->status_laporan);
            $this->assertSame($scenario['activeOfficer']->id, $scenario['report']->petugas_id);
            $this->assertSame('Sedang', $scenario['report']->prioritas);
        } finally {
            $this->cleanupScenario($scenario);
        }
    }

    public function testAdminCanRejectReportWithAReason(): void
    {
        $scenario = $this->createScenario();

        try {
            $this->browse(function (Browser $browser) use ($scenario): void {
                $browser->loginAs($scenario['admin'])
                    ->visit(route('reports.verification'))
                    ->assertSee($scenario['report']->kode_laporan)
                    ->click("button[onclick*='{$scenario['report']->kode_laporan}']")
                    ->waitFor('#verificationModal:not(.hidden)')
                    ->click('input[name="keputusan"][value="ditolak"]')
                    ->type('#alasanPenolakanInput', 'Lokasi laporan berada di luar wilayah layanan.')
                    ->click('#btnSubmitVerifikasi')
                    ->waitForText('telah ditolak')
                    ->assertSee('Ditolak');
            });

            $scenario['report']->refresh();
            $this->assertSame('Ditolak', $scenario['report']->status_laporan);
            $this->assertSame('Lokasi laporan berada di luar wilayah layanan.', $scenario['report']->catatan_verifikasi);
            $this->assertNull($scenario['report']->petugas_id);
        } finally {
            $this->cleanupScenario($scenario);
        }
    }

    public function testAdminCannotAssignReportToInactiveOfficer(): void
    {
        $scenario = $this->createScenario(withInactiveOfficer: true);

        try {
            $this->browse(function (Browser $browser) use ($scenario): void {
                $browser->loginAs($scenario['admin'])
                    ->visit(route('reports.verification'))
                    ->assertSee($scenario['report']->kode_laporan)
                    ->click("button[onclick*='{$scenario['report']->kode_laporan}']")
                    ->waitFor('#verificationModal:not(.hidden)')
                    ->select('#officerSelect', (string) $scenario['inactiveOfficer']->id)
                    ->click('#btnSubmitVerifikasi')
                    ->waitForText('Petugas yang dipilih sedang nonaktif atau tidak valid.');
            });

            $scenario['report']->refresh();
            $this->assertSame('Menunggu', $scenario['report']->status_laporan);
            $this->assertNull($scenario['report']->petugas_id);
        } finally {
            $this->cleanupScenario($scenario);
        }
    }

    public function testVerificationPageShowsEmptyStateForAnUnmatchedSearch(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);
        $uniqueSearch = 'PBI07-NO-REPORT-' . Str::uuid();

        try {
            $this->browse(function (Browser $browser) use ($admin, $uniqueSearch): void {
                $browser->loginAs($admin)
                    ->visit(route('reports.verification', ['q' => $uniqueSearch]))
                    ->assertSee('Tidak ada laporan yang cocok')
                    ->assertSee('Hapus Filter');
            });
        } finally {
            $admin->delete();
        }
    }

    /** @return array<string, User|LaporanMasalahAir|null> */
    private function createScenario(bool $withActiveOfficer = false, bool $withInactiveOfficer = false): array
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);
        $owner = User::factory()->warga()->create(['is_active' => true]);
        $activeOfficer = $withActiveOfficer
            ? User::factory()->petugas()->create(['is_active' => true])
            : null;
        $inactiveOfficer = $withInactiveOfficer
            ? User::factory()->petugas()->create(['is_active' => false])
            : null;

        $report = LaporanMasalahAir::query()->create([
            'user_id' => $owner->id,
            'titik_air_id' => null,
            'kategori_masalah' => 'Air keruh',
            'wilayah' => 'RW PBI-07',
            'deskripsi' => 'Air terlihat keruh pada laporan uji PBI-07.',
            'lokasi' => [
                'latitude' => -6.2,
                'longitude' => 106.8,
                'alamat' => 'Lokasi uji PBI-07',
            ],
            'foto_laporan' => null,
            'tanggal_laporan' => now(),
            'status_laporan' => 'Menunggu',
        ]);

        return compact('admin', 'owner', 'activeOfficer', 'inactiveOfficer', 'report');
    }

    /** @param array<string, User|LaporanMasalahAir|null> $scenario */
    private function cleanupScenario(array $scenario): void
    {
        /** @var User $admin */
        $admin = $scenario['admin'];
        /** @var LaporanMasalahAir $report */
        $report = $scenario['report'];
        /** @var User $owner */
        $owner = $scenario['owner'];

        AuditLog::query()
            ->where('user_id', $admin->id)
            ->where('entitas', 'laporan_masalah_air')
            ->where('entitas_id', $report->kode_laporan)
            ->delete();

        $report->delete();
        $admin->delete();
        $owner->delete();
        $scenario['activeOfficer']?->delete();
        $scenario['inactiveOfficer']?->delete();
    }
}
