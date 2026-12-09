<?php

namespace Database\Factories;

use App\Models\Hotel;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'hotel_id' => Hotel::factory(),
            'name' => fake()->randomElement(['Standard', 'Superior', 'Deluxe', 'Family', 'Suite']),
            'description' => fake()->sentence(8),
            'max_guests' => 2,
            'price_per_night' => fake()->numberBetween(12, 60) * 100,
            'quantity' => 5,
        ];
    }
}
