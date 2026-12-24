<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

uses(RefreshDatabase::class);

function mockGoogleOAuthUser(string $email, string $name = 'Google User'): void
{
    $googleUser = Mockery::mock(SocialiteUser::class);
    $googleUser->shouldReceive('getEmail')->andReturn($email);
    $googleUser->shouldReceive('getName')->andReturn($name);

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->once()->andReturn($googleUser);

    Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
}

test('Google OAuth redirects each role to its available destination', function (string $role, string $route) {
    $email = "{$role}@example.test";
    $user = User::factory()->create([
        'email' => $email,
        'role' => $role,
        'is_active' => true,
    ]);
    mockGoogleOAuthUser($email);

    $this->get(route('google.callback'))
        ->assertRedirect(route($route));

    $this->assertAuthenticatedAs($user);
})->with([
    'admin' => ['admin', 'dashboard'],
    'petugas' => ['petugas', 'inspections.index'],
    'warga' => ['warga', 'announcements.warga'],
]);

test('inactive Google account is rejected and remains unauthenticated', function () {
    $email = 'inactive-google@example.test';
    User::factory()->create([
        'email' => $email,
        'role' => 'warga',
        'is_active' => false,
    ]);
    mockGoogleOAuthUser($email);

    $this->get(route('google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
