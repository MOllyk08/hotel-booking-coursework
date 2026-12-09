<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'admin@zatyshno.test';

    public const PASSWORD_ADMIN = 'Admin12345';

    public const PASSWORD_USER = 'User12345';

    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Адміністратор',
            'email' => self::ADMIN_EMAIL,
            'password' => self::PASSWORD_ADMIN,
        ]);

        $users = [
            ['Олена Коваленко', 'olena@zatyshno.test'],
            ['Андрій Шевчук', 'andrii@zatyshno.test'],
            ['Марія Бондар', 'maria@zatyshno.test'],
            ['Ірина Мельник', 'iryna@zatyshno.test'],
            ['Дмитро Ткаченко', 'dmytro@zatyshno.test'],
        ];

        foreach ($users as [$name, $email]) {
            User::factory()->create([
                'name' => $name,
                'email' => $email,
                'password' => self::PASSWORD_USER,
                'created_at' => now()->subDays(random_int(20, 120)),
            ]);
        }
    }
}
