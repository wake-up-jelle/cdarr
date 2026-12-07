<?php

namespace App\Actions;

use App\Enums\ScheduledTask;
use App\Models\TaskRun;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final readonly class RunScheduledTask
{
    public function handle(ScheduledTask $task, string $trigger = 'manual'): TaskRun
    {
        $run = TaskRun::query()->create([
            'task' => $task,
            'trigger' => $trigger,
            'status' => 'running',
            'started_at' => now(),
        ]);

        $startedNs = hrtime(true);

        try {
            $exitCode = Artisan::call($task->command());
            $output = trim(Artisan::output());
            $durationMs = (int) round((hrtime(true) - $startedNs) / 1_000_000);

            $run->update([
                'status' => $exitCode === 0 ? 'completed' : 'failed',
                'finished_at' => now(),
                'duration_ms' => max(0, $durationMs),
                'message' => $output !== '' ? Str::limit($output, 1000) : null,
            ]);

            if ($exitCode !== 0) {
                Log::warning("Scheduled task {$task->label()} exited with code {$exitCode}.", [
                    'task' => $task->value,
                    'trigger' => $trigger,
                ]);
            }
        } catch (Throwable $exception) {
            $durationMs = (int) round((hrtime(true) - $startedNs) / 1_000_000);

            $run->update([
                'status' => 'failed',
                'finished_at' => now(),
                'duration_ms' => max(0, $durationMs),
                'message' => Str::limit($exception->getMessage(), 1000),
            ]);

            Log::error("Scheduled task {$task->label()} failed: {$exception->getMessage()}", [
                'task' => $task->value,
                'trigger' => $trigger,
                'exception' => $exception,
            ]);
        }

        return $run->refresh();
    }
}
