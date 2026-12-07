<?php

namespace Database\Factories;

use App\Enums\SystemEventLevel;
use App\Models\SystemEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SystemEvent>
 */
class SystemEventFactory extends Factory
{
    protected $model = SystemEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level' => SystemEventLevel::Info,
            'component' => 'Application',
            'message' => fake()->sentence(),
            'context' => null,
            'exception' => null,
            'created_at' => now(),
        ];
    }

    public function warning(): static
    {
        return $this->state(['level' => SystemEventLevel::Warning]);
    }

    public function error(): static
    {
        return $this->state(['level' => SystemEventLevel::Error]);
    }
}
