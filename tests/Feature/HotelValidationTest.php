<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Сценарій 13 та етап 6: серверна валідація форми готелю за єдиними правилами.
 */
class HotelValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function valid(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Коректна назва',
            'category_id' => Category::factory()->create()->id,
            'stars' => 3,
            'short_description' => 'Короткий опис готелю.',
            'description' => str_repeat('Опис готелю. ', 3),
            'city' => 'Львів',
            'address' => 'пл. Ринок, 1',
            'starts_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addMonths(2)->format('Y-m-d\TH:i'),
            'check_in_time' => '14:00',
            'check_out_time' => '11:00',
            'status' => 'draft',
            'rooms' => [['name' => 'Standard', 'max_guests' => 2, 'price_per_night' => 1500, 'quantity' => 3]],
            'image' => UploadedFile::fake()->image('a.jpg'),
        ], $overrides);
    }

    public function test_invalid_data_is_rejected_with_errors_and_old_input(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.hotels.create'))
            ->post(route('admin.hotels.store'), $this->valid([
                'title' => 'Хм',                       // менше 5 символів
                'description' => 'Закоротко',          // менше 20 символів
                'category_id' => 9999,                 // не існує
                'starts_at' => now()->subDay()->format('Y-m-d\TH:i'), // минула дата
                'ends_at' => now()->subDays(2)->format('Y-m-d\TH:i'), // раніше за початок
            ]))
            ->assertRedirect(route('admin.hotels.create'))
            ->assertSessionHasErrors(['title', 'description', 'category_id', 'starts_at', 'ends_at'])
            ->assertSessionHasInput('title', 'Хм');

        $this->assertDatabaseCount('hotels', 0);
    }

    public function test_title_longer_than_150_is_rejected(): void
    {
        $this->actingAs($this->admin())->post(route('admin.hotels.store'), $this->valid(['title' => str_repeat('а', 151)]))
            ->assertSessionHasErrors('title');
    }

    public function test_capacity_must_be_between_1_and_10000(): void
    {
        $this->actingAs($this->admin())->post(route('admin.hotels.store'), $this->valid([
            'rooms' => [
                ['name' => 'A', 'max_guests' => 2, 'price_per_night' => 1000, 'quantity' => 1000],
                ...array_fill(0, 11, ['name' => 'B', 'max_guests' => 2, 'price_per_night' => 1000, 'quantity' => 1000]),
            ],
        ]))->assertSessionHasErrors('capacity');

        $this->actingAs($this->admin())->post(route('admin.hotels.store'), $this->valid(['rooms' => []]))
            ->assertSessionHasErrors('rooms');
    }

    public function test_image_type_and_size_are_checked_on_server(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.hotels.store'), $this->valid([
            'image' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('image');

        $this->actingAs($admin)->post(route('admin.hotels.store'), $this->valid([
            'image' => UploadedFile::fake()->image('big.jpg')->size(3000),
        ]))->assertSessionHasErrors('image');

        $this->actingAs($admin)->post(route('admin.hotels.store'), $this->valid([
            'image' => UploadedFile::fake()->image('animation.gif'),
        ]))->assertSessionHasErrors('image');

        $this->assertDatabaseCount('hotels', 0);
    }

    public function test_unchanged_past_start_date_can_be_saved_on_edit(): void
    {
        $hotel = $this->hotel(['starts_at' => now()->subMonth()->setTime(14, 0)]);

        $this->actingAs($this->admin())->put(route('admin.hotels.update', $hotel), $this->valid([
            'category_id' => $hotel->category_id,
            'starts_at' => $hotel->starts_at->format('Y-m-d\TH:i'),
            'image' => null,
            'rooms' => $hotel->rooms->map(fn ($r) => $r->only(['id', 'name', 'max_guests', 'price_per_night', 'quantity']))->all(),
        ]))->assertSessionHasNoErrors();
    }

    public function test_changed_start_date_in_past_is_rejected_on_edit(): void
    {
        $hotel = $this->hotel();

        $this->actingAs($this->admin())->put(route('admin.hotels.update', $hotel), $this->valid([
            'category_id' => $hotel->category_id,
            'starts_at' => now()->subDays(3)->format('Y-m-d\TH:i'),
            'image' => null,
        ]))->assertSessionHasErrors('starts_at');
    }

    public function test_capacity_cannot_be_reduced_below_active_bookings(): void
    {
        $hotel = $this->hotel([], [['quantity' => 3, 'max_guests' => 2, 'price_per_night' => 1000]]);
        $room = $hotel->rooms->first();
        $in = now()->addDays(10)->toDateString();
        $out = now()->addDays(12)->toDateString();
        Booking::factory()->count(2)->between($in, $out)->create(['room_id' => $room->id]);

        $this->actingAs($this->admin())->put(route('admin.hotels.update', $hotel), $this->valid([
            'category_id' => $hotel->category_id,
            'starts_at' => $hotel->starts_at->format('Y-m-d\TH:i'),
            'image' => null,
            'rooms' => [['id' => $room->id, 'name' => $room->name, 'max_guests' => 2, 'price_per_night' => 1000, 'quantity' => 1]],
        ]))->assertSessionHasErrors(['rooms.0.quantity', 'capacity']);

        $this->assertSame(3, $room->fresh()->quantity);
    }

    public function test_room_type_with_bookings_cannot_be_removed(): void
    {
        $hotel = $this->hotel([], [['quantity' => 2], ['quantity' => 2]]);
        [$first, $second] = $hotel->rooms->values();
        Booking::factory()->create(['room_id' => $second->id]);

        $this->actingAs($this->admin())->put(route('admin.hotels.update', $hotel), $this->valid([
            'category_id' => $hotel->category_id,
            'starts_at' => $hotel->starts_at->format('Y-m-d\TH:i'),
            'image' => null,
            'rooms' => [$first->only(['id', 'name', 'max_guests', 'price_per_night', 'quantity'])],
        ]))->assertSessionHasErrors('rooms');

        $this->assertDatabaseHas('rooms', ['id' => $second->id]);
    }
}
