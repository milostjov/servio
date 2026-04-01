<?php

namespace App\Services;

use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Booking;
use App\Models\PaymentRecipient;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class IpsPaymentService
{
    private const MAX_PARTY_TAG_LENGTH = 70;
    private const MAX_PURPOSE_LENGTH = 35;
    private const MAX_RO_LENGTH = 25;

    public function buildPaymentData(Booking $booking, string $reference, Carbon $expiresAt): array
    {
        $booking->loadMissing('service.paymentRecipient');

        $paymentRecipient = $booking->service?->paymentRecipient
            ?? PaymentRecipient::query()->where('is_default', true)->where('is_active', true)->first();

        if (! $paymentRecipient) {
            throw new RuntimeException('Nije definisan aktivan primalac uplate za izabranu uslugu.');
        }

        $currency = $paymentRecipient->currency ?: $booking->currency;
        $paymentCode = $paymentRecipient->payment_code ?: '289';
        $purpose = $this->truncateSingleLine(sprintf('%s %s', $paymentRecipient->purpose_prefix, $booking->booking_number), self::MAX_PURPOSE_LENGTH);

        $recipientBlock = $this->buildRecipientBlock($paymentRecipient->company_name, $paymentRecipient->address);
        $payerBlock = $this->buildPayerBlock($booking);
        $referenceNumber = $this->buildReferenceNumber($booking);
        $normalizedRecipientAccount = $paymentRecipient->normalizedAccountNumber();

        $payloadData = [
            'K' => 'PR',
            'V' => '01',
            'C' => '1',
            'R' => $normalizedRecipientAccount,
            'N' => $recipientBlock,
            'I' => sprintf('%s%s', $currency, $this->formatAmount($booking->price_amount)),
            'SF' => $paymentCode,
            'S' => $purpose,
            'RO' => $referenceNumber,
        ];

        if ($payerBlock !== null) {
            $payloadData['P'] = $payerBlock;
        }

        $qrString = $this->buildQrString($payloadData);

        return [
            'provider' => PaymentProvider::Ips,
            'type' => PaymentType::Qr,
            'status' => PaymentStatus::Pending,
            'reference' => $reference,
            'payment_code' => $paymentCode,
            'reference_number' => $referenceNumber,
            'amount' => $booking->price_amount,
            'currency' => $currency,
            'purpose' => $purpose,
            'recipient_name' => $paymentRecipient->company_name,
            'recipient_account' => $paymentRecipient->account_number,
            'debtor_name' => $booking->customer_name,
            'ips_payload' => json_encode([
                'recipient_id' => $paymentRecipient->id,
                'data' => $payloadData,
                'qr_string' => $qrString,
                'validation' => $this->validateQrString($qrString),
                'expires_at' => $expiresAt->toIso8601String(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'expires_at' => $expiresAt,
        ];
    }

    public function decodePayload(?string $payload): array
    {
        if (! $payload) {
            return [];
        }

        $decoded = json_decode($payload, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function renderSvg(string $data): string
    {
        $writer = new SvgWriter();
        $result = $writer->write($this->makeQrCode($data));

        return $result->getString();
    }

    public function renderPng(string $data): string
    {
        $writer = new PngWriter();
        $result = $writer->write($this->makeQrCode($data));

        return $result->getString();
    }

    public function validateQrString(string $data): array
    {
        if (! config('booking.ips.validation.enabled', true)) {
            return [
                'valid' => true,
                'source' => 'disabled',
                'message' => 'NBS validacija je iskljucena u konfiguraciji.',
                'errors' => [],
            ];
        }

        try {
            $response = Http::acceptJson()
                ->timeout(config('booking.ips.validation.timeout_seconds', 10))
                ->withHeaders(['Content-Type' => 'text/plain; charset=UTF-8'])
                ->withOptions([
                    'verify' => $this->resolveSslVerificationOption(),
                ])
                ->withBody($data, 'text/plain; charset=UTF-8')
                ->post(config('booking.ips.validation.endpoint'));
        } catch (Throwable $exception) {
            return [
                'valid' => false,
                'source' => 'nbs',
                'message' => 'NBS validator nije dostupan.',
                'errors' => [$this->formatValidationException($exception)],
            ];
        }

        if (! $response->ok()) {
            return [
                'valid' => false,
                'source' => 'nbs',
                'message' => 'NBS validator je vratio HTTP gresku.',
                'errors' => ['HTTP '.$response->status()],
            ];
        }

        $payload = $response->json();
        $status = data_get($payload, 's.code');
        $message = data_get($payload, 's.desc', 'Nepoznat odgovor validatora.');
        $errors = data_get($payload, 'e', []);

        return [
            'valid' => $status === 0,
            'source' => 'nbs',
            'message' => $message,
            'errors' => is_array($errors) ? array_values($errors) : [],
            'response' => is_array($payload) ? $payload : [],
        ];
    }

    public function assertValidQrString(string $data): void
    {
        $validation = $this->validateQrString($data);

        if ($validation['valid'] ?? false) {
            return;
        }

        $details = collect($validation['errors'] ?? [])
            ->filter()
            ->implode(' | ');

        throw new RuntimeException(trim(($validation['message'] ?? 'NBS validacija nije prosla.').' '.$details));
    }

    private function makeQrCode(string $data): QrCode
    {
        return new QrCode(
            data: $data,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Low,
            size: 320,
            margin: 12,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );
    }

    private function buildRecipientBlock(string $companyName, string $address): string
    {
        return $this->formatPartyTag([
            $companyName,
            $address,
        ]);
    }

    private function buildPayerBlock(Booking $booking): ?string
    {
        $addressLine = trim($booking->customer_street.' '.$booking->customer_street_number);

        if ($booking->customer_apartment_number) {
            $addressLine .= ', stan '.$booking->customer_apartment_number;
        }

        $placeLine = trim($booking->customer_city.' '.$booking->customer_municipality);

        return $this->formatPartyTag([
            $booking->customer_name,
            $addressLine,
            $placeLine,
        ]);
    }

    private function buildQrString(array $payloadData): string
    {
        return collect($payloadData)
            ->map(fn (string $value, string $key) => sprintf('%s:%s', $key, str_replace('|', '/', $value)))
            ->implode('|');
    }

    private function formatAmount(int $amount): string
    {
        return number_format($amount / 100, 2, ',', '');
    }

    private function buildReferenceNumber(Booking $booking): string
    {
        $base = '00'.$booking->created_at?->format('ymd').str_pad((string) $booking->id, 10, '0', STR_PAD_LEFT);

        return substr($base, 0, self::MAX_RO_LENGTH);
    }

    private function formatPartyTag(array $lines): ?string
    {
        $prepared = collect($lines)
            ->map(fn (?string $line) => $this->sanitizeLine($line))
            ->filter()
            ->take(3)
            ->values()
            ->all();

        if ($prepared === []) {
            return null;
        }

        $prepared = $this->truncateLinesToTotalLength($prepared, self::MAX_PARTY_TAG_LENGTH);

        return implode("\r\n", $prepared);
    }

    private function truncateLinesToTotalLength(array $lines, int $maxLength): array
    {
        $result = [];
        $remaining = $maxLength;
        $lastIndex = count($lines) - 1;

        foreach ($lines as $index => $line) {
            $separatorLength = $index < $lastIndex ? 2 : 0;
            $allowedLength = max($remaining - $separatorLength, 0);

            if ($allowedLength === 0) {
                break;
            }

            $truncated = Str::of($line)->limit($allowedLength, '')->toString();

            if ($truncated === '') {
                break;
            }

            $result[] = $truncated;
            $remaining -= mb_strlen($truncated) + $separatorLength;
        }

        return $result;
    }

    private function sanitizeLine(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $sanitized = str_replace(["\r", "\n", "\t", '|'], ' ', $value);
        $sanitized = preg_replace('/\s+/u', ' ', trim($sanitized)) ?? '';

        return $sanitized;
    }

    private function truncateSingleLine(string $value, int $maxLength): string
    {
        return Str::of($this->sanitizeLine($value))->limit($maxLength, '')->toString();
    }

    private function resolveSslVerificationOption(): bool|string
    {
        $caBundlePath = config('booking.ips.validation.ca_bundle_path');

        if (is_string($caBundlePath) && $caBundlePath !== '') {
            return $caBundlePath;
        }

        return (bool) config('booking.ips.validation.verify_ssl', true);
    }

    private function formatValidationException(Throwable $exception): string
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'cURL error 60')) {
            return 'SSL validacija prema NBS endpoint-u nije prosla. Lokalni cURL/OpenSSL trust store ne veruje sertifikatu. Podesi CA bundle ili privremeno iskljuci IPS_VALIDATION_VERIFY_SSL samo lokalno.';
        }

        return $message;
    }
}