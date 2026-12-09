<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /** Усі бронювання системи з фільтрами за статусом і готелем. */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $hotelId = (int) $request->query('hotel', 0);
        $term = trim((string) $request->query('q', ''));

        $bookings = Booking::query()
            ->with(['user', 'hotel', 'room'])
            ->when(in_array($status, [Booking::STATUS_ACTIVE, Booking::STATUS_CANCELLED], true),
                fn ($q) => $q->where('status', $status))
            ->when($hotelId > 0, fn ($q) => $q->where('hotel_id', $hotelId))
            ->when($term !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'hotels' => Hotel::orderBy('title')->get(['id', 'title']),
            'filters' => ['status' => $status, 'hotel' => $hotelId, 'q' => $term],
        ]);
    }
}
