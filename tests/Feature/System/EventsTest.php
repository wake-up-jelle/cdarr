<?php

use App\Actions\PruneSystemEvents;
use App\Enums\SystemEventLevel;
use App\Models\SystemEvent;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('guests can not view or clear events', function () {
    auth()->logout();
    SystemEvent::factory()->create();

    $this->get(route('system.events'))->assertRedirect(route('login'));
    $this->delete(route('system.events.clear'))->assertRedirect(route('login'));

    expect(SystemEvent::query()->count())->toBe(1);
});

test('records info, warning, and error logs in system events while skipping debug logs', function () {
    Log::debug('Ignored debug noise');
    Log::info('Conversion finished', ['component' => 'ProcessConversion', 'file' => 'Movie.mp4']);
    Log::warning('Low disk space', ['component' => 'CheckFreeDiskSpace']);
    Log::error('Boom', ['exception' => new RuntimeException('Something broke')]);

    $events = SystemEvent::query()->orderBy('id')->get();

    expect($events)->toHaveCount(3)
        ->and($events[0]->level)->toBe(SystemEventLevel::Info)
        ->and($events[0]->component)->toBe('ProcessConversion')
        ->and($events[0]->message)->toBe('Conversion finished')
        ->and($events[0]->context)->toBe(['file' => 'Movie.mp4'])
        ->and($events[1]->level)->toBe(SystemEventLevel::Warning)
        ->and($events[1]->component)->toBe('CheckFreeDiskSpace')
        ->and($events[2]->level)->toBe(SystemEventLevel::Error)
        ->and($events[2]->exception)->toContain('RuntimeException: Something broke');
});

test('lists events newest first and filters by level', function () {
    $older = SystemEvent::factory()->create([
        'level' => SystemEventLevel::Info,
        'component' => 'HandleArrWebhook',
        'message' => 'Older info',
        'created_at' => now()->subMinutes(10),
    ]);
    $newer = SystemEvent::factory()->warning()->create([
        'component' => 'RescanArrItem',
        'message' => 'Newer warning',
        'created_at' => now(),
    ]);

    $this->get(route('system.events'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('system/Events')
            ->where('levelFilter', null)
            ->has('events.data', 2)
            ->where('events.data.0.id', $newer->id)
            ->where('events.data.1.id', $older->id),
        );

    $this->get(route('system.events', ['level' => 'warning']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('levelFilter', 'warning')
            ->has('events.data', 1)
            ->where('events.data.0.id', $newer->id),
        );

    $this->get(route('system.events', ['level' => 'bogus']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('levelFilter', null)
            ->has('events.data', 2),
        );
});

test('clears all recorded events', function () {
    SystemEvent::factory()->count(3)->create();

    $this->from(route('system.events'))
        ->delete(route('system.events.clear'))
        ->assertRedirect(route('system.events'))
        ->assertInertiaFlash('toast.type', 'success');

    expect(SystemEvent::query()->count())->toBe(0);
});

test('prunes old events by age and row limit', function () {
    $expired = SystemEvent::factory()->create(['created_at' => now()->subDays(45)]);
    $recent = SystemEvent::factory()->count(4)->create(['created_at' => now()->subDay()]);

    $deleted = app(PruneSystemEvents::class)->handle(maxDays: 30, maxRows: 2);

    expect($deleted)->toBe(3)
        ->and(SystemEvent::query()->pluck('id')->all())->toEqualCanonicalizing([
            $recent[2]->id,
            $recent[3]->id,
        ])
        ->and(SystemEvent::query()->whereKey($expired->id)->exists())->toBeFalse();
});

test('prune events artisan command runs cleanly', function () {
    SystemEvent::factory()->create(['created_at' => now()->subDays(40)]);
    SystemEvent::factory()->create(['created_at' => now()]);

    $this->artisan('cdarr:prune-events')
        ->expectsOutput('Pruned 1 old event(s).')
        ->assertSuccessful();

    expect(SystemEvent::query()->count())->toBe(1);
});
