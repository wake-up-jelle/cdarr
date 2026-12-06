<?php

namespace Database\Factories;

use App\Enums\ConversionStatus;
use App\Models\Conversion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversion>
 */
class ConversionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => '/data/media/movies/'.fake()->unique()->slug(3).'.mkv',
            'status' => ConversionStatus::Queued,
        ];
    }

    public function converting(): static
    {
        return $this->state([
            'status' => ConversionStatus::Converting,
            'started_at' => now(),
            'duration' => 3000.0,
            'seconds_done' => 600.0,
            'speed' => 4.0,
        ]);
    }
}
