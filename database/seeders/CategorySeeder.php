<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Міські готелі', 'city', 'Сучасні готелі в центрі міст для подорожей та відряджень.'],
            ['Морські курорти', 'sea', 'Відпочинок біля моря з пляжем, басейнами та анімацією.'],
            ['Гірські курорти', 'mountains', 'Шале та готелі біля гірськолижних трас і туристичних маршрутів.'],
            ['Бутік-готелі', 'boutique', 'Невеликі атмосферні готелі з авторським інтер\'єром в історичних центрах.'],
            ['Заміський відпочинок', 'countryside', 'Садиби, котеджі та глемпінги серед лісів і озер.'],
        ];

        foreach ($categories as [$name, $slug, $description]) {
            Category::create(compact('name', 'slug', 'description'));
        }
    }
}
