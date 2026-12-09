<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $checkIn = now()->addDays(fake()->numberBetween(5, 40))->startOfDay();
        $nights = fake()->numberBetween(1, 5);

        return [
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'hotel_id' => fn (array $attributes) => Room::find($attributes['room_id'])->hotel_id,
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkIn->copy()->addDays($nights)->toDateString(),
            'guests' => 1,
            'nights' => $nights,
            'price_per_night' => fn (array $attributes) => Room::find($attributes['room_id'])->price_per_night,
            'total_price' => fn (array $attributes) => $attributes['nights'] * Room::find($attributes['room_id'])->price_per_night,
            'status' => Booking::STATUS_ACTIVE,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => Booking::STATUS_CANCELLED, 'cancelled_at' => now()]);
    }

    /** Період проживання [checkIn; checkOut). */
    public function between(string $checkIn, string $checkOut): static
    {
        $nights = (int) round((strtotime($checkOut) - strtotime($checkIn)) / 86400);

        return $this->state(fn () => ['check_in' => $checkIn, 'check_out' => $checkOut, 'nights' => $nights]);
    }
}
