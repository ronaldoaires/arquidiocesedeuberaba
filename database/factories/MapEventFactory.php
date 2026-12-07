<?php

namespace Database\Factories;

use App\Models\MapEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MapEvent>
 */
class MapEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'organizer_name' => fake()->company(),
            'category' => 'Outro',
            'description' => fake()->paragraph(),
            'starts_at' => now('America/Sao_Paulo')->addDay(),
            'ends_at' => now('America/Sao_Paulo')->addDay()->addHours(2),
            'venue_name' => 'Local do evento',
            'address' => 'Praça Rui Barbosa, Centro',
            'city' => 'Uberaba',
            'state' => 'MG',
            'latitude' => -19.7477,
            'longitude' => -47.9319,
            'is_active' => true,
            'is_featured' => false,
        ];
    }
}
