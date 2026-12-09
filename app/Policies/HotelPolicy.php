<?php

namespace App\Policies;

use App\Models\Hotel;
use App\Models\User;

class HotelPolicy
{
    /**
     * Публічна сторінка доступна для опублікованих та архівних готелів.
     * Чернетки бачить лише адміністратор (для інших — HTTP 404).
     */
    public function view(?User $user, Hotel $hotel): bool
    {
        return ! $hotel->isDraft() || $user?->isAdmin();
    }

    /** Керування готелями — лише адміністратор. */
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}
