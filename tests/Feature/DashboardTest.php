<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    User::factory()->create();

    $response = $this->get(route('home'));
    $response->assertRedirect(route('login'));
});

test('authenticated users are redirected to the activity queue', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('home'));
    $response->assertRedirect(route('activity.queue'));
});
