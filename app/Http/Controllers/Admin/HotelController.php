<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HotelRequest;
use App\Http\Requests\Admin\StoreHotelRequest;
use App\Http\Requests\Admin\UpdateHotelRequest;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Hotel;
use App\Services\AvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CRUD-операції з готелями в адміністративній панелі.
 */
class HotelController extends Controller
{
    public function index(Request $request): View
    {
        $hotels = Hotel::query()
            ->with('category')
            ->withCount(['bookings as active_bookings_count' => fn ($q) => $q->active()])
            ->search($request->query('q'))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('category'), fn ($q, $id) => $q->where('category_id', $id))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.hotels.index', [
            'hotels' => $hotels,
            'categories' => Category::orderBy('name')->get(),
            'statusCounts' => Hotel::select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('admin.hotels.create', $this->formData(new Hotel([
            'status' => Hotel::STATUS_DRAFT,
            'stars' => 4,
            'check_in_time' => '14:00',
            'check_out_time' => '12:00',
        ])));
    }

    /** Create: збереження нового готелю, типів номерів, зручностей і зображень. */
    public function store(StoreHotelRequest $request): RedirectResponse
    {
        $hotel = DB::transaction(function () use ($request) {
            $hotel = new Hotel($this->hotelAttributes($request));
            $hotel->created_by = $request->user()->id;
            $hotel->image_path = $request->file('image')->store('hotels', 'public');
            $hotel->save();

            $this->syncRooms($hotel, $request->validated('rooms'));
            $hotel->amenities()->sync($request->validated('amenities', []));
            $this->storeGallery($hotel, $request);

            return $hotel;
        });

        return redirect()->route('admin.hotels.show', $hotel)
            ->with('success', "Готель «{$hotel->title}» створено.");
    }

    /** Read: перегляд інформації про готель. */
    public function show(Hotel $hotel, AvailabilityService $availability): View
    {
        $hotel->load(['category', 'author', 'rooms', 'images', 'amenities']);
        $from = $hotel->firstBookableDate();
        $freeByType = $availability->freeRoomsByType($hotel, $from, $from->copy()->addDay());

        $roomStats = $hotel->rooms->mapWithKeys(fn ($room) => [$room->id => [
            'active' => $room->bookings()->active()->whereDate('check_out', '>=', Carbon::today())->count(),
            'peak' => $availability->peakFutureOccupancy($room),
            'free' => $freeByType[$room->id] ?? 0,
        ]]);

        return view('admin.hotels.show', [
            'hotel' => $hotel,
            'roomStats' => $roomStats,
            'bookingsActive' => $hotel->activeBookings()->count(),
            'bookingsCancelled' => $hotel->bookings()->cancelled()->count(),
            'revenue' => (int) $hotel->activeBookings()->sum('total_price'),
            'firstNight' => $from,
        ]);
    }

    public function edit(Hotel $hotel): View
    {
        $hotel->load(['rooms', 'images', 'amenities']);

        return view('admin.hotels.edit', $this->formData($hotel));
    }

    /** Update: збереження змін, заміна зображення, синхронізація номерів. */
    public function update(UpdateHotelRequest $request, Hotel $hotel): RedirectResponse
    {
        DB::transaction(function () use ($request, $hotel) {
            $hotel->fill($this->hotelAttributes($request));

            if ($request->hasFile('image')) {
                $old = $hotel->image_path;
                $hotel->image_path = $request->file('image')->store('hotels', 'public');
                DB::afterCommit(fn () => $old && Storage::disk('public')->delete($old));
            }
            $hotel->save();

            $this->syncRooms($hotel, $request->validated('rooms'));
            $hotel->amenities()->sync($request->validated('amenities', []));

            $remove = $hotel->images()->whereIn('id', $request->validated('remove_images', []))->get();
            foreach ($remove as $image) {
                Storage::disk('public')->delete($image->path);
                $image->delete();
            }
            $this->storeGallery($hotel, $request);
        });

        return redirect()->route('admin.hotels.show', $hotel)
            ->with('success', "Зміни в готелі «{$hotel->title}» збережено.");
    }

    /**
     * Delete: фізичне видалення дозволене лише для готелів без бронювань.
     * Готелі з бронюваннями переводяться в архів.
     */
    public function destroy(Hotel $hotel): RedirectResponse
    {
        if ($hotel->bookings()->exists()) {
            return back()->with('error',
                "Готель «{$hotel->title}» має бронювання, тому його не можна видалити. Перенесіть його до архіву.");
        }

        $paths = $hotel->images()->pluck('path')->push($hotel->image_path)->filter()->all();
        $title = $hotel->title;
        $hotel->delete();
        Storage::disk('public')->delete($paths);

        return redirect()->route('admin.hotels.index')->with('success', "Готель «{$title}» видалено.");
    }

    /** Керування статусом публікації: чернетка / опубліковано / архів. */
    public function updateStatus(Request $request, Hotel $hotel): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Hotel::STATUSES))]]);

        $hotel->update(['status' => $data['status']]);

        $messages = [
            Hotel::STATUS_PUBLISHED => 'опубліковано — він доступний у каталозі',
            Hotel::STATUS_ARCHIVED => 'перенесено до архіву — нові бронювання заборонені',
            Hotel::STATUS_DRAFT => 'переведено в чернетку — його приховано з каталогу',
        ];

        return back()->with('success', "Готель «{$hotel->title}» {$messages[$data['status']]}.");
    }

    /** Перегляд заявок (бронювань) на конкретний готель. */
    public function bookings(Request $request, Hotel $hotel): View
    {
        $status = $request->query('status');

        $bookings = $hotel->bookings()
            ->with(['user', 'room'])
            ->when(in_array($status, [Booking::STATUS_ACTIVE, Booking::STATUS_CANCELLED], true),
                fn ($q) => $q->where('status', $status))
            ->orderBy('check_in')
            ->paginate(20)
            ->withQueryString();

        return view('admin.hotels.bookings', [
            'hotel' => $hotel,
            'bookings' => $bookings,
            'counts' => [
                'all' => $hotel->bookings()->count(),
                'active' => $hotel->bookings()->active()->count(),
                'cancelled' => $hotel->bookings()->cancelled()->count(),
            ],
        ]);
    }

    /* ------------------------------------------------------------------ */

    private function formData(Hotel $hotel): array
    {
        return [
            'hotel' => $hotel,
            'categories' => Category::orderBy('name')->get(),
            'amenities' => Amenity::orderBy('name')->get(),
            'statuses' => Hotel::STATUSES,
        ];
    }

    private function hotelAttributes(HotelRequest $request): array
    {
        return $request->safe()->only([
            'category_id', 'title', 'city', 'address', 'stars', 'short_description', 'description',
            'starts_at', 'ends_at', 'check_in_time', 'check_out_time', 'capacity', 'status',
        ]);
    }

    /** Оновлює наявні, додає нові та видаляє прибрані типи номерів. */
    private function syncRooms(Hotel $hotel, array $rooms): void
    {
        $keep = [];
        foreach ($rooms as $data) {
            $attributes = [
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'max_guests' => (int) $data['max_guests'],
                'price_per_night' => (int) $data['price_per_night'],
                'quantity' => (int) $data['quantity'],
            ];

            $room = ! empty($data['id']) ? $hotel->rooms()->find($data['id']) : null;
            $room ? $room->update($attributes) : $room = $hotel->rooms()->create($attributes);
            $keep[] = $room->id;
        }

        // Типи з бронюваннями відфільтровано на етапі валідації (UpdateHotelRequest).
        $hotel->rooms()->whereNotIn('id', $keep)->delete();
    }

    private function storeGallery(Hotel $hotel, HotelRequest $request): void
    {
        $order = (int) $hotel->images()->max('sort_order');
        foreach ($request->file('gallery', []) as $file) {
            $hotel->images()->create([
                'path' => $file->store('hotels/gallery', 'public'),
                'sort_order' => ++$order,
            ]);
        }
    }
}
