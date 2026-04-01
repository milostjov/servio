<?php

namespace App\Models;

use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'provider',
        'type',
        'status',
        'reference',
        'reference_number',
        'payment_code',
        'amount',
        'currency',
        'purpose',
        'recipient_name',
        'recipient_account',
        'debtor_name',
        'ips_payload',
        'qr_image_path',
        'paid_at',
        'expires_at',
        'provider_response',
    ];

    protected function casts(): array
    {
        return [
            'provider' => PaymentProvider::class,
            'type' => PaymentType::class,
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
            'provider_response' => 'array',
        ];
    }

    protected function recipientAccount(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => PaymentRecipient::formatDisplayAccountNumber($value),
            set: fn (?string $value) => PaymentRecipient::formatDisplayAccountNumber($value),
        );
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function getIpsPayloadDataAttribute(): array
    {
        $decoded = json_decode($this->ips_payload ?? '', true);

        return is_array($decoded) ? $decoded : [];
    }

    public function referenceNumber(): ?string
    {
        return $this->reference_number ?: data_get($this->ips_payload_data, 'data.RO');
    }
}