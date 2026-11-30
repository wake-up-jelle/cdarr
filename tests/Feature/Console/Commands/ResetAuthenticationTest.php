<?php

use App\Enums\AuthenticationRequired;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('removes the user, the authentication setting and every session so setup runs again', function () {
    User::factory()->create();
    DB::table('sessions')->insert(['id' => 'abc', 'payload' => '', 'last_activity' => time()]);

    AuthenticationRequired::External->save();

    $this->artisan('cdarr:reset-auth', ['--force' => true])->assertSuccessful();

    expect(User::count())->toBe(0)
        ->and(DB::table('sessions')->count())->toBe(0);
    $this->get(route('dashboard'))->assertRedirect(route('setup'));
});

test('keeps the user when the confirmation is declined', function () {
    User::factory()->create();

    $this->artisan('cdarr:reset-auth')
        ->expectsConfirmation('This removes the user and logs out every session. Continue?', 'no')
        ->assertFailed();

    expect(User::count())->toBe(1);
});
