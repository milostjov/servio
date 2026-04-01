@extends('layouts.public')

@section('title', __('booking.reservation_created_title'))

@section('content')
    <section class="hero">
        <div class="eyebrow">{{ __('booking.show.eyebrow') }}</div>
        <h1>{{ __('booking.show.heading') }}</h1>
        <p class="lead">{{ __('booking.show.lead') }}</p>
    </section>

    <div class="grid equal-columns">
        <section class="panel">
            <h2>{{ __('booking.show.details_title') }}</h2>
            <div class="summary">
                <div><strong>{{ __('booking.show.booking_number') }}:</strong> {{ $booking->booking_number }}</div>
                <div><strong>{{ __('booking.show.status') }}:</strong> {{ $booking->status->value }}</div>
                <div><strong>{{ __('booking.show.service') }}:</strong> {{ display_text($booking->service?->name) }}</div>
                <div><strong>{{ __('booking.show.quantity') }}:</strong> {{ $booking->quantityLabel() }}</div>
                <div><strong>{{ __('booking.show.scheduled_at') }}:</strong> {{ $booking->scheduledLabel() }}</div>
                <div><strong>{{ __('booking.show.price') }}:</strong> {{ number_format($booking->price_amount / 100, 2, ',', '.') }} {{ $booking->currency }}</div>
                <div><strong>{{ __('booking.show.address') }}:</strong> {{ display_text($booking->customerAddress()) }}</div>
                <div><strong>{{ __('booking.show.expires_at') }}:</strong> {{ $booking->expires_at?->format('d.m.Y H:i') }}</div>
            </div>
        </section>

        <section class="panel">
            <h2>{{ __('booking.show.payment_title') }}</h2>
            @if($payment)
                @php($contactAdmin = $booking->service?->primaryAdmin())
                <div class="summary">
                    <div><strong>{{ __('booking.show.status') }}:</strong> {{ $payment->status->value }}</div>
                    <div><strong>{{ __('booking.show.reference') }}:</strong> {{ $payment->reference }}</div>
                    <div><strong>{{ __('booking.show.purpose') }}:</strong> {{ $payment->purpose }}</div>
                    <div><strong>{{ __('booking.show.recipient') }}:</strong> {{ display_text($payment->recipient_name) }}</div>
                    <div><strong>{{ __('booking.show.recipient_account') }}:</strong> {{ $payment->recipient_account }}</div>
                    <div><strong>{{ __('booking.show.payment_code') }}:</strong> {{ $payment->payment_code }}</div>
                    @if($contactAdmin)
                        <div><strong>{{ __('booking.show.service_contact') }}:</strong> {{ display_text($contactAdmin->name) }}</div>
                        <div><strong>{{ __('booking.show.contact_phone') }}:</strong> {{ $contactAdmin->phone }}</div>
                        <div><strong>{{ __('booking.show.contact_email') }}:</strong> {{ $contactAdmin->email }}</div>
                    @endif
                </div>
            @else
                <div class="error-box">{{ __('booking.show.payment_missing') }}</div>
            @endif
        </section>
    </div>

    @if($payment && !empty($ipsPayload))
        <section class="panel" style="margin-top: 18px;">
            <h2>{{ __('booking.show.qr_title') }}</h2>
            <div class="grid qr-columns">
                <div class="card" style="padding: 16px; text-align: center;">
                    <img src="{{ route('booking.qr.svg', $booking) }}" alt="IPS QR kod" style="width: 100%; max-width: 280px; height: auto;">
                    <div style="margin-top: 12px;" class="summary">
                        <a class="button" href="{{ route('booking.pdf', $booking) }}" target="_blank">{{ __('common.download_pdf') }}</a>
                    </div>

                    @if(($ipsValidation['valid'] ?? false) !== true)
                        <div class="error-box">
                            {{ __('booking.show.qr_warning') }}
                        </div>
                    @endif
                </div>

                <div>
                    <h3>{{ __('booking.show.payment_data') }}</h3>
                    <div class="summary">
                        @if($ipsValidation)
                            <div><strong>{{ __('booking.show.validation') }}:</strong> {{ ($ipsValidation['valid'] ?? false) ? 'OK' : ($ipsValidation['message'] ?? __('booking.show.validation_invalid')) }}</div>

                            @foreach(($ipsValidation['errors'] ?? []) as $validationError)
                                <div><strong>{{ __('booking.show.validation_error') }}:</strong> {{ $validationError }}</div>
                            @endforeach
                        @endif

                        @foreach(($ipsPayload['data'] ?? []) as $key => $value)
                            <div><strong>{{ $key }}:</strong> {{ $value }}</div>
                        @endforeach
                    </div>

                    <div class="field" style="margin-top: 18px;">
                        <label for="ips_qr_string">{{ __('booking.show.qr_string') }}</label>
                        <textarea id="ips_qr_string" rows="6" readonly>{{ $ipsPayload['qr_string'] ?? '' }}</textarea>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <a class="button secondary" href="{{ route('booking.index') }}" style="margin-top: 18px;">{{ __('booking.create.back_to_services') }}</a>
@endsection

