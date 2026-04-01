<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('booking.pdf_title') }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1f1a17;
            font-size: 12px;
            line-height: 1.45;
            margin: 28px;
        }
        .header {
            border-bottom: 2px solid #bb3e03;
            padding-bottom: 14px;
            margin-bottom: 20px;
        }
        .eyebrow {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #bb3e03;
            margin-bottom: 6px;
        }
        h1, h2, h3, p {
            margin: 0;
        }
        h1 {
            font-size: 24px;
            margin-bottom: 4px;
        }
        .lead {
            color: #5e554d;
        }
        .grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .grid td {
            vertical-align: top;
            width: 50%;
            padding: 0 12px 0 0;
        }
        .panel {
            border: 1px solid #ddd1c3;
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 14px;
            min-height: 160px;
        }
        .panel h2 {
            font-size: 15px;
            margin-bottom: 10px;
        }
        .summary-row {
            margin-bottom: 7px;
        }
        .summary-row strong {
            display: inline-block;
            min-width: 130px;
        }
        .qr-box {
            text-align: center;
            border: 1px solid #ddd1c3;
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 14px;
        }
        .qr-box img {
            width: 220px;
            height: 220px;
            margin-bottom: 8px;
        }
        .notice {
            background: #fff3eb;
            border: 1px solid #f0c7b5;
            color: #9d3105;
            border-radius: 12px;
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .footer {
            margin-top: 18px;
            font-size: 11px;
            color: #6b6159;
        }
        .mono {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 11px;
            word-break: break-all;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="eyebrow">{{ __('booking.hero_eyebrow') }}</div>
        <h1>{{ __('booking.pdf.heading') }}</h1>
        <p class="lead">{{ __('booking.pdf.lead', ['booking' => $booking->booking_number]) }}</p>
    </div>

    @if(($ipsPayload['validation']['valid'] ?? true) !== true)
        <div class="notice">
            {{ __('booking.pdf.validation_notice') }}
        </div>
    @endif

    <table class="grid">
        <tr>
            <td>
                <div class="panel">
                    <h2>{{ __('booking.pdf.booking_title') }}</h2>
                    <div class="summary-row"><strong>{{ __('booking.pdf.booking_number') }}:</strong> {{ $booking->booking_number }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.service') }}:</strong> {{ display_text($booking->service?->name) }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.quantity') }}:</strong> {{ $booking->quantityLabel() }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.scheduled_at') }}:</strong> {{ $booking->scheduledLabel() }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.amount') }}:</strong> {{ number_format($booking->price_amount / 100, 2, ',', '.') }} {{ $booking->currency }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.expires_at') }}:</strong> {{ $booking->expires_at?->format('d.m.Y H:i') }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.client') }}:</strong> {{ display_text($booking->customer_name) }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.phone') }}:</strong> {{ $booking->customer_phone }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.address') }}:</strong> {{ display_text($booking->customerAddress()) }}</div>
                </div>
            </td>
            <td>
                <div class="qr-box">
                    <h2 style="margin-bottom: 10px;">{{ __('booking.pdf.qr_title') }}</h2>
                    @if($qrSvgDataUri)
                        <img src="{{ $qrSvgDataUri }}" alt="IPS QR kod">
                    @else
                        <p>{{ __('booking.pdf.qr_missing') }}</p>
                    @endif
                    <p>{{ $payment->reference }}</p>
                </div>
            </td>
        </tr>
    </table>

    <table class="grid">
        <tr>
            <td>
                <div class="panel">
                    <h2>{{ __('booking.pdf.payment_title') }}</h2>
                    <div class="summary-row"><strong>{{ __('booking.pdf.recipient') }}:</strong> {{ display_text($payment->recipient_name) }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.account') }}:</strong> {{ $payment->recipient_account }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.payment_code') }}:</strong> {{ $payment->payment_code }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.purpose') }}:</strong> {{ $payment->purpose }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.status') }}:</strong> {{ $payment->status->value }}</div>
                    <div class="summary-row"><strong>{{ __('booking.pdf.amount') }}:</strong> {{ number_format($payment->amount / 100, 2, ',', '.') }} {{ $payment->currency }}</div>
                </div>
            </td>
            <td>
                <div class="panel">
                    <h2>{{ __('booking.pdf.contact_title') }}</h2>
                    @if($contactAdmin)
                        <div class="summary-row"><strong>{{ __('booking.pdf.contact_person') }}:</strong> {{ display_text($contactAdmin->name) }}</div>
                        <div class="summary-row"><strong>{{ __('booking.pdf.phone') }}:</strong> {{ $contactAdmin->phone }}</div>
                        <div class="summary-row"><strong>Email:</strong> {{ $contactAdmin->email }}</div>
                    @else
                        <div class="summary-row">{{ __('booking.pdf.contact_missing') }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="panel">
        <h2>{{ __('booking.pdf.qr_string') }}</h2>
        <div class="mono">{{ $ipsPayload['qr_string'] ?? '' }}</div>
    </div>

    <div class="footer">
        {{ __('booking.pdf.generated_at', ['datetime' => now()->format('d.m.Y H:i')]) }}
    </div>
</body>
</html>
