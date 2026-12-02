<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

/** Auto-discovered by Laravel 11 (App\Models\Reservation → App\Policies\ReservationPolicy). */
class ReservationPolicy
{
    public function view(User $user, Reservation $reservation): bool
    {
        return ! $user->isFaculty() || $reservation->user_id === $user->id;
    }

    /** Faculty may cancel only their own reservation, and only while it is still Pending. */
    public function cancel(User $user, Reservation $reservation): bool
    {
        return $user->isFaculty()
            && $reservation->user_id === $user->id
            && $reservation->status === Reservation::STATUS_PENDING;
    }

    public function approve(User $user, Reservation $reservation): bool
    {
        return $user->isLabInCharge() && $reservation->status === Reservation::STATUS_PENDING;
    }

    public function reject(User $user, Reservation $reservation): bool
    {
        return $this->approve($user, $reservation);
    }

    public function checkOut(User $user, Reservation $reservation): bool
    {
        return $user->isLabInCharge() && $reservation->status === Reservation::STATUS_APPROVED;
    }

    public function returnItem(User $user, Reservation $reservation): bool
    {
        return $user->isLabInCharge() && $reservation->status === Reservation::STATUS_CHECKED_OUT;
    }
}
