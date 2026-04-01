@extends('layouts.public')

@section('title', __('booking.new_booking_title'))

@section('content')
    @php
        use Illuminate\Support\Carbon;

        $slotsByDate = $slots->groupBy(fn ($slot) => $slot['starts_at']->toDateString());
        $selectedScheduledAt = old('scheduled_at');
        $selectedDate = $selectedScheduledAt
            ? Carbon::parse($selectedScheduledAt)->toDateString()
            : $slotsByDate->keys()->first();

        $displayEnd = $slots->isNotEmpty()
            ? $slots->last()['starts_at']->copy()
            : now()->copy();

        if ($displayEnd->lt(now()->copy()->endOfMonth())) {
            $displayEnd = now()->copy()->endOfMonth();
        }

        $calendarMonths = collect();
        $monthCursor = now()->copy()->startOfMonth();
        $lastMonth = $displayEnd->copy()->startOfMonth();
        $availableDaysCount = $slotsByDate->count();
        $firstAvailableMonthKey = $slots->first()['starts_at']->format('Y-m') ?? now()->format('Y-m');
        $activeMonthKey = $selectedDate
            ? Carbon::parse($selectedDate)->format('Y-m')
            : $firstAvailableMonthKey;
        $maxSlotQuantity = (int) ($slots->max('remaining_capacity') ?? 1);
        $dayNames = __('booking.create.day_names');

        while ($monthCursor->lte($lastMonth)) {
            $monthKey = $monthCursor->format('Y-m');
            $monthDays = collect();
            $gridStart = $monthCursor->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
            $gridEnd = $monthCursor->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

            for ($date = $gridStart->copy(); $date->lte($gridEnd); $date->addDay()) {
                $dateKey = $date->toDateString();
                $dateSlots = $slotsByDate->get($dateKey, collect());
                $remainingCapacity = $dateSlots->sum('remaining_capacity');

                if (! $date->isSameMonth($monthCursor)) {
                    $status = 'outside';
                    $statusLabel = __('booking.create.calendar.outside_month');
                    $statusReason = __('booking.create.calendar.outside_month_reason');
                } elseif ($dateSlots->isEmpty()) {
                    $status = 'unavailable';
                    $statusLabel = __('booking.create.calendar.unavailable');
                    $statusReason = __('booking.create.calendar.unavailable_reason');
                } elseif ($remainingCapacity <= 2) {
                    $status = 'limited';
                    $statusLabel = __('booking.create.calendar.limited');
                    $statusReason = __('booking.create.calendar.limited_reason');
                } else {
                    $status = 'available';
                    $statusLabel = __('booking.create.calendar.available');
                    $statusReason = __('booking.create.calendar.available_reason');
                }

                $monthDays->push([
                    'date' => $date->copy(),
                    'key' => $dateKey,
                    'status' => $status,
                    'status_label' => $statusLabel,
                    'status_reason' => $statusReason,
                    'slot_count' => $dateSlots->count(),
                    'remaining_capacity' => $remainingCapacity,
                    'is_selected' => $selectedDate === $dateKey,
                    'is_current_month' => $date->isSameMonth($monthCursor),
                ]);
            }

            $calendarMonths->push([
                'key' => $monthKey,
                'label' => $monthCursor->translatedFormat('F Y'),
                'is_active' => $activeMonthKey === $monthKey,
                'days' => $monthDays,
            ]);

            $monthCursor->addMonthNoOverflow()->startOfMonth();
        }
    @endphp

    <style>
        .calendar-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }
        .calendar-title {
            font-size: 24px;
            margin: 0;
            text-transform: capitalize;
        }
        .calendar-nav {
            display: inline-flex;
            gap: 8px;
        }
        .calendar-nav-button {
            width: 44px;
            height: 44px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: white;
            font: inherit;
            cursor: pointer;
        }
        .calendar-nav-button:disabled {
            opacity: .45;
            cursor: not-allowed;
        }
        .calendar-month {
            display: none;
        }
        .calendar-month.active {
            display: block;
        }
        .calendar-day.outside {
            background: #f8f3eb;
            color: #b3a495;
            border-color: #eadfce;
            cursor: default;
        }
        .calendar-day.outside .day-label,
        .calendar-day.outside .day-meta {
            color: #b3a495;
        }
        .today-badge {
            display: inline-block;
            margin-top: 6px;
            padding: 4px 8px;
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent-dark);
            font-size: 11px;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .calendar-status-note {
            margin: 14px 0 18px;
            padding: 12px 14px;
            border-radius: 16px;
            background: #f8f3eb;
            border: 1px solid var(--line);
            color: var(--muted);
            font-size: 14px;
        }
    </style>

    <section class="hero">
        <div class="eyebrow">{{ __('booking.new_booking_title') }}</div>
        <h1>{{ display_text($service->name) }}</h1>
        <p class="lead">{{ display_text($service->description) }}</p>
    </section>

    @if($errors->any())
        <div class="error-box">{{ $errors->first() }}</div>
    @endif

    <div class="grid two-column">
        <section class="panel">
            <h2>{{ __('booking.create.heading') }}</h2>
            <p class="muted">{{ __('booking.create.lead') }}</p>

            <div class="calendar">
                <div class="calendar-legend">
                    <span class="legend-item"><span class="legend-dot available"></span> {{ __('booking.create.calendar.available_days') }}</span>
                    <span class="legend-item"><span class="legend-dot limited"></span> {{ __('booking.create.calendar.limited_days') }}</span>
                    <span class="legend-item"><span class="legend-dot unavailable"></span> {{ __('booking.create.calendar.unavailable_days') }}</span>
                </div>

                <div class="calendar-toolbar">
                    <div>
                        <p class="muted" style="margin-bottom: 4px;">{{ __('booking.create.calendar_overview') }}</p>
                        <h3 class="calendar-title" id="calendar-title">{{ $calendarMonths->firstWhere('is_active', true)['label'] ?? ($calendarMonths->first()['label'] ?? now()->translatedFormat('F Y')) }}</h3>
                    </div>
                    <div class="calendar-nav">
                        <button type="button" class="calendar-nav-button" id="calendar-prev" aria-label="{{ __('booking.create.calendar.prev_month') }}">&#8249;</button>
                        <button type="button" class="calendar-nav-button" id="calendar-next" aria-label="{{ __('booking.create.calendar.next_month') }}">&#8250;</button>
                    </div>
                </div>

                <div class="calendar-status-note" id="calendar-status-note">
                    {{ __('booking.create.calendar_status_note') }}
                </div>

                @foreach($calendarMonths as $month)
                    <div class="calendar-month @if($month['is_active']) active @endif" data-month="{{ $month['key'] }}" data-label="{{ $month['label'] }}">
                        <div class="calendar-grid" style="margin-bottom: 10px;">
                            @foreach($dayNames as $dayName)
                                <div class="calendar-head">{{ $dayName }}</div>
                            @endforeach
                        </div>

                        <div class="calendar-grid">
                            @foreach($month['days'] as $day)
                                <button
                                    type="button"
                                    class="calendar-day {{ $day['status'] }} @if($day['is_selected']) selected @endif"
                                    data-date="{{ $day['key'] }}"
                                    data-month="{{ $month['key'] }}"
                                    data-status-label="{{ $day['status_label'] }}"
                                    data-status-reason="{{ $day['status_reason'] }}"
                                    title="{{ $day['status_reason'] }}"
                                    @disabled($day['slot_count'] === 0 || ! $day['is_current_month'])
                                >
                                    <strong class="day-number">{{ $day['date']->format('d') }}</strong>
                                    <span class="day-label">{{ $day['date']->translatedFormat('D') }}</span>
                                    <span class="day-meta">{{ $day['status_label'] }}</span>
                                    @if($day['slot_count'] > 0 && $day['is_current_month'])
                                        <span class="day-meta">{{ trans_choice('booking.create.calendar.slots_count', $day['slot_count'], ['count' => $day['slot_count']]) }}</span>
                                    @elseif(! $day['is_current_month'])
                                        <span class="day-meta">&nbsp;</span>
                                    @else
                                        <span class="day-meta">{{ __('booking.create.calendar.unavailable') }}</span>
                                    @endif
                                    @if($day['date']->isToday() && $day['is_current_month'])
                                        <span class="today-badge">{{ __('booking.create.calendar.today') }}</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('booking.store') }}" autocomplete="off">
                <input type="text" name="fake_username" autocomplete="username" style="display: none;">
                <input type="password" name="fake_password" autocomplete="new-password" style="display: none;">
                @csrf
                <input type="hidden" name="service_id" value="{{ $service->id }}">
                <input type="hidden" name="form_rendered_at" value="{{ now()->timestamp }}">

                <div style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
                    <label for="company_name">{{ __('booking.create.honeypot_label') }}</label>
                    <input id="company_name" type="text" name="company_name" tabindex="-1" autocomplete="off">
                </div>

                <h3 id="selected-day-label">{{ __('booking.create.selected_day_slots') }}</h3>

                <div class="slot-list" id="slot-list">
                    @forelse($slots as $slot)
                        @php($slotDate = $slot['starts_at']->toDateString())
                        <label class="slot-option @if($selectedDate === $slotDate) visible @endif" data-slot-date="{{ $slotDate }}">
                            <input
                                type="radio"
                                name="scheduled_at"
                                value="{{ $slot['starts_at']->toIso8601String() }}"
                                data-remaining-capacity="{{ $slot['remaining_capacity'] }}"
                                @checked(old('scheduled_at') === $slot['starts_at']->toIso8601String())
                                required
                            >
                            <strong>{{ $slot['starts_at']->format('H:i') }}</strong>
                            <span class="muted">{{ __('booking.create.slot.until') }} {{ $slot['ends_at']->format('H:i') }}</span>
                            <span class="muted">| {{ __('booking.create.slot.free') }} {{ $slot['remaining_capacity'] }}/{{ $slot['capacity'] }}</span>
                        </label>
                    @empty
                        <div class="error-box visible">{{ __('booking.create.no_service_slots') }}</div>
                    @endforelse
                </div>

                <div class="slot-list-empty error-box" id="slot-list-empty">{{ __('booking.create.no_day_slots') }}</div>

                <div class="field">
                    <label for="quantity">{{ __('booking.create.fields.quantity') }}</label>
                    <select id="quantity" name="quantity" required @disabled($slots->isEmpty())>
                        @for($quantity = 1; $quantity <= max(1, $maxSlotQuantity); $quantity++)
                            <option value="{{ $quantity }}" @selected((int) old('quantity', 1) === $quantity)>{{ $quantity }}</option>
                        @endfor
                    </select>
                    <div class="hint" id="quantity-hint">{{ __('booking.create.fields.quantity_hint') }}</div>
                </div>

                <div class="row">
                    <div class="field">
                        <label for="customer_name">{{ __('booking.create.fields.customer_name') }}</label>
                        <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name') }}" required>
                    </div>
                    <div class="field">
                        <label for="customer_phone">{{ __('booking.create.fields.customer_phone') }}</label>
                        <input id="customer_phone" type="text" name="customer_phone" value="{{ old('customer_phone') }}" required>
                    </div>
                </div>

                <div class="field">
                    <label for="customer_email">{{ __('booking.create.fields.customer_email') }}</label>
                    <input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email') }}" required>
                </div>

                <div class="row">
                    <div class="field">
                        <label for="city_id">{{ __('booking.create.fields.city') }}</label>
                        <select id="city_id" name="city_id" required data-old-city="{{ $selectedCityId }}" data-old-municipality="{{ old('municipality_id') }}">
                            <option value="">{{ __('booking.create.fields.city_placeholder') }}</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" @selected((string) $selectedCityId === (string) $city->id)>{{ display_text($city->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="municipality_id">{{ __('booking.create.fields.municipality') }}</label>
                        <select id="municipality_id" name="municipality_id" required>
                            <option value="">{{ __('booking.create.fields.municipality_placeholder') }}</option>
                            @foreach($municipalities as $municipality)
                                <option value="{{ $municipality->id }}" @selected(old('municipality_id') == $municipality->id)>{{ display_text($municipality->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="field" style="position: relative;">
                        <label for="customer_street_search">{{ __('booking.create.fields.street') }}</label>
                        <input id="customer_street_search" type="text" value="{{ display_text(old('customer_street')) }}" list="street_suggestions" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" required>
                        <input id="street_id" type="hidden" name="street_id" value="{{ old('street_id') }}">
                        <input id="customer_street" type="hidden" name="customer_street" value="{{ display_text(old('customer_street')) }}">
                        <datalist id="street_suggestions"></datalist>
                        <div class="hint">{{ __('booking.create.fields.street_hint') }}</div>
                    </div>
                    <div class="field">
                        <label for="customer_street_number">{{ __('booking.create.fields.street_number') }}</label>
                        <input id="customer_street_number" type="text" name="customer_street_number" value="{{ old('customer_street_number') }}" required>
                    </div>
                </div>

                <div class="field">
                    <label for="customer_apartment_number">{{ __('booking.create.fields.apartment_number') }}</label>
                    <input id="customer_apartment_number" type="text" name="customer_apartment_number" value="{{ old('customer_apartment_number') }}">
                </div>

                <div class="field">
                    <label for="customer_note">{{ __('booking.create.fields.note') }}</label>
                    <textarea id="customer_note" name="customer_note" rows="4">{{ old('customer_note') }}</textarea>
                </div>

                <button class="button" type="submit" @disabled($slots->isEmpty())>{{ __('booking.create.submit') }}</button>
                <a class="button secondary" href="{{ route('booking.index') }}">{{ __('booking.create.back_to_services') }}</a>
            </form>
        </section>

        <aside class="panel">
            <h2>{{ __('booking.create.summary.title') }}</h2>
            <div class="summary">
                <div><strong>{{ __('booking.create.summary.service') }}:</strong> {{ display_text($service->name) }}</div>
                <div><strong>{{ __('booking.create.summary.duration') }}:</strong> {{ __('booking.create.summary.duration_minutes', ['minutes' => $service->duration_minutes]) }}</div>
                <div><strong>{{ __('booking.create.summary.price_per_unit') }}:</strong> {{ number_format($service->price_amount / 100, 2, ',', '.') }} {{ $service->currency }}</div>
                <div><strong>{{ __('booking.create.summary.recipient') }}:</strong> {{ $service->paymentRecipient?->company_name ? display_text($service->paymentRecipient->company_name) : __('booking.default_recipient') }}</div>
                <div><strong>{{ __('booking.create.summary.account') }}:</strong> {{ $service->paymentRecipient?->account_number ?? __('booking.create.summary.default_account') }}</div>
                <div><strong>{{ __('booking.create.summary.available_days') }}:</strong> {{ $availableDaysCount }}</div>
                <div><strong>{{ __('booking.create.summary.available_slots') }}:</strong> {{ $slots->count() }}</div>
            </div>
        </aside>
    </div>

    <script>
        const bookingTranslations = {
            locale: @json(str_replace('_', '-', app()->getLocale())),
            selectedDaySlotsFor: @json(__('booking.create.selected_day_slots_for')),
            quantityNone: @json(__('booking.create.fields.quantity_none')),
            quantityNoneHint: @json(__('booking.create.fields.quantity_none_hint')),
            quantityRangeHint: @json(__('booking.create.fields.quantity_range_hint')),
            municipalityLoading: @json(__('booking.create.fields.municipality_loading')),
            municipalityPlaceholder: @json(__('booking.create.fields.municipality_placeholder')),
        };

        const citySelect = document.getElementById('city_id');
        const municipalitySelect = document.getElementById('municipality_id');
        const streetSearchInput = document.getElementById('customer_street_search');
        const streetIdInput = document.getElementById('street_id');
        const streetNameInput = document.getElementById('customer_street');
        const streetSuggestions = document.getElementById('street_suggestions');
        const oldMunicipalityId = citySelect?.dataset.oldMunicipality;
        const calendarButtons = Array.from(document.querySelectorAll('.calendar-day[data-date]'));
        const monthPanels = Array.from(document.querySelectorAll('.calendar-month[data-month]'));
        const calendarTitle = document.getElementById('calendar-title');
        const calendarStatusNote = document.getElementById('calendar-status-note');
        const prevMonthButton = document.getElementById('calendar-prev');
        const nextMonthButton = document.getElementById('calendar-next');
        const slotOptions = Array.from(document.querySelectorAll('.slot-option[data-slot-date]'));
        const slotListEmpty = document.getElementById('slot-list-empty');
        const selectedDayLabel = document.getElementById('selected-day-label');
        const quantitySelect = document.getElementById('quantity');
        const quantityHint = document.getElementById('quantity-hint');
        const monthKeys = monthPanels.map(panel => panel.dataset.month);
        let currentStreetOptions = [];
        let activeMonthIndex = Math.max(monthPanels.findIndex(panel => panel.classList.contains('active')), 0);

        function formatSelectedDate(dateValue) {
            const date = new Date(`${dateValue}T12:00:00`);
            return new Intl.DateTimeFormat(bookingTranslations.locale, {
                weekday: 'long',
                day: '2-digit',
                month: 'long',
            }).format(date);
        }

        function updateStatusNote(button) {
            if (!calendarStatusNote || !button) {
                return;
            }

            const label = button.dataset.statusLabel || '';
            const reason = button.dataset.statusReason || '';
            calendarStatusNote.textContent = label ? `${label}: ${reason}` : reason;
        }

        function renderMonth(index) {
            if (!monthPanels.length) {
                return;
            }

            activeMonthIndex = Math.min(Math.max(index, 0), monthPanels.length - 1);

            monthPanels.forEach((panel, panelIndex) => {
                panel.classList.toggle('active', panelIndex === activeMonthIndex);
            });

            const activePanel = monthPanels[activeMonthIndex];

            if (calendarTitle && activePanel) {
                calendarTitle.textContent = activePanel.dataset.label;
            }

            if (prevMonthButton) {
                prevMonthButton.disabled = activeMonthIndex === 0;
            }

            if (nextMonthButton) {
                nextMonthButton.disabled = activeMonthIndex === monthPanels.length - 1;
            }
        }

        function syncQuantityOptions(maxQuantity) {
            if (!quantitySelect) {
                return;
            }

            const numericMax = Math.max(Number(maxQuantity || 0), 0);
            const previousValue = Number(quantitySelect.value || 1);
            quantitySelect.innerHTML = '';

            if (numericMax === 0) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = bookingTranslations.quantityNone;
                quantitySelect.appendChild(option);
                quantitySelect.disabled = true;

                if (quantityHint) {
                    quantityHint.textContent = bookingTranslations.quantityNoneHint;
                }

                return;
            }

            quantitySelect.disabled = false;

            for (let value = 1; value <= numericMax; value += 1) {
                const option = document.createElement('option');
                option.value = String(value);
                option.textContent = String(value);

                if (value === Math.min(previousValue || 1, numericMax)) {
                    option.selected = true;
                }

                quantitySelect.appendChild(option);
            }

            if (quantityHint) {
                quantityHint.textContent = bookingTranslations.quantityRangeHint.replace(':max', numericMax);
            }
        }

        function syncVisibleSlots(selectedDate) {
            let visibleCount = 0;
            let firstVisibleRadio = null;
            let checkedVisibleRadio = null;
            let maxQuantity = 0;

            slotOptions.forEach(option => {
                const isVisible = option.dataset.slotDate === selectedDate;
                option.classList.toggle('visible', isVisible);

                if (!isVisible) {
                    return;
                }

                visibleCount += 1;
                const radio = option.querySelector('input[type="radio"]');
                const availableQuantity = Number(radio?.dataset.remainingCapacity || 0);
                maxQuantity = Math.max(maxQuantity, availableQuantity);

                if (!firstVisibleRadio && radio) {
                    firstVisibleRadio = radio;
                }

                if (radio?.checked) {
                    checkedVisibleRadio = radio;
                }
            });

            slotListEmpty?.classList.toggle('visible', visibleCount === 0);

            if (selectedDayLabel && selectedDate) {
                selectedDayLabel.textContent = bookingTranslations.selectedDaySlotsFor.replace(':date', formatSelectedDate(selectedDate));
            }

            if (visibleCount > 0 && !checkedVisibleRadio && firstVisibleRadio) {
                firstVisibleRadio.checked = true;
                checkedVisibleRadio = firstVisibleRadio;
            }

            syncQuantityOptions((checkedVisibleRadio || firstVisibleRadio)?.dataset.remainingCapacity || maxQuantity);
        }

        function selectCalendarDate(selectedDate) {
            const monthKey = selectedDate.slice(0, 7);
            const targetMonthIndex = monthKeys.indexOf(monthKey);

            if (targetMonthIndex >= 0) {
                renderMonth(targetMonthIndex);
            }

            let selectedButton = null;

            calendarButtons.forEach(button => {
                const isSelected = button.dataset.date === selectedDate;
                button.classList.toggle('selected', isSelected);

                if (isSelected) {
                    selectedButton = button;
                }
            });

            updateStatusNote(selectedButton);
            syncVisibleSlots(selectedDate);
        }

        async function loadMunicipalities(cityId, selectedId = null) {
            municipalitySelect.innerHTML = `<option value="">${bookingTranslations.municipalityLoading}</option>`;
            resetStreetSelection();

            if (!cityId) {
                municipalitySelect.innerHTML = `<option value="">${bookingTranslations.municipalityPlaceholder}</option>`;
                return;
            }

            const response = await fetch(`/lokacije/gradovi/${cityId}/opstine`);
            const items = await response.json();

            municipalitySelect.innerHTML = `<option value="">${bookingTranslations.municipalityPlaceholder}</option>`;

            items.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.name;
                if (String(selectedId ?? '') === String(item.id)) {
                    option.selected = true;
                }
                municipalitySelect.appendChild(option);
            });
        }

        function resetStreetSelection() {
            currentStreetOptions = [];
            streetSuggestions.innerHTML = '';
            streetIdInput.value = '';
            streetNameInput.value = '';
            streetSearchInput.value = '';
        }

        async function searchStreets(query) {
            const municipalityId = municipalitySelect.value;

            if (!municipalityId || query.trim().length < 2) {
                streetSuggestions.innerHTML = '';
                currentStreetOptions = [];
                streetIdInput.value = '';
                streetNameInput.value = '';
                return;
            }

            const response = await fetch(`/lokacije/opstine/${municipalityId}/ulice?q=${encodeURIComponent(query)}`);
            const items = await response.json();
            currentStreetOptions = items;
            streetSuggestions.innerHTML = '';

            items.forEach(item => {
                const option = document.createElement('option');
                option.value = item.name_lat || item.name;
                option.label = item.code || '';
                streetSuggestions.appendChild(option);
            });
        }

        citySelect?.addEventListener('change', event => {
            loadMunicipalities(event.target.value);
        });

        municipalitySelect?.addEventListener('change', () => {
            resetStreetSelection();
        });

        streetSearchInput?.addEventListener('input', async event => {
            const value = event.target.value;
            const exactMatch = currentStreetOptions.find(item => (item.name_lat || item.name) === value);

            if (exactMatch) {
                streetIdInput.value = exactMatch.id;
                streetNameInput.value = exactMatch.name_lat || exactMatch.name;
                return;
            }

            streetIdInput.value = '';
            streetNameInput.value = value;
            await searchStreets(value);
        });

        streetSearchInput?.addEventListener('change', () => {
            const value = streetSearchInput.value;
            const exactMatch = currentStreetOptions.find(item => (item.name_lat || item.name) === value);

            if (exactMatch) {
                streetIdInput.value = exactMatch.id;
                streetNameInput.value = exactMatch.name_lat || exactMatch.name;
            }
        });

        slotOptions.forEach(option => {
            const radio = option.querySelector('input[type="radio"]');

            radio?.addEventListener('change', () => {
                if (radio.checked) {
                    syncQuantityOptions(radio.dataset.remainingCapacity);
                }
            });
        });

        calendarButtons.forEach(button => {
            if (button.disabled) {
                return;
            }

            button.addEventListener('click', () => {
                selectCalendarDate(button.dataset.date);
            });
        });

        prevMonthButton?.addEventListener('click', () => {
            renderMonth(activeMonthIndex - 1);
        });

        nextMonthButton?.addEventListener('click', () => {
            renderMonth(activeMonthIndex + 1);
        });

        const initiallySelectedDate = document.querySelector('.calendar-day.selected')?.dataset.date
            || document.querySelector('.calendar-day.available')?.dataset.date
            || document.querySelector('.calendar-day.limited')?.dataset.date;

        renderMonth(activeMonthIndex);

        if (initiallySelectedDate) {
            selectCalendarDate(initiallySelectedDate);
        } else {
            syncQuantityOptions(0);
        }

        if (citySelect?.value) {
            loadMunicipalities(citySelect.value, oldMunicipalityId);
        }
    </script>
@endsection

