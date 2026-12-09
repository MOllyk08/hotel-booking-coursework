<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Демонстраційний набір даних для захисту курсової роботи.
 * Відтворюється командою: php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            AmenitySeeder::class,
            HotelSeeder::class,
            BookingSeeder::class,
        ]);
    }
}
