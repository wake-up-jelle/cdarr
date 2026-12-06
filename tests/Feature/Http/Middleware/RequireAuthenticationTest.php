<?php

use App\Enums\AuthenticationRequired;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('redirects to setup when no user exists', function () {
    $this->get(route('activity.queue'))->assertRedirect(route('setup'));
});

test('lets local requests in without logging in when disabled for local addresses', function (string $ip) {
    $user = User::factory()->create();
    AuthenticationRequired::DisabledForLocalAddresses->save();

    $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->get(route('activity.queue'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('canLogout', false));

    $this->assertAuthenticatedAs($user);
})->with([
    'loopback' => '127.0.0.1',
    'docker bridge' => '172.17.0.1',
    'home network' => '192.168.1.20',
    'ipv6 unique local' => 'fd00::1',
    'ipv4-mapped home network' => '::ffff:192.168.1.20',
]);

test('requires login for public addresses when disabled for local addresses', function (string $ip) {
    User::factory()->create();
    AuthenticationRequired::DisabledForLocalAddresses->save();

    $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->get(route('activity.queue'))
        ->assertRedirect(route('login'));
})->with([
    'public ipv4' => '8.8.8.8',
    'carrier-grade nat' => '100.64.0.1',
    'ipv4-mapped public' => '::ffff:8.8.8.8',
    'teredo tunnel' => '2001:0:4136:e378::1',
    'public ipv6' => '2a00:1450:4001::1',
]);

test('requires login for proxied requests even from a local address', function () {
    User::factory()->create();
    AuthenticationRequired::DisabledForLocalAddresses->save();

    $this->withServerVariables(['REMOTE_ADDR' => '172.17.0.1'])
        ->withHeader('X-Forwarded-For', '8.8.8.8')
        ->get(route('activity.queue'))
        ->assertRedirect(route('login'));
});

test('requires login for local addresses when authentication is enabled', function () {
    User::factory()->create();
    AuthenticationRequired::Enabled->save();

    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.20'])
        ->get(route('activity.queue'))
        ->assertRedirect(route('login'));
});

test('lets every request in without a user when authentication is external', function () {
    AuthenticationRequired::External->save();

    $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
        ->withHeader('X-Forwarded-For', '8.8.4.4')
        ->get(route('activity.queue'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('canLogout', false));

    $this->assertAuthenticated();
    expect(User::count())->toBe(0);
});

test('logging out works when authentication is external', function () {
    AuthenticationRequired::External->save();

    $this->post(route('logout'))->assertRedirect('/');
});

test('allows logging out when the user signed in with a session', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('activity.queue'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('canLogout', true));
});
