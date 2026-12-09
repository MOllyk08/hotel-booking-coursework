<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;

class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $amenities = [
            ['Безкоштовний Wi-Fi', 'wifi', 'wifi'],
            ['Сніданок включено', 'breakfast', 'coffee'],
            ['Безкоштовна парковка', 'parking', 'car'],
            ['Басейн', 'pool', 'waves'],
            ['SPA та сауна', 'spa', 'sparkles'],
            ['Фітнес-зал', 'fitness', 'dumbbell'],
            ['Ресторан', 'restaurant', 'utensils'],
            ['Кондиціонер', 'ac', 'snowflake'],
            ['Можна з тваринами', 'pets', 'paw'],
            ['Трансфер', 'transfer', 'bus'],
            ['Дитячий майданчик', 'kids', 'smile'],
            ['Цілодобова рецепція', 'reception', 'clock'],
            ['Власний пляж', 'beach', 'umbrella'],
            ['Підйомник поруч', 'ski-lift', 'mountain'],
        ];

        foreach ($amenities as [$name, $slug, $icon]) {
            Amenity::create(compact('name', 'slug', 'icon'));
        }
    }
}
