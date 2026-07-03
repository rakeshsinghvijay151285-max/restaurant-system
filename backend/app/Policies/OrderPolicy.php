<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Order Policy
 *
 * Customers can view/create their orders; restaurant staff and delivery partners
 * can view/update orders for their scope.
 */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->id === $order->user_id) {
            return true;
        }
        if ($user->deliveryPartner && $order->delivery_partner_id === $user->deliveryPartner->id) {
            return true;
        }
        return $user->canManageRestaurant($order->restaurant_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Order $order): bool
    {
        return $user->canManageRestaurant($order->restaurant_id)
            || ($user->deliveryPartner && $order->delivery_partner_id === $user->deliveryPartner->id);
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->canManageRestaurant($order->restaurant_id) && $order->status === 'pending';
    }
}
