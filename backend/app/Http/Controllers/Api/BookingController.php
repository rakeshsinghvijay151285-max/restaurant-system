<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Booking Controller (API)
 *
 * CRUD for table bookings (online and offline).
 * Uses StoreBookingRequest for validation and BookingPolicy for authorization.
 */
class BookingController extends Controller
{
    /**
     * List bookings: for current user or for restaurant (if staff/admin).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Booking::with(['restaurant', 'user', 'tables']);

        if (! $user->isSuperAdmin() && ! $user->restaurantStaff()->exists()) {
            $query->where('user_id', $user->id);
        } elseif ($request->has('restaurant_id')) {
            $query->where('restaurant_id', (int) $request->restaurant_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('from_date')) {
            $query->where('booking_date', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->where('booking_date', '<=', $request->to_date);
        }

        $bookings = $query->latest()->paginate($request->get('per_page', 15));
        return response()->json($bookings);
    }

    /**
     * Store a new booking (online or offline).
     */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $user = $request->user();
        $booking = new Booking;
        $booking->restaurant_id = $request->restaurant_id;
        $booking->user_id = $user->id;
        $booking->booking_type = $request->booking_type;
        $booking->booking_date = $request->booking_date;
        $booking->start_time = $request->start_time;
        $booking->end_time = $request->end_time;
        $booking->guest_count = $request->guest_count;
        $booking->status = 'pending';
        $booking->special_requests = $request->special_requests;
        $booking->source = $request->source ?? 'web';
        $booking->save();

        $booking->tables()->sync($request->restaurant_table_ids);

        $booking->load(['restaurant', 'tables']);
        return response()->json(['message' => 'Booking created.', 'booking' => $booking], 201);
    }

    /**
     * Show a single booking.
     */
    public function show(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('view', $booking);
        $booking->load(['restaurant', 'user', 'tables']);
        return response()->json($booking);
    }

    /**
     * Update booking (e.g. confirm, change time); policy allows owner or restaurant staff.
     */
    public function update(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('update', $booking);
        $request->validate([
            'status' => ['sometimes', 'in:pending,confirmed,cancelled,completed'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'special_requests' => ['nullable', 'string', 'max:500'],
        ]);

        $booking->fill($request->only(['status', 'start_time', 'end_time', 'special_requests']));
        $booking->save();
        $booking->load(['restaurant', 'tables']);
        return response()->json(['message' => 'Booking updated.', 'booking' => $booking]);
    }

    /**
     * Cancel booking (soft update status to cancelled).
     */
    public function destroy(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('delete', $booking);
        $booking->update(['status' => 'cancelled']);
        return response()->json(['message' => 'Booking cancelled.']);
    }
}
