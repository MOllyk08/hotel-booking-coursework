<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Сценарій 15 та етап 11: показники статистики відповідають даним БД.
 */
class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_statistics_match_database(): void
    {
        $admin = $this->admin();
        $users = User::factory()->count(3)->create();

        $a = $this->hotel(['title' => 'Лідер Бронювань'], [['quantity' => 10]]);
        $b = $this->hotel(['title' => 'Другий Готель'], [['quantity' => 10]]);
        $this->hotel(['title' => 'Чернетка Статистики', 'status' => Hotel::STATUS_DRAFT]);

        foreach ($users as $user) {
            Booking::factory()->create(['room_id' => $a->rooms->first()->id, 'user_id' => $user->id, 'total_price' => 1000]);
        }
        Booking::factory()->create(['room_id' => $b->rooms->first()->id, 'user_id' => $users[0]->id, 'total_price' => 500]);
        Booking::factory()->cancelled()->create(['room_id' => $b->rooms->first()->id, 'user_id' => $users[1]->id]);

        $response = $this->actingAs($admin)->get(route('admin.statistics'))->assertOk();

        $metrics = $response->viewData('metrics');
        $this->assertSame(Hotel::count(), $metrics['hotels_total']);
        $this->assertSame(Hotel::published()->count(), $metrics['hotels_published']);
        $this->assertSame(User::where('role', 'user')->count(), $metrics['users_total']);
        $this->assertSame(4, $metrics['bookings_active']);
        $this->assertSame(1, $metrics['bookings_cancelled']);
        $this->assertSame(3500, $metrics['revenue']);

        $top = $response->viewData('topHotels');
        $this->assertSame('Лідер Бронювань', $top->first()->title);
        $this->assertSame(3, $top->first()->active_bookings_count);
        $this->assertLessThanOrEqual(5, $top->count());

        $response->assertSee('Топ-5 готелів');
    }
}
