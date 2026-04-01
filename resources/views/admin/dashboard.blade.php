@extends('layouts.admin')

@section('title', __('admin.dashboard_title'))

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'dashboard'])

        <div class="stats">
            <div class="stat"><small>{{ __('admin.stats.services') }}</small><strong>{{ $serviceCount }}</strong></div>
            <div class="stat"><small>{{ __('admin.stats.workweek') }}</small><strong>{{ $scheduleRuleCount }}</strong></div>
            <div class="stat"><small>{{ __('admin.stats.bookings') }}</small><strong>{{ $bookingCount }}</strong></div>
            <div class="stat"><small>{{ __('admin.stats.awaiting_payment') }}</small><strong>{{ $awaitingPaymentCount }}</strong></div>
            <div class="stat"><small>{{ __('admin.stats.paid') }}</small><strong>{{ $paidCount }}</strong></div>
        </div>

        <div class="panel stack">
            <div>
                <h2>{{ __('admin.dashboard_heading') }}</h2>
                <p class="muted">{{ __('admin.dashboard_text') }}</p>
            </div>
            <div class="nav">
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('admin.cities.index') }}">{{ __('admin.cities') }}</a>
                    <a href="{{ route('admin.municipalities.index') }}">{{ __('admin.municipalities') }}</a>
                    <a href="{{ route('admin.payment-recipients.index') }}">{{ __('admin.quick_links.payment_recipients') }}</a>
                @endif
                <a href="{{ route('admin.services.index') }}">{{ __('admin.quick_links.services') }}</a>
                <a href="{{ route('admin.slots.index') }}">{{ __('admin.quick_links.workweek') }}</a>
                <a href="{{ route('admin.bookings.index') }}">{{ __('admin.quick_links.bookings') }}</a>
                <a href="{{ route('admin.payments.index') }}">{{ __('admin.quick_links.payments') }}</a>
            </div>
        </div>
    </div>
@endsection
