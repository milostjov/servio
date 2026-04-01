<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentRecipient extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'company_name',
        'address',
        'account_number',
        'payment_code',
        'currency',
        'purpose_prefix',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected function accountNumber(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => self::formatDisplayAccountNumber($value),
            set: fn (?string $value) => self::formatDisplayAccountNumber($value),
        );
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function normalizedAccountNumber(): string
    {
        return self::normalizeAccountNumber($this->getRawOriginal('account_number') ?: $this->account_number);
    }

    public static function normalizeAccountNumber(?string $value): string
    {
        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

        if (strlen($digits) < 5) {
            return $digits;
        }

        if (strlen($digits) === 18) {
            return $digits;
        }

        if (strlen($digits) <= 5) {
            return $digits;
        }

        $bank = substr($digits, 0, 3);
        $control = substr($digits, -2);
        $account = substr($digits, 3, -2);

        return $bank.str_pad($account, 13, '0', STR_PAD_LEFT).$control;
    }

    public static function formatDisplayAccountNumber(?string $value): string
    {
        $normalized = self::normalizeAccountNumber($value);

        if (strlen($normalized) !== 18) {
            return (string) $value;
        }

        $bank = substr($normalized, 0, 3);
        $account = ltrim(substr($normalized, 3, 13), '0');
        $control = substr($normalized, -2);

        if ($account === '') {
            $account = '0';
        }

        return sprintf('%s-%s-%s', $bank, $account, $control);
    }

    public static function isValidAccountNumber(?string $value): bool
    {
        return strlen(self::normalizeAccountNumber($value)) === 18;
    }
}