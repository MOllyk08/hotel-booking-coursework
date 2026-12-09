<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    /** Особистий кабінет: дані користувача та лише його власні бронювання. */
    public function index(Request $request): View
    {
        $user = $request->user();

        $bookings = $user->bookings()
            ->with(['hotel.category', 'room'])
            ->latest('updated_at')
            ->get();

        $summary = [
            'active' => $bookings->filter(fn (Booking $b) => $b->isCurrent())->count(),
            'completed' => $bookings->filter(fn (Booking $b) => $b->isCompleted())->count(),
            'cancelled' => $bookings->filter(fn (Booking $b) => $b->isCancelled())->count(),
            'spent' => $bookings->filter(fn (Booking $b) => $b->isActive())->sum('total_price'),
        ];

        return view('account.index', compact('user', 'bookings', 'summary'));
    }
}
