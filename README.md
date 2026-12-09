# «Затишно» — сервіс бронювання готелів (Laravel 12)

WEB-застосунок курсової роботи «Розроблення WEB-застосунку — сервісу бронювання готелів».
Архітектура MVC: PHP 8.2+ · Laravel 12 · Blade · Tailwind CSS 4 · JavaScript · Vite 7 · MariaDB/MySQL · Eloquent ORM.

## Можливості

| Роль | Функції |
|---|---|
| Гість | Головна сторінка з актуальними готелями, каталог (пошук за назвою/містом, фільтри за категорією, датами, гостями, зірками, ціною, сортування, пагінація по 9), детальна сторінка з галереєю й доступністю номерів, реєстрація, вхід |
| Користувач | Бронювання номера на дати з розрахунком вартості, сторінка підтвердження, особистий кабінет, скасування власних бронювань |
| Адміністратор | Огляд, CRUD готелів (типи номерів, зручності, головне фото й галерея), публікація/архівування, категорії, користувачі, усі бронювання, заявки на конкретний готель, статистика |

Бронювання виконується в транзакції з блокуванням рядків (`SELECT … FOR UPDATE`): номер не можна забронювати двічі на ті самі ночі навіть за одночасних запитів.

## Вимоги

- PHP **8.2+** з розширеннями `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `intl` (для тестів на SQLite — `pdo_sqlite`)
- Composer 2
- Node.js 20+ і npm
- MariaDB 10.6+ або MySQL 8

## Встановлення

```bash
# 1. Залежності
composer install
npm install

# 2. Налаштування
cp .env.example .env            # Windows: copy .env.example .env
php artisan key:generate
```

Створіть базу даних (phpMyAdmin, HeidiSQL або консоль):

```sql
CREATE DATABASE hotel_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

У файлі `.env` вкажіть параметри підключення:

```dotenv
DB_CONNECTION=mariadb      # для MySQL: mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hotel_booking
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 3. Таблиці та демонстраційні дані (16 готелів, 6 користувачів, 19 бронювань)
php artisan migrate --seed
php artisan storage:link

# 4. Збирання CSS/JS і запуск
npm run build
php artisan serve
```

Відкрийте http://127.0.0.1:8000. Для розробки замість `npm run build` можна запустити `npm run dev` в окремому терміналі.

## Облікові записи для перевірки

| Роль | E-mail | Пароль |
|---|---|---|
| Адміністратор | admin@zatyshno.test | Admin12345 |
| Користувач | olena@zatyshno.test | User12345 |
| Користувачі | andrii@, maria@, iryna@, dmytro@zatyshno.test | User12345 |

Дати сезонів і бронювань у сідерах задаються відносно поточного дня. Перед демонстрацією відновіть дані командою:

```bash
php artisan migrate:fresh --seed
```

## Тести

```bash
php artisan test                                   # SQLite у пам’яті (phpunit.xml)
```

Для запуску на MariaDB/MySQL створіть окрему базу (наприклад, `hotel_booking_test`) і виконайте:

```bash
DB_CONNECTION=mariadb DB_DATABASE=hotel_booking_test php artisan test
```

Результат: 81 тест, 303 перевірки (Feature + Unit).

## Структура

```
app/Http/Controllers      Home, Hotel, Booking, Account, Auth/*, Admin/*
app/Http/Requests         валідація форм (Form Request)
app/Http/Middleware       EnsureUserIsAdmin (псевдонім admin)
app/Policies              HotelPolicy, BookingPolicy
app/Services              BookingService, AvailabilityService
app/Models                User, Category, Hotel, Room, Booking, Amenity, HotelImage
database/migrations       users, categories, hotels, rooms, bookings, amenities, amenity_hotel, hotel_images
database/seeders          демонстраційні дані + images/ (ілюстрації готелів)
resources/views           Blade-шаблони (layouts, components, сторінки)
resources/css, js         Tailwind CSS 4, клієнтські сценарії
routes/web.php            маршрути
tests/Feature, tests/Unit автоматизовані тести
```

## Примітки

- Назви, адреси й описи готелів вигадані; зображення — векторні ілюстрації, створені для проєкту. Їх можна замінити реальними фотографіями через адмін-панель (JPEG/PNG/WebP до 2 МБ).
- Таблиці `hotels` і `bookings` реалізують сутності `items` і `applications` з методички (усі обов’язкові поля, зв’язки та унікальна пара `user_id + hotel_id` збережені).
