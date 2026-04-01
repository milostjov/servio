@extends('layouts.public')

@section('title', __('common.app_name').' Booking')

@section('content')
    <section class="hero">
        <div class="eyebrow">{{ __('booking.hero_eyebrow') }}</div>
        <h1>{{ __('booking.hero_title') }}</h1>
        <p class="lead">{{ __('booking.hero_lead') }}</p>
    </section>

    @if($errors->any())
        <div class="error-box">{{ $errors->first() }}</div>
    @endif

    <section class="grid">
        @forelse($services as $service)
            <article class="card">
                <div class="meta">
                    <span class="pill">{{ $service->duration_minutes }} min</span>
                    <span class="pill">{{ $service->currency }}</span>
                </div>
                <h2>{{ display_text($service->name) }}</h2>
                <p>{{ display_text($service->description) }}</p>
                <div class="summary" style="margin-bottom: 12px;">
                    <div><strong>{{ __('booking.recipient') }}:</strong> {{ $service->paymentRecipient?->company_name ? display_text($service->paymentRecipient->company_name) : __('booking.default_recipient') }}</div>
                    @php($contactAdmin = $service->primaryAdmin())
                    @if($contactAdmin)
                        <div><strong>{{ __('booking.contact') }}:</strong> {{ display_text($contactAdmin->name) }}</div>
                        <div><strong>{{ __('booking.phone') }}:</strong> {{ $contactAdmin->phone }}</div>
                    @endif
                </div>
                <div class="price">{{ number_format($service->price_amount / 100, 2, ',', '.') }} {{ $service->currency }}</div>
                <a class="button" href="{{ route('booking.create', ['service' => $service->id]) }}">{{ __('booking.choose_slot') }}</a>
            </article>
        @empty
            <article class="panel">
                <h2>{{ __('booking.no_services_title') }}</h2>
                <p>{{ __('booking.no_services_text') }}</p>
            </article>
        @endforelse
    </section>
@endsection
