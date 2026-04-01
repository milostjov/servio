<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'booking_prefix',
        'booking_expiry_hours',
        'payment_recipient_id',
        'description',
        'price_amount',
        'currency',
        'duration_minutes',
        'buffer_before_minutes',
        'buffer_after_minutes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_amount' => 'integer',
            'booking_expiry_hours' => 'integer',
            'duration_minutes' => 'integer',
            'buffer_before_minutes' => 'integer',
            'buffer_after_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function paymentRecipient(): BelongsTo
    {
        return $this->belongsTo(PaymentRecipient::class);
    }

    public function scheduleRules(): HasMany
    {
        return $this->hasMany(ScheduleRule::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(Slot::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function blockedPeriods(): HasMany
    {
        return $this->hasMany(BlockedPeriod::class);
    }

    public function admins(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('is_primary')->withTimestamps();
    }

    public function primaryAdmin(): ?User
    {
        if ($this->relationLoaded('admins')) {
            return $this->admins->first(fn (User $user) => (bool) $user->pivot?->is_primary)
                ?? $this->admins->sortBy('name')->first();
        }

        return $this->admins()
            ->orderByDesc('service_user.is_primary')
            ->orderBy('users.name')
            ->first();
    }
}
