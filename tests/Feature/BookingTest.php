<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Сценарії 7–9, 17 та етап 8: подання, повторне подання, скасування бронювань,
 * контроль місткості та доступності номерів.
 */
class BookingTest extends TestCase
{
    use RefreshDatabase;

    private function bookingData(Hotel $hotel, int $fromDays = 10, int $nights = 3, array $overrides = []): array
    {
        return array_merge([
            'room_id' => $hotel->rooms->first()->id,
            'check_in' => now()->addDays($fromDays)->toDateString(),
            'check_out' => now()->addDays($fromDays + $nights)->toDateString(),
            'guests' => 2,
        ], $overrides);
    }

    public function test_user_can_book_and_price_is_calculated_on_server(): void
    {
        $hotel = $this->hotel([], [['quantity' => 5, 'max_guests' => 2, 'price_per_night' => 2000]]);
        $user = $this->user();

        $response = $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel));

        $booking = Booking::firstOrFail();
        $response->assertRedirect(route('bookings.show', $booking));
        $this->assertSame($user->id, $booking->user_id);
        $this->assertSame(Booking::STATUS_ACTIVE, $booking->status);
        $this->assertSame(3, $booking->nights);
        $this->assertSame(6000, $booking->total_price);

        $this->get(route('bookings.show', $booking))->assertOk()->assertSee('Бронювання підтверджено');
    }

    public function test_duplicate_booking_is_not_created(): void
    {
        $hotel = $this->hotel();
        $user = $this->user();

        $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel));
        $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 20))
            ->assertSessionHasErrors('booking');

        $this->assertSame(1, Booking::where('user_id', $user->id)->where('hotel_id', $hotel->id)->count());
    }

    public function test_cancel_frees_place_and_rebooking_reactivates_same_record(): void
    {
        $hotel = $this->hotel([], [['quantity' => 1, 'max_guests' => 2, 'price_per_night' => 1500]]);
        $user = $this->user();
        $other = $this->user();

        $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel));
        $booking = Booking::firstOrFail();

        // Номер зайнятий — інший користувач не може забронювати ті самі дати.
        $this->actingAs($other)->post(route('bookings.store', $hotel), $this->bookingData($hotel))->assertSessionHasErrors('booking');

        $this->actingAs($user)->patch(route('bookings.cancel', $booking))->assertSessionHas('success');
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->cancelled_at);

        // Місце звільнилося, а повторне подання активує наявну заявку.
        $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 15, 2))->assertSessionHasNoErrors();
        $this->assertSame(1, Booking::count());
        $fresh = $booking->fresh();
        $this->assertSame(Booking::STATUS_ACTIVE, $fresh->status);
        $this->assertNull($fresh->cancelled_at);
        $this->assertSame(2, $fresh->nights);
    }

    public function test_full_room_blocks_new_bookings_on_server(): void
    {
        $hotel = $this->hotel([], [['quantity' => 2, 'max_guests' => 2, 'price_per_night' => 1000]]);
        [$u1, $u2, $u3] = User::factory()->count(3)->create();

        $this->actingAs($u1)->post(route('bookings.store', $hotel), $this->bookingData($hotel))->assertSessionHasNoErrors();
        $this->actingAs($u2)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 11, 1))->assertSessionHasNoErrors();
        $this->actingAs($u3)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 11, 1))
            ->assertSessionHasErrors(['booking' => 'На обрані дати немає вільних номерів типу «Тип 1».']);

        // Інші дати для цього ж номера залишаються доступними.
        $this->actingAs($u3)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 14, 2))->assertSessionHasNoErrors();
        $this->assertSame(3, Booking::active()->count());
    }

    public function test_back_to_back_bookings_do_not_conflict(): void
    {
        $hotel = $this->hotel([], [['quantity' => 1]]);
        [$u1, $u2] = User::factory()->count(2)->create();

        $this->actingAs($u1)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 10, 3))->assertSessionHasNoErrors();
        // Заїзд у день виїзду попереднього гостя — допустимо.
        $this->actingAs($u2)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 13, 2))->assertSessionHasNoErrors();
    }

    public function test_control_example_from_assignment_20_places_15_active_gives_5_then_4(): void
    {
        $hotel = $this->hotel([], [['quantity' => 20, 'max_guests' => 2, 'price_per_night' => 1000]]);
        $room = $hotel->rooms->first();
        $in = now()->addDays(10)->startOfDay();
        $out = now()->addDays(12)->startOfDay();
        Booking::factory()->count(15)->between($in->toDateString(), $out->toDateString())->create(['room_id' => $room->id]);

        $availability = app(AvailabilityService::class);
        $this->assertSame(5, $availability->freeRoomsTotal($hotel, $in, $out));

        $this->actingAs($this->user())->post(route('bookings.store', $hotel), $this->bookingData($hotel, 10, 2))->assertSessionHasNoErrors();
        $this->assertSame(4, $availability->freeRoomsTotal($hotel, $in, $out));

        $this->get(route('hotels.show', ['hotel' => $hotel, 'check_in' => $in->toDateString(), 'check_out' => $out->toDateString()]))
            ->assertSee('Вільно: 4');
    }

    public function test_archived_and_draft_hotels_cannot_be_booked(): void
    {
        $archived = $this->hotel(['status' => Hotel::STATUS_ARCHIVED]);
        $draft = $this->hotel(['status' => Hotel::STATUS_DRAFT]);
        $user = $this->user();

        $this->actingAs($user)->post(route('bookings.store', $archived), $this->bookingData($archived))
            ->assertSessionHasErrors(['booking' => 'Готель перенесено до архіву — нові бронювання заборонені.']);
        $this->actingAs($user)->post(route('bookings.store', $draft), $this->bookingData($draft))->assertNotFound();

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_dates_are_validated(): void
    {
        $hotel = $this->hotel(['starts_at' => now()->addDays(5), 'ends_at' => now()->addDays(40)]);
        $user = $this->user();

        // Минула дата заїзду.
        $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel, -2, 3))->assertSessionHasErrors('check_in');
        // Виїзд раніше заїзду.
        $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 10, 3, [
            'check_out' => now()->addDays(9)->toDateString(),
        ]))->assertSessionHasErrors('check_out');
        // До початку сезону.
        $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 2, 2))->assertSessionHasErrors('booking');
        // Після завершення сезону.
        $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 38, 5))->assertSessionHasErrors('booking');
        // Понад 30 ночей.
        $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel, 6, 31))->assertSessionHasErrors('check_out');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_guests_cannot_exceed_room_capacity(): void
    {
        $hotel = $this->hotel([], [['quantity' => 3, 'max_guests' => 2, 'price_per_night' => 1000]]);

        $this->actingAs($this->user())->post(route('bookings.store', $hotel), $this->bookingData($hotel, 10, 2, ['guests' => 4]))
            ->assertSessionHasErrors('booking');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_room_of_another_hotel_is_rejected(): void
    {
        $hotel = $this->hotel();
        $foreign = $this->hotel();

        $this->actingAs($this->user())->post(route('bookings.store', $hotel), $this->bookingData($hotel, 10, 2, [
            'room_id' => $foreign->rooms->first()->id,
        ]))->assertSessionHasErrors('booking');
    }

    public function test_detail_page_shows_cancel_button_instead_of_form_for_active_booking(): void
    {
        $hotel = $this->hotel();
        $user = $this->user();
        $this->actingAs($user)->post(route('bookings.store', $hotel), $this->bookingData($hotel));

        $this->get(route('hotels.show', $hotel))
            ->assertSee('У вас уже є бронювання')
            ->assertSee('Скасувати бронювання')
            ->assertDontSee('>Забронювати<', false);
    }

    public function test_past_booking_cannot_be_cancelled(): void
    {
        $hotel = $this->hotel(['starts_at' => now()->subMonth()]);
        $user = $this->user();
        $booking = Booking::factory()->between(now()->subDays(10)->toDateString(), now()->subDays(7)->toDateString())
            ->create(['room_id' => $hotel->rooms->first()->id, 'user_id' => $user->id]);

        $this->actingAs($user)->patch(route('bookings.cancel', $booking))->assertSessionHas('error');
        $this->assertSame(Booking::STATUS_ACTIVE, $booking->fresh()->status);
        $this->assertTrue($booking->fresh()->isCompleted());
    }
}
