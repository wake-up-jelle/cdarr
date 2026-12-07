<?php

namespace Database\Factories;

use App\Enums\ScheduledTask;
use App\Models\TaskRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskRun>
 */
class TaskRunFactory extends Factory
{
    protected $model = TaskRun::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = now()->subSeconds(5);

        return [
            'task' => ScheduledTask::CheckHealth,
            'trigger' => 'scheduled',
            'status' => 'completed',
            'started_at' => $startedAt,
            'finished_at' => $startedAt->addMilliseconds(150),
            'duration_ms' => 150,
            'message' => null,
        ];
    }

    public function manual(): static
    {
        return $this->state(['trigger' => 'manual']);
    }

    public function failed(string $message = 'Task failed.'): static
    {
        return $this->state([
            'status' => 'failed',
            'message' => $message,
        ]);
    }
}
