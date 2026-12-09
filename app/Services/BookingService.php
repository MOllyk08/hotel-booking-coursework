<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Серверна логіка подання та скасування бронювань (механізм заявок).
 */
class BookingService
{
    public const MAX_NIGHTS = 30;

    public function __construct(private readonly AvailabilityService $availability) {}

    /**
     * Створює нове бронювання або повторно активує скасоване/завершене.
     * Перевірки та запис виконуються в одній транзакції з блокуванням рядків
     * готелю й типу номера (SELECT … FOR UPDATE), тому паралельні запити
     * обробляються послідовно і не можуть перевищити кількість номерів.
     *
     * @param  array{room_id:int, check_in:string, check_out:string, guests:int, comment?:string|null}  $data
     *
     * @throws BookingException
     */
    public function book(User $user, Hotel $hotel, array $data): Booking
    {
        $checkIn = Carbon::parse($data['check_in'])->startOfDay();
        $checkOut = Carbon::parse($data['check_out'])->startOfDay();
        $guests = (int) $data['guests'];

        return DB::transaction(function () use ($user, $hotel, $data, $checkIn, $checkOut, $guests) {
            /** @var Hotel $hotel */
            $hotel = Hotel::whereKey($hotel->getKey())->lockForUpdate()->firstOrFail();

            /** @var Room|null $room */
            $room = Room::whereKey($data['room_id'])->where('hotel_id', $hotel->id)->lockForUpdate()->first();
            if (! $room) {
                throw new BookingException('Обраний тип номера не належить цьому готелю.');
            }

            // 1. Об'єкт опублікований і приймає бронювання.
            if (! $hotel->isPublished()) {
                throw new BookingException($hotel->isArchived()
                    ? 'Готель перенесено до архіву — нові бронювання заборонені.'
                    : 'Готель ще не опубліковано.');
            }

            // 2. Дати коректні: заїзд ще не настав, виїзд пізніше заїзду, у межах сезону.
            $this->assertDates($hotel, $checkIn, $checkOut);

            // 3. Місткість номера.
            if ($guests < 1 || $guests > $room->max_guests) {
                throw new BookingException("Номер «{$room->name}» розрахований максимум на {$room->max_guests} гостей.");
            }

            // 4. У користувача немає іншого чинного бронювання в цьому готелі.
            $existing = Booking::where('user_id', $user->id)->where('hotel_id', $hotel->id)
                ->lockForUpdate()->first();
            if ($existing && $existing->isCurrent()) {
                throw new BookingException('У вас уже є активне бронювання в цьому готелі. Повторне бронювання не створюється.');
            }

            // 5. Наявність вільних номерів на кожну ніч періоду (без конфліктів з іншими бронюваннями).
            $overlapping = Booking::where('room_id', $room->id)->active()
                ->overlapping($checkIn, $checkOut)
                ->when($existing, fn ($q) => $q->whereKeyNot($existing->id))
                ->get(['check_in', 'check_out']);

            if ($this->availability->peakOccupancy($overlapping, $checkIn, $checkOut) >= $room->quantity) {
                throw new BookingException("На обрані дати немає вільних номерів типу «{$room->name}».");
            }

            $hotelOverlapping = Booking::where('hotel_id', $hotel->id)->active()
                ->overlapping($checkIn, $checkOut)
                ->when($existing, fn ($q) => $q->whereKeyNot($existing->id))
                ->get(['check_in', 'check_out']);

            if ($this->availability->peakOccupancy($hotelOverlapping, $checkIn, $checkOut) >= $hotel->capacity) {
                throw new BookingException('На обрані дати всі номери готелю зайняті.');
            }

            // 6. Розрахунок вартості та збереження.
            $nights = (int) $checkIn->diffInDays($checkOut);
            $attributes = [
                'room_id' => $room->id,
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'guests' => $guests,
                'nights' => $nights,
                'price_per_night' => $room->price_per_night,
                'total_price' => $nights * $room->price_per_night,
                'status' => Booking::STATUS_ACTIVE,
                'comment' => $data['comment'] ?? null,
                'cancelled_at' => null,
            ];

            if ($existing) {
                // Повторне подання після скасування активує наявну заявку (унікальна пара user_id + hotel_id).
                $existing->fill($attributes)->save();

                return $existing->refresh();
            }

            $booking = new Booking($attributes);
            $booking->user_id = $user->id;
            $booking->hotel_id = $hotel->id;
            $booking->save();

            return $booking;
        });
    }

    /** Скасування бронювання звільняє номер на відповідні ночі. */
    public function cancel(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            Hotel::whereKey($booking->hotel_id)->lockForUpdate()->first();
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $booking->canBeCancelled()) {
                throw new BookingException($booking->isCancelled()
                    ? 'Бронювання вже скасовано.'
                    : 'Скасувати можна лише бронювання, проживання за яким ще не розпочалося.');
            }

            $booking->forceFill([
                'status' => Booking::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ])->save();

            return $booking;
        });
    }

    /** @throws BookingException */
    public function assertDates(Hotel $hotel, Carbon $checkIn, Carbon $checkOut): void
    {
        if ($checkIn->lt(Carbon::today())) {
            throw new BookingException('Дата заїзду вже минула.');
        }
        if ($checkOut->lte($checkIn)) {
            throw new BookingException('Дата виїзду має бути пізнішою за дату заїзду.');
        }
        if ($checkIn->diffInDays($checkOut) > self::MAX_NIGHTS) {
            throw new BookingException('Максимальна тривалість проживання — '.self::MAX_NIGHTS.' ночей.');
        }
        if ($checkIn->lt($hotel->starts_at->copy()->startOfDay()) || $checkOut->gt($hotel->ends_at->copy()->startOfDay())) {
            throw new BookingException(sprintf(
                'Готель приймає гостей з %s до %s. Оберіть дати в межах сезону.',
                $hotel->starts_at->format('d.m.Y'),
                $hotel->ends_at->format('d.m.Y'),
            ));
        }
    }
}
