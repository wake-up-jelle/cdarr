<?php

namespace Database\Factories;

use App\Enums\ArrType;
use App\Models\ArrConnection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArrConnection>
 */
class ArrConnectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ArrType::Radarr,
            'name' => fake()->unique()->words(2, true),
            'url' => 'http://radarr:7878',
            'api_key' => fake()->md5(),
            'api_version' => 'v3',
            'enabled' => true,
        ];
    }

    public function sonarr(): static
    {
        return $this->state(['type' => ArrType::Sonarr, 'url' => 'http://sonarr:8989']);
    }
}
