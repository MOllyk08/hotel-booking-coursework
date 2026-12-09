<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    /** Сторінка статистики: ключові показники та рейтинг готелів. */
    public function __invoke(): View
    {
        $metrics = [
            'hotels_total' => Hotel::count(),
            'hotels_published' => Hotel::published()->count(),
            'users_total' => User::where('role', User::ROLE_USER)->count(),
            'bookings_active' => Booking::active()->count(),
            'bookings_cancelled' => Booking::cancelled()->count(),
            'revenue' => (int) Booking::active()->sum('total_price'),
            'nights' => (int) Booking::active()->sum('nights'),
            'capacity' => (int) Hotel::published()->sum('capacity'),
        ];

        // П'ять готелів з найбільшою кількістю активних бронювань.
        $topHotels = Hotel::query()
            ->with('category')
            ->withCount(['bookings as active_bookings_count' => fn ($q) => $q->active()])
            ->withSum(['bookings as active_revenue' => fn ($q) => $q->active()], 'total_price')
            ->orderByDesc('active_bookings_count')
            ->orderBy('title')
            ->take(5)
            ->get();

        $byCategory = Category::query()
            ->withCount(['hotels', 'hotels as published_count' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get()
            ->map(function (Category $category) {
                $category->active_bookings = Booking::active()
                    ->whereHas('hotel', fn ($q) => $q->where('category_id', $category->id))
                    ->count();

                return $category;
            });

        // Динаміка створення бронювань за останні 6 місяців.
        $months = collect(range(5, 0))->map(function (int $ago) {
            $start = Carbon::now()->startOfMonth()->subMonths($ago);

            return [
                'label' => $start->translatedFormat('M Y'),
                'total' => Booking::whereBetween('created_at', [$start, $start->copy()->endOfMonth()])->count(),
            ];
        });

        $cancelRate = ($metrics['bookings_active'] + $metrics['bookings_cancelled']) > 0
            ? round($metrics['bookings_cancelled'] * 100 / ($metrics['bookings_active'] + $metrics['bookings_cancelled']), 1)
            : 0;

        return view('admin.statistics', compact('metrics', 'topHotels', 'byCategory', 'months', 'cancelRate'));
    }
}
