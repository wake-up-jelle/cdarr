<?php

use App\Enums\AuthenticationRequired;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

test('login screen can be rendered', function () {
    User::factory()->create();

    $response = $this->get(route('login'));

    $response->assertOk();
});

test('login screen redirects to setup when no user exists', function () {
    $response = $this->get(route('login'));

    $response->assertRedirect(route('setup'));
});

test('users can authenticate with their username', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect('/');

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [Str::lower($user->username), '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});

test('login screen redirects to the dashboard when authentication is external', function () {
    AuthenticationRequired::External->save();

    $this->get(route('login'))->assertRedirect(route('dashboard'));
});
