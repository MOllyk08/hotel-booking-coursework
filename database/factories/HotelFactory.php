<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Фабрика готелів для тестів. Стан withRooms() створює типи номерів
 * і встановлює capacity як суму їх кількості.
 *
 * @extends Factory<Hotel>
 */
class HotelFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Готель '.fake()->unique()->lastName().' '.fake()->numberBetween(1, 999);

        return [
            'category_id' => Category::factory(),
            'created_by' => User::factory()->admin(),
            'title' => $title,
            'city' => fake()->randomElement(['Київ', 'Львів', 'Одеса', 'Буковель', 'Ужгород']),
            'address' => 'вул. '.fake()->lastName().', '.fake()->numberBetween(1, 120),
            'stars' => fake()->numberBetween(2, 5),
            'short_description' => fake()->sentence(10),
            'description' => fake()->paragraphs(3, true),
            'starts_at' => now()->addDays(3)->setTime(14, 0),
            'ends_at' => now()->addMonths(6)->setTime(12, 0),
            'check_in_time' => '14:00',
            'check_out_time' => '12:00',
            'capacity' => 10,
            'image_path' => null,
            'status' => Hotel::STATUS_PUBLISHED,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => Hotel::STATUS_DRAFT]);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => Hotel::STATUS_ARCHIVED]);
    }

    /** Сезон уже розпочався (готель працює зараз). */
    public function open(): static
    {
        return $this->state(fn () => ['starts_at' => now()->subMonth()->setTime(14, 0)]);
    }

    /**
     * @param  array<int, array{name?:string, quantity?:int, max_guests?:int, price_per_night?:int}>  $rooms
     */
    public function withRooms(array $rooms = [['quantity' => 10]]): static
    {
        return $this->afterCreating(function (Hotel $hotel) use ($rooms) {
            foreach ($rooms as $i => $room) {
                Room::factory()->for($hotel)->create($room + ['name' => 'Тип '.($i + 1)]);
            }
            $hotel->forceFill(['capacity' => $hotel->rooms()->sum('quantity')])->save();
        });
    }
}
