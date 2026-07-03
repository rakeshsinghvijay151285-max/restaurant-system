<?php

namespace App\Jobs;

use App\Models\Restaurant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Send Daily Summary Email Job
 *
 * Queued job that sends daily booking/order summary to restaurant admins.
 * Scheduled in routes/console.php. Implement Mailable and restaurant staff emails for production.
 */
class SendDailySummaryEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function handle(): void
    {
        $yesterday = now()->subDay()->toDateString();
        $restaurants = Restaurant::where('is_active', true)->with('staff.user')->get();

        foreach ($restaurants as $restaurant) {
            $bookingsCount = $restaurant->bookings()->where('booking_date', $yesterday)->count();
            $ordersCount = $restaurant->orders()->whereDate('created_at', $yesterday)->count();
            // Mail::to($restaurant->staff->pluck('user.email'))->send(new DailySummary($restaurant, $bookingsCount, $ordersCount));
            Log::info('Daily summary', [
                'restaurant_id' => $restaurant->id,
                'bookings' => $bookingsCount,
                'orders' => $ordersCount,
            ]);
        }
    }
}
