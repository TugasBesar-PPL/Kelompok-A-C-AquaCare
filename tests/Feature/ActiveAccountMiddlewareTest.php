<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('an active warga can access an authenticated route and a warga route', function () {
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

    $this->actingAs($warga)
        ->get('/my-reports')
        ->assertOk();

    $this->get('/reports/create')->assertOk();
    $this->assertAuthenticatedAs($warga);
});

test('an admin can deactivate a warga and the warga session is logged out on its next request', function () {
    $warga = User::factory()->create([
        'role' => 'warga',
        'is_active' => true,
        'password' => Hash::make('password123'),
    ]);
    $admin = User::factory()->admin()->create(['is_active' => true]);

    $loginResponse = $this->post('/login', [
        'email' => $warga->email,
        'password' => 'password123',
    ]);
    $loginResponse->assertRedirect();

    $sessionCookieName = config('session.cookie');
    $sessionCookie = $loginResponse->getCookie($sessionCookieName)?->getValue();
    expect($sessionCookie)->not->toBeNull();

    // Keep the warga's real session cookie across the separate admin request.
    $this->withCookie($sessionCookieName, $sessionCookie)
        ->get('/my-reports')
        ->assertOk();

    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-status', $warga->id))
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', [
        'id' => $warga->id,
        'is_active' => false,
    ]);

    // actingAs() changes only the test guard. Forget it so this request must
    // resolve the still-present warga session from its cookie and database row.
    Auth::forgetGuards();
    Auth::shouldUse('web');

    $this->get('/my-reports')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('an inactive account is logged out and receives forbidden for an authenticated JSON route', function () {
    $warga = User::factory()->create(['role' => 'warga', 'is_active' => false]);

    $this->actingAs($warga)
        ->getJson('/my-reports')
        ->assertForbidden()
        ->assertJson(['message' => 'Akun telah dinonaktifkan.']);

    $this->assertGuest();
});

test('a guest can access the public education page', function () {
    $this->get('/edukasi')
        ->assertOk()
        ->assertViewIs('announcements.warga');

    $this->assertGuest();
});
