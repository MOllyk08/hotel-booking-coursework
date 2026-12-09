<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        $users = User::query()
            ->withCount([
                'bookings as active_bookings_count' => fn ($q) => $q->active(),
                'bookings as cancelled_bookings_count' => fn ($q) => $q->cancelled(),
            ])
            ->withSum(['bookings as active_total' => fn ($q) => $q->active()], 'total_price')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")))
            ->orderByRaw("role = 'admin' DESC")
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'term'));
    }
}
