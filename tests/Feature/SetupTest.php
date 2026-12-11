<?php

use App\Enums\AuthenticationRequired;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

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
