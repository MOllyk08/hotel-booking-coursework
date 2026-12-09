<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Головна сторінка адміністративної панелі: навігація та загальна інформація. */
    public function __invoke(): View
    {
        $today = Carbon::today()->toDateString();

        return view('admin.dashboard', [
            'counts' => [
                'hotels' => Hotel::count(),
                'published' => Hotel::published()->count(),
                'drafts' => Hotel::where('status', Hotel::STATUS_DRAFT)->count(),
                'archived' => Hotel::where('status', Hotel::STATUS_ARCHIVED)->count(),
                'users' => User::where('role', User::ROLE_USER)->count(),
                'active' => Booking::active()->count(),
                'arrivals' => Booking::active()->whereBetween('check_in', [$today, Carbon::today()->addDays(7)->toDateString()])->count(),
            ],
            'latestBookings' => Booking::with(['user', 'hotel', 'room'])->latest()->take(6)->get(),
            'upcomingHotels' => Hotel::upcoming()->orderBy('starts_at')->take(5)->get(),
        ]);
    }
}
