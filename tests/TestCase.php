<?php

namespace Tests;

use App\Models\Hotel;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Тести не залежать від зібраних Vite-ресурсів.
        $this->withoutVite();
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function user(): User
    {
        return User::factory()->create();
    }

    /**
     * Опублікований готель із типами номерів (capacity = сума quantity).
     *
     * @param  array<int, array<string, mixed>>  $rooms
     */
    protected function hotel(array $attributes = [], array $rooms = [['quantity' => 5, 'max_guests' => 2, 'price_per_night' => 2000]]): Hotel
    {
        return Hotel::factory()->withRooms($rooms)->create($attributes)->fresh(['rooms']);
    }
}
