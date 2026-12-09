<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Hotel;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    /** Подання заявки (бронювання). Маршрут доступний лише авторизованим. */
    public function store(StoreBookingRequest $request, Hotel $hotel): RedirectResponse
    {
        abort_unless(Gate::allows('view', $hotel), 404);

        try {
            $booking = $this->bookings->book($request->user(), $hotel, $request->validated());
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Бронювання підтверджено! Деталі наведено нижче.');
    }

    /** Сторінка підтвердження та перегляду бронювання (лише власник). */
    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);

        $booking->load(['hotel.category', 'room', 'user']);

        return view('bookings.show', compact('booking'));
    }

    /** Скасування власного бронювання — звільняє номер. */
    public function cancel(Booking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        try {
            $this->bookings->cancel($booking);
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Бронювання скасовано. Номер знову доступний для інших гостей.');
    }
}
