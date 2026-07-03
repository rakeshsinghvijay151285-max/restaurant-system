<?php

namespace App\Models;

/**
 * Booking Model
 *
 * Represents a table booking (online or offline) at a restaurant.
 * Links to user (customer), restaurant, and multiple tables via pivot.
 */
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_id',
        'user_id',
        'booking_type',
        'booking_date',
        'start_time',
        'end_time',
        'guest_count',
        'status',
        'special_requests',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'start_time' => 'datetime:H:i',
            'end_time' => 'datetime:H:i',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Tables reserved in this booking */
    public function tables(): BelongsToMany
    {
        return $this->belongsToMany(
            RestaurantTable::class,
            'booking_table',
            'booking_id',
            'restaurant_table_id'
        )->withTimestamps();
    }

    /** Payments linked to this booking (e.g. advance) */
    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
