<?php

use App\Enums\ConversionStatus;
use App\Models\Conversion;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('shows the conversions that are still in the queue, with progress and time left', function () {
    $converting = Conversion::factory()->converting()->create(['path' => '/media/movie.mkv']);
    Conversion::factory()->create();
    Conversion::factory()->create(['status' => ConversionStatus::Done]);

    $this->get(route('activity.queue'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('activity/Queue')
            ->has('conversions', 2)
            ->where('conversions.0.id', $converting->id)
            ->where('conversions.0.fileName', 'movie.mkv')
            ->where('conversions.0.percent', 20)
            ->where('conversions.0.secondsLeft', 600)
            ->where('conversions.1.status', 'queued'),
        );
});

test('shows 100% progress without stale speed or time left while verifying or replacing', function () {
    Conversion::factory()->converting()->create(['status' => ConversionStatus::Verifying]);

    $this->get(route('activity.queue'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('conversions.0.percent', 100)
            ->where('conversions.0.speed', null)
            ->where('conversions.0.secondsLeft', null),
        );
});

test('removes a queued conversion straight away', function () {
    $conversion = Conversion::factory()->create();

    $this->post(route('activity.queue.cancel', $conversion))
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'success');

    expect($conversion->fresh()?->status)->toBe(ConversionStatus::Cancelled);
});

test('asks the encoder to stop a conversion that is running', function () {
    $conversion = Conversion::factory()->converting()->create();

    $this->post(route('activity.queue.cancel', $conversion))
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'success');

    expect($conversion->fresh()?->cancel_requested)->toBeTrue()
        ->and($conversion->fresh()?->status)->toBe(ConversionStatus::Converting);
});

test('does not cancel a conversion that is already verifying or replacing the original', function (ConversionStatus $status) {
    $conversion = Conversion::factory()->create(['status' => $status]);

    $this->post(route('activity.queue.cancel', $conversion))
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'warning');

    expect($conversion->fresh()?->status)->toBe($status)
        ->and($conversion->fresh()?->cancel_requested)->toBeFalse();
})->with([ConversionStatus::Verifying, ConversionStatus::Replacing]);

test('flashes an info toast when cancelling a conversion that already finished', function () {
    $conversion = Conversion::factory()->create(['status' => ConversionStatus::Done]);

    $this->post(route('activity.queue.cancel', $conversion))
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'info');

    expect($conversion->fresh()?->status)->toBe(ConversionStatus::Done);
});

test('guests can not see the queue', function () {
    auth()->logout();

    $this->get(route('activity.queue'))->assertRedirect(route('login'));
});
