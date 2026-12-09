<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Етап 9: особистий кабінет показує лише власні бронювання.
 */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_shows_user_data_and_only_own_bookings(): void
    {
        $user = $this->user();
        $mine = Booking::factory()->create(['user_id' => $user->id]);
        $foreign = Booking::factory()->create();

        $this->actingAs($user)->get(route('account'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee($mine->hotel->title)
            ->assertSee($mine->code())
            ->assertSee('Активне')
            ->assertSee('Скасувати')
            ->assertDontSee($foreign->hotel->title)
            ->assertDontSee($foreign->code());
    }

    public function test_account_shows_cancelled_status(): void
    {
        $user = $this->user();
        Booking::factory()->cancelled()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('account'))->assertSee('Скасоване');
    }

    public function test_empty_account_shows_message(): void
    {
        $this->actingAs($this->user())->get(route('account'))
            ->assertOk()
            ->assertSee('У вас ще немає бронювань');
    }
}
