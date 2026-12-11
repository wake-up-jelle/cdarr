<?php

use App\Enums\AuthenticationRequired;
use App\Models\User;

test('login screen redirects to setup when no user exists', function () {
    $this->get(route('login'))->assertRedirect(route('setup'));
});

test('users can authenticate with their username', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('activity.queue', absolute: false));
});

test('login screen redirects to the queue when authentication is external', function () {
    AuthenticationRequired::External->save();

    $this->get(route('login'))->assertRedirect(route('activity.queue'));
});
