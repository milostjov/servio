<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_number',
        'service_id',
        'slot_id',
        'scheduled_at',
        'scheduled_until',
        'city_id',
        'municipality_id',
        'street_id',
        'quantity',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_city',
        'customer_municipality',
        'customer_street',
        'customer_street_number',
        'customer_apartment_number',
        'customer_note',
        'status',
        'price_amount',
        'currency',
        'expires_at',
        'paid_at',
        'confirmed_at',
        'canceled_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'price_amount' => 'integer',
            'quantity' => 'integer',
            'scheduled_at' => 'datetime',
            'scheduled_until' => 'datetime',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'canceled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function street(): BelongsTo
    {
        return $this->belongsTo(Street::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(Slot::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class);
    }

    public function customerAddress(): string
    {
        $parts = [
            $this->customer_street,
            $this->customer_street_number,
        ];

        if ($this->customer_apartment_number) {
            $parts[] = 'stan '.$this->customer_apartment_number;
        }

        $parts[] = $this->customer_municipality;
        $parts[] = $this->customer_city;

        return implode(', ', array_filter($parts));
    }

    public function scheduledLabel(): ?string
    {
        if (! $this->scheduled_at) {
            return $this->slot?->starts_at?->format('d.m.Y H:i');
        }

        $end = $this->scheduled_until?->format('H:i');

        return trim($this->scheduled_at->format('d.m.Y H:i').($end ? ' - '.$end : ''));
    }

    public function quantityLabel(): string
    {
        return $this->quantity.' '.($this->quantity === 1 ? 'jedinica' : 'jedinice');
    }
}
