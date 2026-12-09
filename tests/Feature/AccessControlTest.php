<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Сценарії 10, 16: розмежування прав доступу на сервері.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function adminUrls(): array
    {
        return [
            'панель' => ['/admin'],
            'список готелів' => ['/admin/hotels'],
            'створення' => ['/admin/hotels/create'],
            'статистика' => ['/admin/statistics'],
            'категорії' => ['/admin/categories'],
            'користувачі' => ['/admin/users'],
            'бронювання' => ['/admin/bookings'],
        ];
    }

    #[DataProvider('adminUrls')]
    public function test_guest_is_redirected_to_login(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
    }

    #[DataProvider('adminUrls')]
    public function test_regular_user_gets_403(string $url): void
    {
        $this->actingAs($this->user())->get($url)->assertForbidden();
    }

    #[DataProvider('adminUrls')]
    public function test_admin_has_access(string $url): void
    {
        $this->actingAs($this->admin())->get($url)->assertOk();
    }

    public function test_regular_user_cannot_modify_hotels_via_direct_requests(): void
    {
        $hotel = $this->hotel();
        $user = $this->user();

        $this->actingAs($user)->post(route('admin.hotels.store'), [])->assertForbidden();
        $this->actingAs($user)->put(route('admin.hotels.update', $hotel), [])->assertForbidden();
        $this->actingAs($user)->delete(route('admin.hotels.destroy', $hotel))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.hotels.status', $hotel), ['status' => 'archived'])->assertForbidden();

        $this->assertDatabaseHas('hotels', ['id' => $hotel->id, 'status' => 'published']);
    }

    public function test_guest_cannot_open_account_or_book(): void
    {
        $hotel = $this->hotel();

        $this->get(route('account'))->assertRedirect(route('login'));
        $this->post(route('bookings.store', $hotel), [])->assertRedirect(route('login'));
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_user_cannot_view_or_cancel_foreign_booking(): void
    {
        $hotel = $this->hotel();
        $booking = Booking::factory()->create(['room_id' => $hotel->rooms->first()->id]);
        $stranger = $this->user();

        $this->actingAs($stranger)->get(route('bookings.show', $booking))->assertForbidden();
        $this->actingAs($stranger)->patch(route('bookings.cancel', $booking))->assertForbidden();
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'active']);
    }

    public function test_authenticated_user_is_redirected_from_guest_pages(): void
    {
        $this->actingAs($this->user())->get(route('login'))->assertRedirect(route('account'));
    }
}
