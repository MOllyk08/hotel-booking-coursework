<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Hotel;
use App\Models\User;
use App\Services\AvailabilityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Розділ 8 методички: демонстраційні дані відтворюються сідерами.
 */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_meets_assignment_requirements(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertGreaterThanOrEqual(2, User::where('role', 'user')->count());
        $this->assertGreaterThanOrEqual(3, Category::count());
        $this->assertGreaterThanOrEqual(15, Hotel::count());
        $this->assertGreaterThanOrEqual(12, Hotel::published()->count());
        $this->assertGreaterThanOrEqual(10, Booking::active()->count());
        $this->assertGreaterThanOrEqual(2, Booking::cancelled()->count());

        // Готель, у якому всі місця зайняті на весь сезон.
        $full = Hotel::where('slug', 'glamping-stars')->firstOrFail();
        $free = app(AvailabilityService::class)->freeRoomsTotal($full, $full->starts_at->copy()->startOfDay(), $full->ends_at->copy()->startOfDay());
        $this->assertSame(0, $free);
        $this->assertSame($full->capacity, $full->activeBookings()->count());

        Storage::disk('public')->assertExists($full->image_path);
    }
}
