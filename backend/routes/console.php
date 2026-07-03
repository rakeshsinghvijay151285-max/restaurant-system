<?php

/**
 * Console Routes & Laravel Schedule
 *
 * Schedule is used for sending reminder emails, reports, and cleanup tasks.
 */

use Illuminate\Support\Facades\Schedule;

// Send booking reminder emails (e.g. one day before)
Schedule::job(new \App\Jobs\SendBookingReminderEmail)->dailyAt('09:00');

// Optional: daily summary for restaurant admins
Schedule::job(new \App\Jobs\SendDailySummaryEmail)->dailyAt('08:00');

// Clean old failed jobs (optional)
Schedule::command('queue:prune-failed --hours=168')->weekly();
