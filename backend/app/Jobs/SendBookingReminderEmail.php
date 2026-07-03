<?php

namespace App\Jobs;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Send Booking Reminder Email Job
 *
 * Queued job that finds bookings for tomorrow and sends reminder emails to customers.
 * Scheduled in routes/console.php to run daily. Uses Laravel Mail; implement Mailable for production.
 */
class SendBookingReminderEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    /**
     * Execute the job: find confirmed bookings for tomorrow and queue per-booking emails.
     */
    public function handle(): void
    {
        $tomorrow = now()->addDay()->toDateString();
        $bookings = Booking::with(['user', 'restaurant', 'tables'])
            ->where('booking_date', $tomorrow)
            ->where('status', 'confirmed')
            ->get();

        foreach ($bookings as $booking) {
            try {
                // If you have a Mailable: Mail::to($booking->user->email)->send(new BookingReminder($booking));
                Log::info('Booking reminder would be sent', [
                    'booking_id' => $booking->id,
                    'user_email' => $booking->user->email,
                    'restaurant' => $booking->restaurant->name,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Booking reminder failed: '.$e->getMessage());
            }
        }
    }
}
