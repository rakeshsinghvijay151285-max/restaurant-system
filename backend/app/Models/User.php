<?php

namespace App\Models;

/**
 * User Model
 *
 * Represents all system users: customers, restaurant admins, delivery partners, super admin.
 * Uses Laravel Sanctum for API token authentication.
 */
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'avatar',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** User's table bookings (as customer) */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** User's food orders */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** If user is delivery partner, their profile */
    public function deliveryPartner(): HasOne
    {
        return $this->hasOne(DeliveryPartner::class);
    }

    /** Restaurants this user is staff of (restaurant_admin/staff) */
    public function restaurantStaff(): HasMany
    {
        return $this->hasMany(RestaurantStaff::class);
    }

    /** Payments made by this user */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Check if user has a given role */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /** Check if user is super admin */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    /** Check if user can manage a specific restaurant */
    public function canManageRestaurant(int $restaurantId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        return $this->restaurantStaff()->where('restaurant_id', $restaurantId)->exists();
    }
}
