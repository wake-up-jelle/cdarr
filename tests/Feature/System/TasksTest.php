<?php

use App\Actions\PruneSystemEvents;
use App\Enums\ScheduledTask;
use App\Models\SystemEvent;
use App\Models\TaskRun;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('guests can not view or run tasks', function () {
    auth()->logout();

    $this->get(route('system.tasks'))->assertRedirect(route('login'));
    $this->post(route('system.tasks.run', ScheduledTask::PruneEvents->value))->assertRedirect(route('login'));

    expect(TaskRun::query()->count())->toBe(0);
});

test('lists scheduled tasks with their last execution and recent runs', function () {
    $run = TaskRun::factory()->manual()->create([
        'task' => ScheduledTask::CheckHealth,
        'duration_ms' => 240,
    ]);

    $this->get(route('system.tasks'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('system/Tasks')
            ->has('scheduled', count(ScheduledTask::cases()))
            ->where('scheduled.0.key', ScheduledTask::CheckHealth->value)
            ->where('scheduled.0.name', 'Check Health')
            ->where('scheduled.0.interval', '6 hours')
            ->where('scheduled.0.lastDurationMs', 240)
            ->where('scheduled.1.lastExecution', null)
            ->has('recentRuns', 1)
            ->where('recentRuns.0.id', $run->id)
            ->where('recentRuns.0.trigger', 'manual'),
        );
});

test('runs a scheduled task manually and records the execution', function () {
    SystemEvent::factory()->create(['created_at' => now()->subDays(45)]);

    $this->from(route('system.tasks'))
        ->post(route('system.tasks.run', ScheduledTask::PruneEvents->value))
        ->assertRedirect(route('system.tasks'))
        ->assertInertiaFlash('toast.type', 'success');

    $run = TaskRun::query()->sole();

    expect($run->task)->toBe(ScheduledTask::PruneEvents)
        ->and($run->trigger)->toBe('manual')
        ->and($run->status)->toBe('completed')
        ->and($run->finished_at)->not->toBeNull()
        ->and($run->duration_ms)->toBeGreaterThanOrEqual(0)
        ->and(SystemEvent::query()->count())->toBe(0);
});

test('returns 404 when trying to run an unknown task', function () {
    $this->post(route('system.tasks.run', 'not_a_real_task'))
        ->assertNotFound();
});

test('run-task artisan command records scheduled runs and rejects unknown tasks', function () {
    $this->artisan('cdarr:run-task prune_events --scheduled')
        ->assertSuccessful();

    $run = TaskRun::query()->sole();

    expect($run->task)->toBe(ScheduledTask::PruneEvents)
        ->and($run->trigger)->toBe('scheduled')
        ->and($run->status)->toBe('completed');

    $this->artisan('cdarr:run-task nope')
        ->assertFailed();
});

test('housekeeping prunes old task runs', function () {
    TaskRun::factory()->create(['started_at' => now()->subDays(45)]);
    $recent = TaskRun::factory()->create(['started_at' => now()->subDay()]);

    app(PruneSystemEvents::class)->handle(maxDays: 30);

    expect(TaskRun::query()->pluck('id')->all())->toBe([$recent->id]);
});
