<?php

use App\Enums\AuthenticationRequired;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('general settings page shows the current security settings', function () {
    $user = User::factory()->create();
    AuthenticationRequired::DisabledForLocalAddresses->save();

    $this->actingAs($user)
        ->get(route('settings.general.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/General')
            ->where('username', $user->username)
            ->where('authenticationRequired', 'disabled_for_local_addresses'),
        );
});

test('settings update the username, password and authentication setting', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('settings.general.edit'))
        ->put(route('settings.general.update'), [
            'authentication_required' => 'disabled_for_local_addresses',
            'username' => 'renamed',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'current_password' => 'password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.general.edit'));

    $user->refresh();
    expect($user->username)->toBe('renamed')
        ->and(Hash::check('new-password', $user->password))->toBeTrue()
        ->and(AuthenticationRequired::current())->toBe(AuthenticationRequired::DisabledForLocalAddresses);
});

test('an empty new password keeps the current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('settings.general.update'), [
            'authentication_required' => 'enabled',
            'username' => $user->username,
            'password' => '',
            'password_confirmation' => '',
            'current_password' => 'password',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('settings are not saved with a wrong current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('settings.general.update'), [
            'authentication_required' => 'disabled_for_local_addresses',
            'username' => 'renamed',
            'current_password' => 'wrong-password',
        ])
        ->assertSessionHasErrors(['current_password' => 'The password is incorrect.']);

    expect($user->refresh()->username)->not->toBe('renamed')
        ->and(AuthenticationRequired::current())->toBe(AuthenticationRequired::Enabled);
});

test('guests can not change settings', function () {
    User::factory()->create();

    $this->put(route('settings.general.update'), [
        'authentication_required' => 'disabled_for_local_addresses',
    ])->assertRedirect(route('login'));

    expect(AuthenticationRequired::current())->toBe(AuthenticationRequired::Enabled);
});

test('settings can be saved without a current password when authentication is external', function () {
    AuthenticationRequired::External->save();

    $this->put(route('settings.general.update'), [
        'authentication_required' => 'external',
    ])->assertSessionHasNoErrors();
});

test('switching away from external requires a username and password when none exist', function () {
    AuthenticationRequired::External->save();

    $this->put(route('settings.general.update'), [
        'authentication_required' => 'enabled',
    ])->assertSessionHasErrors(['username', 'password']);

    expect(AuthenticationRequired::current())->toBe(AuthenticationRequired::External);
});

test('switching away from external creates the user and logs it in', function () {
    AuthenticationRequired::External->save();

    $this->put(route('settings.general.update'), [
        'authentication_required' => 'enabled',
        'username' => 'jelle',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertSessionHasNoErrors();

    $user = User::sole();
    expect($user->username)->toBe('jelle')
        ->and(AuthenticationRequired::current())->toBe(AuthenticationRequired::Enabled);
    $this->assertAuthenticatedAs($user);
});

test('switching to external keeps the existing credentials', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('settings.general.update'), [
            'authentication_required' => 'external',
            'current_password' => 'password',
        ])->assertSessionHasNoErrors();

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue()
        ->and(AuthenticationRequired::current())->toBe(AuthenticationRequired::External);
});
