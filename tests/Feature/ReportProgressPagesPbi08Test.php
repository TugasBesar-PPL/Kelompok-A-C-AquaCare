<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('petugas can open the assigned tasks page and it is wired to the PBI-08 list API', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

    $this->actingAs($petugas)
        ->get(route('petugas.tasks.index'))
        ->assertOk()
        ->assertSee('Tugas Saya')
        ->assertSee('id="openMobileSidebar"', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('id="mobileSidebarOverlay"', false)
        ->assertSee("event.key === 'Escape'", false)
        ->assertSee(str_replace('/', '\\/', route('petugas.reports.index')), false)
        ->assertSee(str_replace('/', '\\/', route('petugas.tasks.show', ['id' => '__report_id__'])), false);
});

test('petugas can open the report handling page and it is wired to the scoped API endpoints', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
    $reportId = 123;

    $this->actingAs($petugas)
        ->get(route('petugas.tasks.show', $reportId))
        ->assertOk()
        ->assertSee('Detail Penanganan Laporan')
        ->assertSee(str_replace('/', '\\/', route('petugas.reports.show', $reportId)), false)
        ->assertSee(str_replace('/', '\\/', route('petugas.reports.progress.update', $reportId)), false)
        ->assertSee('X-CSRF-TOKEN', false)
        ->assertSee('_method', false)
        ->assertSee('FormData(form)', false)
        ->assertSee("method: 'POST'", false)
        ->assertSee('response.status === 422', false)
        ->assertSee('URL.createObjectURL', false);
});

test('guests and warga cannot open the assigned tasks or report handling pages', function () {
    $indexUrl = route('petugas.tasks.index');
    $detailUrl = route('petugas.tasks.show', 123);

    $this->get($indexUrl)->assertRedirect(route('login'));
    $this->get($detailUrl)->assertRedirect(route('login'));

    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
    $this->actingAs($warga)->get($indexUrl)->assertForbidden();
    $this->actingAs($warga)->get($detailUrl)->assertForbidden();
});
