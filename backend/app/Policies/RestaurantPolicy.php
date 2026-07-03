<?php

namespace App\Policies;

use App\Models\Restaurant;
use App\Models\User;

/**
 * Restaurant Policy
 *
 * Super admin can do everything; restaurant_admin can manage own restaurant(s).
 * Customers can only view active restaurants.
 */
class RestaurantPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Restaurant $restaurant): bool
    {
        if ($restaurant->is_active) {
            return true;
        }
        return $user->canManageRestaurant($restaurant->id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Restaurant $restaurant): bool
    {
        return $user->canManageRestaurant($restaurant->id);
    }

    public function delete(User $user, Restaurant $restaurant): bool
    {
        return $user->isSuperAdmin();
    }
}
