<?php

namespace App\Models;

use App\Enums\ConversionStatus;
use Database\Factories\ConversionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/**
 * @property int $id
 * @property string $path
 * @property ConversionStatus $status
 * @property array<int, string>|null $steps
 * @property string|null $command
 * @property float|null $duration
 * @property float|null $seconds_done
 * @property float|null $speed
 * @property bool $cancel_requested
 * @property string|null $output_path
 * @property string|null $recycled_path
 * @property string|null $error
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['path', 'status', 'steps', 'command', 'duration', 'seconds_done', 'speed', 'cancel_requested', 'output_path', 'recycled_path', 'error', 'started_at', 'finished_at'])]
class Conversion extends Model
{
    /** @use HasFactory<ConversionFactory> */
    use HasFactory;

    public function secondsLeft(): ?float
    {
        if ($this->duration === null || $this->seconds_done === null || ! $this->speed) {
            return null;
        }

        return max(0.0, $this->duration - $this->seconds_done) / $this->speed;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function finish(ConversionStatus $status, ?string $error = null, array $attributes = []): void
    {
        $this->update([
            ...$attributes,
            'status' => $status,
            'error' => $error,
            'finished_at' => now(),
        ]);
    }

    public function fileName(): string
    {
        return File::basename($this->path);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ConversionStatus::class,
            'steps' => 'array',
            'duration' => 'float',
            'seconds_done' => 'float',
            'speed' => 'float',
            'cancel_requested' => 'boolean',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
