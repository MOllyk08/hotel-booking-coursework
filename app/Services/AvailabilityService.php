<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Розрахунок доступності номерів.
 *
 * Обмеження методички «кількість активних заявок не перевищує місткості»
 * для готелю застосовується до кожної ночі проживання: кількість активних
 * бронювань, що одночасно займають ніч, не може перевищувати кількість
 * номерів відповідного типу (а сумарно — capacity готелю).
 */
class AvailabilityService
{
    /**
     * Максимальна кількість одночасно зайнятих номерів у межах [from; to).
     * Алгоритм «заметання»: +1 у день заїзду, −1 у день виїзду.
     *
     * @param  iterable<Booking|array{check_in: mixed, check_out: mixed}>  $bookings
     */
    public function peakOccupancy(iterable $bookings, Carbon $from, Carbon $to): int
    {
        $events = [];
        foreach ($bookings as $booking) {
            $in = Carbon::parse(is_array($booking) ? $booking['check_in'] : $booking->check_in)->startOfDay()->max($from);
            $out = Carbon::parse(is_array($booking) ? $booking['check_out'] : $booking->check_out)->startOfDay()->min($to);
            if ($in->gte($out)) {
                continue;
            }
            $events[] = [$in->toDateString(), 1];
            $events[] = [$out->toDateString(), -1];
        }

        // Виїзд звільняє номер раніше, ніж відбувається заїзд того ж дня.
        usort($events, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        $current = 0;
        $peak = 0;
        foreach ($events as [, $delta]) {
            $current += $delta;
            $peak = max($peak, $current);
        }

        return $peak;
    }

    /** Кількість вільних номерів певного типу на період. */
    public function freeRooms(Room $room, Carbon $checkIn, Carbon $checkOut): int
    {
        $bookings = $room->relationLoaded('bookings')
            ? $room->bookings
            : $room->bookings()->active()->overlapping($checkIn, $checkOut)->get(['check_in', 'check_out']);

        return max(0, $room->quantity - $this->peakOccupancy($bookings, $checkIn, $checkOut));
    }

    /**
     * Вільні номери кожного типу для готелю.
     *
     * @return Collection<int, int> room_id => кількість вільних номерів
     */
    public function freeRoomsByType(Hotel $hotel, Carbon $checkIn, Carbon $checkOut): Collection
    {
        $rooms = $hotel->rooms()->with(['bookings' => fn ($q) => $q->active()
            ->overlapping($checkIn, $checkOut)
            ->select('id', 'room_id', 'check_in', 'check_out')])->get();

        return $rooms->mapWithKeys(fn (Room $room) => [$room->id => $this->freeRooms($room, $checkIn, $checkOut)]);
    }

    public function freeRoomsTotal(Hotel $hotel, Carbon $checkIn, Carbon $checkOut): int
    {
        return (int) $this->freeRoomsByType($hotel, $checkIn, $checkOut)->sum();
    }

    /**
     * Найбільша кількість одночасних активних бронювань (поточних і майбутніх)
     * для готелю або типу номера — використовується під час редагування,
     * щоб не дозволити зменшити місткість нижче фактичної зайнятості.
     */
    public function peakFutureOccupancy(Hotel|Room $model): int
    {
        $today = Carbon::today();
        $bookings = $model->bookings()->active()->whereDate('check_out', '>', $today->toDateString())
            ->get(['check_in', 'check_out']);
        $to = Carbon::parse($bookings->max('check_out') ?? $today->copy()->addDay());

        return $this->peakOccupancy($bookings, $today, $to);
    }

    /**
     * ID готелів, у яких є хоча б один вільний номер для заданої кількості гостей.
     *
     * @return array<int>
     */
    public function availableHotelIds(Builder $hotels, Carbon $checkIn, Carbon $checkOut, int $guests = 1): array
    {
        $candidates = (clone $hotels)->openDuring($checkIn, $checkOut)
            ->with(['rooms' => fn ($q) => $q->where('max_guests', '>=', $guests)
                ->with(['bookings' => fn ($b) => $b->active()->overlapping($checkIn, $checkOut)
                    ->select('id', 'room_id', 'check_in', 'check_out')])])
            ->get(['hotels.id']);

        return $candidates
            ->filter(fn (Hotel $hotel) => $hotel->rooms->contains(
                fn (Room $room) => $this->freeRooms($room, $checkIn, $checkOut) > 0))
            ->pluck('id')
            ->all();
    }
}
