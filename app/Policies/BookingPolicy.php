<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Користувач має доступ виключно до власних бронювань.
 */
class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id || $user->isAdmin();
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id;
    }
}
