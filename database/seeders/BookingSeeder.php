<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Демонстраційні бронювання: 16 активних (з них 2 вже завершені),
 * 3 скасовані та повністю заповнений глемпінг «Зоряне небо».
 * Дати задаються відносно поточного дня, тому набір коректний
 * після кожного повторного розгортання.
 */
class BookingSeeder extends Seeder
{
    public function run(): void
    {
        // [email, slug готелю, тип номера, заїзд (днів від сьогодні), ночей, гостей, статус]
        $bookings = [
            ['olena@zatyshno.test', 'kyiv-panorama', 'Superior з видом на Дніпро', 10, 3, 2, 'active'],
            ['olena@zatyshno.test', 'bukovel-snow-peak', 'Шале-студіо', 20, 5, 3, 'active'],
            ['olena@zatyshno.test', 'glamping-stars', 'Купол з видом на зорі', 10, 3, 2, 'active'],
            ['olena@zatyshno.test', 'lviv-old-town', 'Затишний двомісний', 12, 2, 2, 'cancelled'],
            ['olena@zatyshno.test', 'kamianets-castle-view', 'Двомісний', -15, 3, 2, 'active'],
            ['andrii@zatyshno.test', 'lviv-old-town', 'Делюкс з балконом', 5, 3, 2, 'active'],
            ['andrii@zatyshno.test', 'odesa-sea-breeze', 'Вид на море', 25, 5, 2, 'active'],
            ['andrii@zatyshno.test', 'glamping-stars', 'Купол з видом на зорі', 10, 3, 2, 'active'],
            ['andrii@zatyshno.test', 'koblevo-aqua', 'Стандарт', -60, 5, 2, 'active'],
            ['maria@zatyshno.test', 'glamping-stars', 'Купол з видом на зорі', 10, 3, 1, 'active'],
            ['maria@zatyshno.test', 'chernivtsi-boutique', 'Люкс з терасою', 7, 2, 2, 'active'],
            ['maria@zatyshno.test', 'kyiv-business', 'Double', 2, 2, 1, 'active'],
            ['iryna@zatyshno.test', 'yaremche-river', 'Котедж', 3, 3, 4, 'active'],
            ['iryna@zatyshno.test', 'kamianets-castle-view', 'Люкс з видом на фортецю', 1, 2, 2, 'active'],
            ['iryna@zatyshno.test', 'zatoka-sunny-beach', 'Стандарт з балконом', 35, 5, 3, 'cancelled'],
            ['dmytro@zatyshno.test', 'kyiv-panorama', 'Standard', 6, 2, 1, 'active'],
            ['dmytro@zatyshno.test', 'dragobrat-chalet', 'Сімейне шале', 14, 4, 4, 'active'],
            ['dmytro@zatyshno.test', 'shatsk-lakes', 'Будиночок біля озера', 16, 4, 3, 'active'],
            ['dmytro@zatyshno.test', 'koblevo-aqua', 'Стандарт', -90, 4, 2, 'cancelled'],
        ];

        $users = User::pluck('id', 'email');
        $hotels = Hotel::with('rooms')->get()->keyBy('slug');

        foreach ($bookings as $i => [$email, $slug, $roomName, $offset, $nights, $guests, $status]) {
            $hotel = $hotels[$slug];
            $room = $hotel->rooms->firstWhere('name', $roomName);
            $checkIn = now()->startOfDay()->addDays($offset);
            $created = $offset < 0
                ? $checkIn->copy()->subDays(random_int(10, 30))
                : now()->subDays(random_int(0, 70))->subHours($i);

            $booking = new Booking([
                'room_id' => $room->id,
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkIn->copy()->addDays($nights)->toDateString(),
                'guests' => $guests,
                'nights' => $nights,
                'price_per_night' => $room->price_per_night,
                'total_price' => $room->price_per_night * $nights,
                'status' => $status,
                'cancelled_at' => $status === Booking::STATUS_CANCELLED ? $created->copy()->addDays(2) : null,
            ]);
            $booking->user_id = $users[$email];
            $booking->hotel_id = $hotel->id;
            $booking->created_at = $created;
            $booking->updated_at = $status === Booking::STATUS_CANCELLED ? $created->copy()->addDays(2) : $created;
            $booking->save();
        }
    }
}
