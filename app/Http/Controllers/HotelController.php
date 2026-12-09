<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Hotel;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HotelController extends Controller
{
    public const PER_PAGE = 9;

    public const SORTS = [
        'season' => 'Найближчий сезон',
        'price_asc' => 'Спочатку дешевші',
        'price_desc' => 'Спочатку дорожчі',
        'stars' => 'За кількістю зірок',
        'title' => 'За назвою',
    ];

    /** Каталог опублікованих готелів з пошуком, фільтрами та пагінацією. */
    public function index(Request $request, AvailabilityService $availability): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'category' => (string) $request->query('category', ''),
            'stars' => (int) $request->query('stars', 0),
            'price_max' => (int) $request->query('price_max', 0),
            'guests' => max(1, min(10, (int) $request->query('guests', 1))),
            'sort' => array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'season',
        ];
        [$checkIn, $checkOut, $dateError] = $this->parseDates($request);

        $query = Hotel::published()
            ->with('category')
            ->withMin('rooms', 'price_per_night')
            ->search($filters['q'])
            ->inCategory($filters['category'])
            ->when($filters['stars'] > 0, fn ($q) => $q->where('stars', '>=', $filters['stars']))
            ->when($filters['price_max'] > 0, fn ($q) => $q->whereHas('rooms',
                fn ($r) => $r->where('price_per_night', '<=', $filters['price_max'])))
            ->when($filters['guests'] > 1, fn ($q) => $q->whereHas('rooms',
                fn ($r) => $r->where('max_guests', '>=', $filters['guests'])));

        // Фільтр за датами: сезон охоплює період і є вільні номери на кожну ніч.
        if ($checkIn && $checkOut) {
            $query->whereIn('id', $availability->availableHotelIds($query, $checkIn, $checkOut, $filters['guests']));
        }

        match ($filters['sort']) {
            'price_asc' => $query->orderBy('rooms_min_price_per_night'),
            'price_desc' => $query->orderByDesc('rooms_min_price_per_night'),
            'stars' => $query->orderByDesc('stars')->orderBy('title'),
            'title' => $query->orderBy('title'),
            default => $query->orderBy('starts_at')->orderBy('title'),
        };

        $hotels = $query->paginate(self::PER_PAGE)->withQueryString();

        $freeRooms = $hotels->getCollection()->mapWithKeys(function (Hotel $hotel) use ($availability, $checkIn, $checkOut) {
            [$from, $to] = $checkIn && $checkOut
                ? [$checkIn, $checkOut]
                : [$hotel->firstBookableDate(), $hotel->firstBookableDate()->addDay()];

            return [$hotel->id => $availability->freeRoomsTotal($hotel, $from, $to)];
        });

        return view('hotels.index', [
            'hotels' => $hotels,
            'freeRooms' => $freeRooms,
            'categories' => Category::orderBy('name')->get(),
            'filters' => $filters + [
                'check_in' => $checkIn?->toDateString(),
                'check_out' => $checkOut?->toDateString(),
            ],
            'dateError' => $dateError,
            'sorts' => self::SORTS,
            'hasFilters' => $request->hasAny(['q', 'category', 'check_in', 'check_out', 'stars', 'price_max', 'guests']),
        ]);
    }

    /** Детальна сторінка готелю. Неіснуючий або неопублікований готель — HTTP 404. */
    public function show(Request $request, Hotel $hotel, AvailabilityService $availability): View
    {
        abort_unless(Gate::allows('view', $hotel), 404);

        $hotel->load(['category', 'rooms', 'images', 'amenities']);

        [$checkIn, $checkOut, $dateError] = $this->parseDates($request);
        $selected = (bool) ($checkIn && $checkOut);
        if (! $selected) {
            $checkIn = $hotel->firstBookableDate();
            $checkOut = $checkIn->copy()->addDay();
        }

        $freeByType = $availability->freeRoomsByType($hotel, $checkIn, $checkOut);

        $activeBookings = $hotel->activeBookings()
            ->whereDate('check_out', '>=', Carbon::today()->toDateString())
            ->count();

        $userBooking = $request->user()
            ? Booking::with('room')->where('user_id', $request->user()->id)->where('hotel_id', $hotel->id)->first()
            : null;

        $similar = Hotel::published()
            ->where('category_id', $hotel->category_id)
            ->whereKeyNot($hotel->id)
            ->withMin('rooms', 'price_per_night')
            ->with('category')
            ->inRandomOrder()
            ->take(3)
            ->get();

        return view('hotels.show', [
            'hotel' => $hotel,
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'datesSelected' => $selected,
            'dateError' => $dateError,
            'freeByType' => $freeByType,
            'freeTotal' => (int) $freeByType->sum(),
            'activeBookings' => $activeBookings,
            'userBooking' => $userBooking?->isCurrent() ? $userBooking : null,
            'guests' => max(1, min(10, (int) $request->query('guests', 1))),
            'similar' => $similar,
        ]);
    }

    /**
     * Безпечний розбір дат із рядка запиту.
     *
     * @return array{0: ?Carbon, 1: ?Carbon, 2: ?string}
     */
    private function parseDates(Request $request): array
    {
        $in = $request->query('check_in');
        $out = $request->query('check_out');
        if (! $in && ! $out) {
            return [null, null, null];
        }

        try {
            $checkIn = Carbon::createFromFormat('Y-m-d', (string) $in)->startOfDay();
            $checkOut = Carbon::createFromFormat('Y-m-d', (string) $out)->startOfDay();
        } catch (\Throwable) {
            return [null, null, 'Вкажіть обидві дати — заїзду та виїзду.'];
        }

        if ($checkIn->lt(Carbon::today())) {
            return [null, null, 'Дата заїзду не може бути в минулому.'];
        }
        if ($checkOut->lte($checkIn)) {
            return [null, null, 'Дата виїзду має бути пізнішою за дату заїзду.'];
        }

        return [$checkIn, $checkOut, null];
    }
}
