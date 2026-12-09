<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Hotel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Сценарії 11–12, 14 та етап 5: CRUD-операції, публікація, архівування, зображення.
 */
class AdminHotelCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Новий тестовий готель',
            'category_id' => Category::factory()->create()->id,
            'stars' => 4,
            'short_description' => 'Короткий опис для картки каталогу.',
            'description' => 'Повний опис готелю, що містить більше двадцяти символів.',
            'city' => 'Київ',
            'address' => 'вул. Хрещатик, 1',
            'starts_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addMonths(3)->format('Y-m-d\TH:i'),
            'check_in_time' => '14:00',
            'check_out_time' => '12:00',
            'status' => Hotel::STATUS_DRAFT,
            'rooms' => [
                ['name' => 'Standard', 'max_guests' => 2, 'price_per_night' => 1800, 'quantity' => 6],
                ['name' => 'Suite', 'max_guests' => 4, 'price_per_night' => 3500, 'quantity' => 2],
            ],
            'image' => UploadedFile::fake()->image('hotel.jpg', 1200, 800)->size(500),
        ], $overrides);
    }

    public function test_admin_can_create_hotel_with_image_rooms_and_amenities(): void
    {
        $admin = $this->admin();
        $amenity = Amenity::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.hotels.store'), $this->payload([
            'amenities' => [$amenity->id],
            'gallery' => [UploadedFile::fake()->image('room.png', 800, 600)],
        ]));

        $hotel = Hotel::where('title', 'Новий тестовий готель')->firstOrFail();
        $response->assertRedirect(route('admin.hotels.show', $hotel))->assertSessionHas('success');

        $this->assertSame($admin->id, $hotel->created_by);
        $this->assertSame(8, $hotel->capacity, 'Місткість = сума кількості номерів');
        $this->assertCount(2, $hotel->rooms);
        $this->assertTrue($hotel->amenities->contains($amenity));
        Storage::disk('public')->assertExists($hotel->image_path);
        Storage::disk('public')->assertExists($hotel->images->first()->path);

        // Новий об'єкт з'являється в адміністративній таблиці.
        $this->get(route('admin.hotels.index'))->assertSee('Новий тестовий готель');
    }

    public function test_capacity_cannot_be_spoofed_by_client(): void
    {
        $this->actingAs($this->admin())->post(route('admin.hotels.store'), $this->payload(['capacity' => 9999]));

        $this->assertSame(8, Hotel::firstOrFail()->capacity);
    }

    public function test_published_hotel_appears_in_public_catalog_and_image_is_shown(): void
    {
        $this->actingAs($this->admin())->post(route('admin.hotels.store'), $this->payload());
        $hotel = Hotel::firstOrFail();

        // Чернетка відсутня в публічному каталозі.
        $this->assertFalse($this->get(route('hotels.index'))->viewData('hotels')->getCollection()->contains('id', $hotel->id));

        $this->patch(route('admin.hotels.status', $hotel), ['status' => Hotel::STATUS_PUBLISHED])->assertSessionHas('success');
        $this->assertSame(Hotel::STATUS_PUBLISHED, $hotel->fresh()->status);

        $this->get(route('hotels.index'))->assertSee($hotel->title)->assertSee($hotel->image_path);
        $this->get(route('hotels.show', $hotel))->assertSee($hotel->image_path);
    }

    public function test_admin_can_open_edit_form_with_current_values(): void
    {
        $hotel = $this->hotel(['title' => 'Поточна назва готелю']);

        $this->actingAs($this->admin())->get(route('admin.hotels.edit', $hotel))
            ->assertOk()
            ->assertSee('Поточна назва готелю')
            ->assertSee($hotel->rooms->first()->name);
    }

    public function test_admin_can_update_hotel_and_replace_image(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.hotels.store'), $this->payload());
        $hotel = Hotel::with('rooms')->firstOrFail();
        $oldImage = $hotel->image_path;

        $rooms = $hotel->rooms->map(fn ($r) => $r->only(['id', 'name', 'max_guests', 'price_per_night', 'quantity']))->all();
        $rooms[0]['price_per_night'] = 2100;
        $rooms[] = ['name' => 'Family', 'max_guests' => 4, 'price_per_night' => 3000, 'quantity' => 3];

        $this->put(route('admin.hotels.update', $hotel), $this->payload([
            'title' => 'Оновлена назва готелю',
            'starts_at' => $hotel->starts_at->format('Y-m-d\TH:i'),
            'category_id' => $hotel->category_id,
            'rooms' => $rooms,
            'image' => UploadedFile::fake()->image('new.webp', 1000, 700),
        ]))->assertRedirect(route('admin.hotels.show', $hotel));

        $hotel->refresh();
        $this->assertSame('Оновлена назва готелю', $hotel->title);
        $this->assertSame(11, $hotel->capacity);
        $this->assertNotSame($oldImage, $hotel->image_path);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($hotel->image_path);
        $this->assertDatabaseHas('rooms', ['hotel_id' => $hotel->id, 'name' => 'Standard', 'price_per_night' => 2100]);
    }

    public function test_hotel_without_bookings_can_be_deleted(): void
    {
        $hotel = $this->hotel();

        $this->actingAs($this->admin())->delete(route('admin.hotels.destroy', $hotel))
            ->assertRedirect(route('admin.hotels.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('hotels', ['id' => $hotel->id]);
        $this->assertDatabaseMissing('rooms', ['hotel_id' => $hotel->id]);
    }

    public function test_hotel_with_bookings_cannot_be_deleted_only_archived(): void
    {
        $hotel = $this->hotel();
        Booking::factory()->cancelled()->create(['room_id' => $hotel->rooms->first()->id]);
        $admin = $this->admin();

        $this->actingAs($admin)->delete(route('admin.hotels.destroy', $hotel))->assertSessionHas('error');
        $this->assertDatabaseHas('hotels', ['id' => $hotel->id]);

        $this->patch(route('admin.hotels.status', $hotel), ['status' => Hotel::STATUS_ARCHIVED]);
        $this->assertSame(Hotel::STATUS_ARCHIVED, $hotel->fresh()->status);
        $this->assertFalse($this->get(route('hotels.index'))->viewData('hotels')->getCollection()->contains('id', $hotel->id));
    }

    public function test_admin_can_view_bookings_of_specific_hotel(): void
    {
        $hotel = $this->hotel();
        $booking = Booking::factory()->create(['room_id' => $hotel->rooms->first()->id]);
        $other = Booking::factory()->create();

        $this->actingAs($this->admin())->get(route('admin.hotels.bookings', $hotel))
            ->assertOk()
            ->assertSee($booking->user->name)
            ->assertSee($booking->user->email)
            ->assertSee($booking->code())
            ->assertSee('Активне')
            ->assertDontSee($other->user->email);
    }
}
