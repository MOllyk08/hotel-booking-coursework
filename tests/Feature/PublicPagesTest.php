<?php

namespace Tests\Feature;

use App\Models\Hotel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Сценарії 1–2, 18: головна сторінка, каталог, детальна сторінка, HTTP 404.
 */
class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_actual_hotels_with_future_start_date(): void
    {
        $upcoming = $this->hotel(['title' => 'Майбутній сезон', 'starts_at' => now()->addDays(5)]);
        $started = $this->hotel(['title' => 'Сезон уже триває', 'starts_at' => now()->subDays(5)]);
        $draft = $this->hotel(['title' => 'Прихована чернетка', 'status' => Hotel::STATUS_DRAFT]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Затишно')
            ->assertSee('Перейти до каталогу')
            ->assertSee($upcoming->title)
            ->assertDontSee($started->title)
            ->assertDontSee($draft->title);
    }

    public function test_catalog_shows_only_published_hotels(): void
    {
        $published = $this->hotel(['title' => 'Опублікований готель']);
        $draft = $this->hotel(['title' => 'Чернетка готелю', 'status' => Hotel::STATUS_DRAFT]);
        $archived = $this->hotel(['title' => 'Архівний готель', 'status' => Hotel::STATUS_ARCHIVED]);

        $this->get(route('hotels.index'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee($draft->title)
            ->assertDontSee($archived->title);
    }

    public function test_hotel_detail_page_shows_full_information(): void
    {
        $hotel = $this->hotel(['title' => 'Готель Тест Деталі']);

        $this->get(route('hotels.show', $hotel))
            ->assertOk()
            ->assertSee($hotel->title)
            ->assertSee($hotel->category->name)
            ->assertSee('Номерів усього')
            ->assertSee('Активних бронювань')
            ->assertSee('Увійдіть, щоб забронювати');
    }

    public function test_nonexistent_hotel_returns_404(): void
    {
        $this->get('/hotels/neisnuiuchyi-hotel')->assertNotFound();
        $this->get('/hotels/999999')->assertNotFound();
    }

    public function test_draft_hotel_is_hidden_from_guests_but_visible_to_admin(): void
    {
        $draft = $this->hotel(['status' => Hotel::STATUS_DRAFT]);

        $this->get(route('hotels.show', $draft))->assertNotFound();
        $this->actingAs($this->user())->get(route('hotels.show', $draft))->assertNotFound();
        $this->actingAs($this->admin())->get(route('hotels.show', $draft))->assertOk();
    }
}
