<?php

namespace App\Models;

use App\Enums\ScheduledTask;
use Carbon\CarbonImmutable;
use Database\Factories\TaskRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property ScheduledTask $task
 * @property string $trigger
 * @property string $status
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $finished_at
 * @property int|null $duration_ms
 * @property string|null $message
 */
#[Fillable([
    'task',
    'trigger',
    'status',
    'started_at',
    'finished_at',
    'duration_ms',
    'message',
])]
class TaskRun extends Model
{
    /** @use HasFactory<TaskRunFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'task' => ScheduledTask::class,
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'duration_ms' => 'integer',
        ];
    }
}
