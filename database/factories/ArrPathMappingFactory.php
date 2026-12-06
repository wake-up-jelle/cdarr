<?php

namespace Database\Factories;

use App\Models\ArrConnection;
use App\Models\ArrPathMapping;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArrPathMapping>
 */
class ArrPathMappingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'arr_connection_id' => ArrConnection::factory(),
            'remote_path' => '/movies',
            'local_path' => '/data/movies',
        ];
    }
}
