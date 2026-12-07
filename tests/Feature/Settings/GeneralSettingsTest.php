<?php

use App\Actions\EnsureApiKey;
use App\Enums\AuthenticationRequired;
use App\Enums\LogLevel;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('general settings page shows the current security settings and API key', function () {
    $user = User::factory()->create();
    AuthenticationRequired::DisabledForLocalAddresses->save();

    $this->actingAs($user)
        ->get(route('settings.general.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/General')
            ->where('username', $user->username)
            ->where('authenticationRequired', 'disabled_for_local_addresses')
            ->where('apiKey', fn (string $key): bool => strlen($key) === 32 && ctype_xdigit($key)),
        );

    $generated = app(EnsureApiKey::class)->handle();

    $this->actingAs($user)
        ->get(route('settings.general.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('apiKey', $generated));
});

test('regenerates the API key', function () {
    $user = User::factory()->create();
    $before = app(EnsureApiKey::class)->handle();

    $this->actingAs($user)
        ->from(route('settings.general.edit'))
        ->post(route('settings.general.api-key.regenerate'))
        ->assertRedirect(route('settings.general.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    $after = app(EnsureApiKey::class)->handle();

    expect($after)->not->toBe($before)
        ->and(strlen($after))->toBe(32);
});

test('guests can not regenerate the API key', function () {
    User::factory()->create();
    $before = app(EnsureApiKey::class)->handle();

    $this->post(route('settings.general.api-key.regenerate'))
        ->assertRedirect(route('login'));

    expect(app(EnsureApiKey::class)->handle())->toBe($before);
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
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('guests can not change settings', function () {
    User::factory()->create();

    $this->put(route('settings.general.update'), [
        'authentication_required' => 'disabled_for_local_addresses',
    ])->assertRedirect(route('login'));

    expect(AuthenticationRequired::current())->toBe(AuthenticationRequired::Enabled);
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
        ])->assertSessionHasNoErrors();

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue()
        ->and(AuthenticationRequired::current())->toBe(AuthenticationRequired::External);
});

test('settings reject a new password that does not match its confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('settings.general.update'), [
            'authentication_required' => 'enabled',
            'username' => $user->username,
            'password' => 'new-password',
            'password_confirmation' => 'other-password',
        ])
        ->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('general settings defaults log level to debug and updates it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.general.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('logLevel', 'debug')
            ->has('logLevelOptions', 3),
        );

    $this->actingAs($user)
        ->from(route('settings.general.edit'))
        ->put(route('settings.general.update'), [
            'authentication_required' => 'enabled',
            'username' => $user->username,
            'log_level' => 'warning',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.general.edit'));

    expect(LogLevel::current())->toBe(LogLevel::Warning)
        ->and(config('logging.channels.daily.level'))->toBe('warning')
        ->and(config('logging.channels.stderr.level'))->toBe('warning');
});

test('settings reject an invalid log level', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('settings.general.update'), [
            'authentication_required' => 'enabled',
            'username' => $user->username,
            'log_level' => 'verbose',
        ])
        ->assertSessionHasErrors(['log_level']);

    expect(LogLevel::current())->toBe(LogLevel::Debug);
});
