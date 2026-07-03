<?php

namespace App\Models;

/**
 * Restaurant Model
 *
 * Master entity for a restaurant: details, operating hours, S3 images.
 * Has many tables, menu categories, staff, bookings, orders.
 */
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Restaurant extends Model
{
    use HasFactory;

    protected $appends = ['logo_url', 'cover_image_url']; // Optional: remove if you prefer to add only in API response

    protected $fillable = [
        'name',
        'slug',
        'description',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'phone',
        'email',
        'logo',
        'cover_image',
        'opening_time',
        'closing_time',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'opening_time' => 'datetime:H:i',
            'closing_time' => 'datetime:H:i',
        ];
    }

    /** Physical tables for dine-in booking */
    public function restaurantTables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class, 'restaurant_id');
    }

    /** Menu categories (e.g. Starters, Main) */
    public function menuCategories(): HasMany
    {
        return $this->hasMany(MenuCategory::class, 'restaurant_id');
    }

    /** Staff assigned to this restaurant */
    public function staff(): HasMany
    {
        return $this->hasMany(RestaurantStaff::class, 'restaurant_id');
    }

    /** Bookings at this restaurant */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'restaurant_id');
    }

    /** Orders for this restaurant */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'restaurant_id');
    }

    /** All menu items through categories */
    public function menuItems(): HasMany
    {
        return $this->hasManyThrough(MenuItem::class, MenuCategory::class, 'restaurant_id', 'menu_category_id');
    }

    /** Full URL for logo (S3 or local). */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? Storage::disk(config('filesystems.default'))->url($this->logo) : null;
    }

    /** Full URL for cover image. */
    public function getCoverImageUrlAttribute(): ?string
    {
        return $this->cover_image ? Storage::disk(config('filesystems.default'))->url($this->cover_image) : null;
    }

    /**
     * Generate unique slug from name (used when creating/updating).
     */
    public static function boot()
    {
        parent::boot();
        static::creating(function (Restaurant $restaurant) {
            if (empty($restaurant->slug)) {
                $restaurant->slug = \Illuminate\Support\Str::slug($restaurant->name);
            }
        });
    }
}
