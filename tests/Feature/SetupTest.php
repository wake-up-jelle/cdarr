<?php

use App\Enums\AuthenticationRequired;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('setup screen is rendered while no user exists', function () {
    $this->get(route('setup'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/Setup'));
});

test('setup creates the user, saves the authentication setting and logs in', function () {
    $response = $this->post(route('setup.store'), [
        'authentication_required' => 'disabled_for_local_addresses',
        'username' => 'jelle',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ]);

    $response->assertRedirect(route('activity.queue'));

    $user = User::sole();
    expect($user->username)->toBe('jelle')
        ->and(Hash::check('secret-password', $user->password))->toBeTrue()
        ->and(AuthenticationRequired::current())->toBe(AuthenticationRequired::DisabledForLocalAddresses);
    $this->assertAuthenticatedAs($user);
});

test('setup rejects an empty payload', function () {
    $this->post(route('setup.store'))
        ->assertSessionHasErrors(['authentication_required', 'username', 'password']);

    expect(User::count())->toBe(0);
});

test('setup rejects an unknown authentication option', function () {
    $this->post(route('setup.store'), [
        'authentication_required' => 'none',
        'username' => 'jelle',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertSessionHasErrors(['authentication_required' => 'The selected authentication required is invalid.']);
});

test('setup rejects a password that does not match its confirmation', function () {
    $this->post(route('setup.store'), [
        'authentication_required' => 'enabled',
        'username' => 'jelle',
        'password' => 'secret-password',
        'password_confirmation' => 'other-password',
    ])->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);
});

test('setup returns 404 once a user exists', function () {
    User::factory()->create();

    $this->get(route('setup'))->assertNotFound();
    $this->post(route('setup.store'), [
        'authentication_required' => 'enabled',
        'username' => 'intruder',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertNotFound();

    expect(User::count())->toBe(1);
});

test('setup with external authentication saves the setting without creating a user', function () {
    $this->post(route('setup.store'), [
        'authentication_required' => 'external',
    ])->assertRedirect(route('activity.queue'));

    expect(User::count())->toBe(0)
        ->and(AuthenticationRequired::current())->toBe(AuthenticationRequired::External);
    $this->get(route('activity.queue'))->assertOk();
    $this->get(route('setup'))->assertNotFound();
});
