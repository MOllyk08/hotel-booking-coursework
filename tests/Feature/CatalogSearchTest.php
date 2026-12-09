<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Сценарії 3–4 та етап 10: пошук, фільтрація за категорією й датами, пагінація.
 */
class CatalogSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_by_title_returns_matching_hotels(): void
    {
        $this->hotel(['title' => 'Гірська Перлина', 'city' => 'Яремче']);
        $this->hotel(['title' => 'Морська Хвиля', 'city' => 'Одеса']);

        $this->get(route('hotels.index', ['q' => 'Перлина']))
            ->assertOk()
            ->assertSee('Гірська Перлина')
            ->assertDontSee('Морська Хвиля');
    }

    public function test_filter_by_category(): void
    {
        $sea = Category::factory()->create(['name' => 'Море', 'slug' => 'sea']);
        $city = Category::factory()->create(['name' => 'Місто', 'slug' => 'city']);
        $this->hotel(['title' => 'Пляжний Готель', 'category_id' => $sea->id]);
        $this->hotel(['title' => 'Міський Готель', 'category_id' => $city->id]);

        $this->get(route('hotels.index', ['category' => 'sea']))
            ->assertOk()
            ->assertSee('Пляжний Готель')
            ->assertDontSee('Міський Готель');
    }

    public function test_search_and_category_filters_work_together(): void
    {
        $sea = Category::factory()->create(['slug' => 'sea']);
        $this->hotel(['title' => 'Одеса Центр', 'city' => 'Одеса', 'category_id' => $sea->id]);
        $this->hotel(['title' => 'Одеса Парк', 'city' => 'Одеса']);
        $this->hotel(['title' => 'Затока Бриз', 'city' => 'Затока', 'category_id' => $sea->id]);

        $this->get(route('hotels.index', ['q' => 'Одеса', 'category' => 'sea']))
            ->assertSee('Одеса Центр')
            ->assertDontSee('Одеса Парк')
            ->assertDontSee('Затока Бриз');
    }

    public function test_date_filter_hides_hotels_without_free_rooms_or_outside_season(): void
    {
        $free = $this->hotel(['title' => 'Є Вільні Номери']);
        $full = $this->hotel(['title' => 'Повністю Заповнений'], [['quantity' => 1]]);
        $closed = $this->hotel(['title' => 'Сезон Ще Не Почався', 'starts_at' => now()->addMonths(2)]);

        $in = now()->addDays(10)->toDateString();
        $out = now()->addDays(12)->toDateString();
        Booking::factory()->between($in, $out)->create(['room_id' => $full->rooms->first()->id]);

        $this->get(route('hotels.index', ['check_in' => $in, 'check_out' => $out]))
            ->assertOk()
            ->assertSee($free->title)
            ->assertDontSee($full->title)
            ->assertDontSee($closed->title);
    }

    public function test_invalid_dates_show_message_instead_of_error(): void
    {
        $this->get(route('hotels.index', ['check_in' => now()->addDays(5)->toDateString(), 'check_out' => now()->addDays(2)->toDateString()]))
            ->assertOk()
            ->assertSee('Дата виїзду має бути пізнішою за дату заїзду.');
    }

    public function test_pagination_shows_nine_hotels_per_page_and_keeps_query(): void
    {
        $category = Category::factory()->create(['slug' => 'many']);
        foreach (range(1, 11) as $i) {
            $this->hotel(['title' => sprintf('Пагінація %02d', $i), 'category_id' => $category->id]);
        }

        $first = $this->get(route('hotels.index', ['category' => 'many', 'sort' => 'title']));
        $first->assertOk()->assertSee('Пагінація 09')->assertDontSee('Пагінація 10');
        $this->assertCount(9, $first->viewData('hotels')->items());
        $first->assertSee('category=many', false);

        $second = $this->get(route('hotels.index', ['category' => 'many', 'sort' => 'title', 'page' => 2]));
        $this->assertCount(2, $second->viewData('hotels')->items());
        $second->assertSee('Пагінація 11');
    }

    public function test_empty_result_message(): void
    {
        $this->hotel();

        $this->get(route('hotels.index', ['q' => 'неіснуючийзапит']))
            ->assertOk()
            ->assertSee('Нічого не знайдено');
    }
}
