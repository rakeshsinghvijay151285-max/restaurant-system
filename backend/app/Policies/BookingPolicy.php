<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Booking Policy
 *
 * Authorizes actions on bookings: view, create, update, cancel.
 * Customers can manage their own; restaurant staff/super_admin can manage any for their restaurant.
 */
class BookingPolicy
{
    /**
     * Determine whether the user can view any bookings.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the booking.
     */
    public function view(User $user, Booking $booking): bool
    {
        if ($user->id === $booking->user_id) {
            return true;
        }
        return $user->canManageRestaurant($booking->restaurant_id);
    }

    /**
     * Determine whether the user can create bookings.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the booking.
     */
    public function update(User $user, Booking $booking): bool
    {
        if ($booking->status === 'cancelled' || $booking->status === 'completed') {
            return false;
        }
        if ($user->id === $booking->user_id) {
            return true;
        }
        return $user->canManageRestaurant($booking->restaurant_id);
    }

    /**
     * Determine whether the user can delete/cancel the booking.
     */
    public function delete(User $user, Booking $booking): bool
    {
        return $this->update($user, $booking);
    }
}
