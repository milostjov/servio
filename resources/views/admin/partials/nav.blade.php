@php
    $operationsActive = in_array($active, ['services', 'slots', 'blocked-periods', 'bookings', 'payments'], true);
    $catalogActive = in_array($active, ['cities', 'municipalities', 'payment-recipients'], true);
    $usersActive = in_array($active, ['service-admins'], true);
@endphp

<div class="topbar">
    <div>
        <div class="brand">{{ __('common.app_name') }}</div>
        <div class="muted">{{ __('admin.subtitle') }}</div>
        <div class="brand-tools">
            <span class="locale-chip">{{ __('common.language') }}</span>
            @foreach(config('app.available_locales', []) as $locale => $label)
                <a class="locale-chip {{ app()->getLocale() === $locale ? 'active' : '' }}" href="{{ route('locale.switch', $locale) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="nav">
        <a class="nav-link {{ $active === 'dashboard' ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">{{ __('common.dashboard') }}</a>

        <div class="nav-group {{ $operationsActive ? 'active' : '' }}">
            <div class="nav-group-toggle">{{ __('admin.operations') }}</div>
            <div class="nav-group-panel">
                <div class="nav-group-list">
                    <a href="{{ route('admin.services.index') }}" @class(['active' => $active === 'services'])>{{ __('admin.services') }}</a>
                    <a href="{{ route('admin.slots.index') }}" @class(['active' => $active === 'slots'])>{{ __('admin.workweek') }}</a>
                    <a href="{{ route('admin.blocked-periods.index') }}" @class(['active' => $active === 'blocked-periods'])>{{ __('admin.blocked_periods') }}</a>
                    <a href="{{ route('admin.bookings.index') }}" @class(['active' => $active === 'bookings'])>{{ __('admin.bookings') }}</a>
                    <a href="{{ route('admin.payments.index') }}" @class(['active' => $active === 'payments'])>{{ __('admin.payments') }}</a>
                </div>
            </div>
        </div>

        @if(auth()->user()?->isAdmin())
            <div class="nav-group {{ $catalogActive ? 'active' : '' }}">
                <div class="nav-group-toggle">{{ __('admin.catalog') }}</div>
                <div class="nav-group-panel">
                    <div class="nav-group-list">
                        <a href="{{ route('admin.cities.index') }}" @class(['active' => $active === 'cities'])>{{ __('admin.cities') }}</a>
                        <a href="{{ route('admin.municipalities.index') }}" @class(['active' => $active === 'municipalities'])>{{ __('admin.municipalities') }}</a>
                        <a href="{{ route('admin.payment-recipients.index') }}" @class(['active' => $active === 'payment-recipients'])>{{ __('admin.payment_recipients') }}</a>
                    </div>
                </div>
            </div>

            <div class="nav-group {{ $usersActive ? 'active' : '' }}">
                <div class="nav-group-toggle">{{ __('admin.users') }}</div>
                <div class="nav-group-panel">
                    <div class="nav-group-list">
                        <a href="{{ route('admin.service-admins.index') }}" @class(['active' => $active === 'service-admins'])>{{ __('admin.service_admins') }}</a>
                    </div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="button">{{ __('common.logout') }}</button>
        </form>
    </div>
</div>
