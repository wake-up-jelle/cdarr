<?php

use App\Enums\AuthenticationRequired;
use App\Enums\LogLevel;
use App\Http\Integrations\Arr\ArrConnector;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('regenerates the API key to a new 32-character hex key', function () {
    $user = User::factory()->create();
    $before = '';

    $this->actingAs($user)
        ->get(route('settings.general.edit'))
        ->assertInertia(function (Assert $page) use (&$before): void {
            $before = (string) $page->toArray()['props']['apiKey'];
        });

    $this->actingAs($user)
        ->from(route('settings.general.edit'))
        ->post(route('settings.general.api-key.regenerate'))
        ->assertRedirect(route('settings.general.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    $this->actingAs($user)
        ->get(route('settings.general.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('apiKey', fn (string $after): bool => $after !== $before && strlen($after) === 32 && ctype_xdigit($after)),
        );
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

test('shares instance name and uses normalized application URL as default Cdarr URL', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('settings.general.edit'))
        ->put(route('settings.general.update'), [
            'instance_name' => 'Cdarr 4K',
            'application_url' => 'https://cdarr.example.com/',
            'authentication_required' => 'enabled',
            'username' => $user->username,
            'log_level' => 'debug',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->get(route('settings.arr.index', 'radarr'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('instanceName', 'Cdarr 4K')
            ->where('defaultCdarrUrl', 'https://cdarr.example.com'),
        );
});

test('applies certificate validation for local vs remote arr hosts and updates runtime logging config', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('settings.general.update'), [
            'authentication_required' => 'enabled',
            'username' => $user->username,
            'certificate_validation' => 'disabled_for_local_addresses',
            'log_level' => 'warning',
            'log_retention_days' => 30,
        ])
        ->assertSessionHasNoErrors();

    $localConnector = new ArrConnector('https://radarr:7878', 'key');
    $remoteConnector = new ArrConnector('https://radarr.example.com', 'key');

    expect($localConnector->config()->get('verify'))->toBeFalse()
        ->and($remoteConnector->config()->get('verify'))->toBeTrue()
        ->and(LogLevel::current())->toBe(LogLevel::Warning)
        ->and(config('logging.channels.daily.level'))->toBe('warning')
        ->and(config('logging.channels.daily.max_files'))->toBe(30);
});

test('rejects invalid CIDR ranges in trusted networks', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('settings.general.update'), [
            'authentication_required' => 'enabled',
            'username' => $user->username,
            'trusted_networks' => '172.17.0.1, not-a-cidr/99',
        ])
        ->assertSessionHasErrors('trusted_networks');
});
