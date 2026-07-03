<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Order Controller (API)
 *
 * Create and manage food orders (dine-in, takeaway, delivery).
 * Calculates subtotal from menu items; tax/delivery fee can be applied in a service layer.
 */
class OrderController extends Controller
{
    /**
     * List orders for current user or for restaurant/delivery partner.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::with(['restaurant', 'items.menuItem']);

        if ($user->deliveryPartner) {
            $query->where('delivery_partner_id', $user->deliveryPartner->id);
        } elseif (! $user->isSuperAdmin() && ! $user->restaurantStaff()->exists()) {
            $query->where('user_id', $user->id);
        } else {
            if ($request->has('restaurant_id')) {
                $query->where('restaurant_id', (int) $request->restaurant_id);
            }
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->latest()->paginate($request->get('per_page', 15));
        return response()->json($orders);
    }

    /**
     * Create a new order from cart items.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $user = $request->user();
        $restaurantId = $request->restaurant_id;
        $items = $request->items;
        $orderType = $request->order_type;
        $deliveryAddress = $request->delivery_address;

        $subtotal = 0;
        $orderItemsData = [];
        foreach ($items as $row) {
            $menuItem = MenuItem::where('id', $row['menu_item_id'])->whereHas('menuCategory', fn ($q) => $q->where('restaurant_id', $restaurantId))->firstOrFail();
            $qty = (int) $row['quantity'];
            $unitPrice = $menuItem->price;
            $totalPrice = $unitPrice * $qty;
            $subtotal += $totalPrice;
            $orderItemsData[] = [
                'menu_item_id' => $menuItem->id,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'total_price' => $totalPrice,
                'notes' => $row['notes'] ?? null,
            ];
        }

        $taxAmount = 0;
        $deliveryFee = $orderType === 'delivery' ? 40 : 0; // Example flat delivery fee
        $discountAmount = 0;
        $totalAmount = $subtotal + $taxAmount + $deliveryFee - $discountAmount;

        $order = Order::create([
            'user_id' => $user->id,
            'restaurant_id' => $restaurantId,
            'order_type' => $orderType,
            'status' => 'pending',
            'delivery_address' => $orderType === 'delivery' ? $deliveryAddress : null,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'delivery_fee' => $deliveryFee,
            'discount_amount' => $discountAmount,
            'total_amount' => $totalAmount,
        ]);

        foreach ($orderItemsData as $data) {
            $order->items()->create($data);
        }

        $order->load(['restaurant', 'items.menuItem']);
        return response()->json(['message' => 'Order placed.', 'order' => $order], 201);
    }

    /**
     * Show single order.
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorize('view', $order);
        $order->load(['restaurant', 'items.menuItem', 'deliveryPartner.user']);
        return response()->json($order);
    }

    /**
     * Update order status (restaurant staff or delivery partner).
     */
    public function update(Request $request, Order $order): JsonResponse
    {
        $this->authorize('update', $order);
        $request->validate([
            'status' => ['required', 'in:pending,confirmed,preparing,out_for_delivery,delivered,cancelled'],
        ]);
        $order->update(['status' => $request->status]);
        $order->load(['restaurant', 'items.menuItem']);
        return response()->json(['message' => 'Order updated.', 'order' => $order]);
    }
}
