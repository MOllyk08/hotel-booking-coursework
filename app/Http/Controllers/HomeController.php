<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Hotel;
use App\Services\AvailabilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Головна сторінка: опис сервісу, пошукова форма та актуальні готелі. */
    public function __invoke(AvailabilityService $availability): View
    {
        // Актуальні — опубліковані готелі з майбутньою датою початку сезону.
        $upcoming = Hotel::upcoming()
            ->with('category')
            ->withMin('rooms', 'price_per_night')
            ->orderBy('starts_at')
            ->take(6)
            ->get();

        $freeRooms = $upcoming->mapWithKeys(function (Hotel $hotel) use ($availability) {
            $from = $hotel->firstBookableDate();

            return [$hotel->id => $availability->freeRoomsTotal($hotel, $from, $from->copy()->addDay())];
        });

        $categories = Category::withCount(['hotels' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();

        $cities = Hotel::published()
            ->select('city', DB::raw('COUNT(*) as total'))
            ->groupBy('city')
            ->orderByDesc('total')
            ->orderBy('city')
            ->take(8)
            ->get();

        $stats = [
            'hotels' => Hotel::published()->count(),
            'cities' => Hotel::published()->distinct()->count('city'),
            'rooms' => (int) Hotel::published()->sum('capacity'),
        ];

        return view('home', compact('upcoming', 'freeRooms', 'categories', 'cities', 'stats'));
    }
}
