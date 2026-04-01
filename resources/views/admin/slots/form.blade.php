@csrf

@if($errors->any())
    <div class="error">{{ $errors->first() }}</div>
@endif

<div class="grid">
    <div class="field">
        <label for="service_id">Usluga</label>
        <select id="service_id" name="service_id" required>
            <option value="">Izaberi uslugu</option>
            @foreach($services as $serviceOption)
                <option value="{{ $serviceOption->id }}" @selected(old('service_id', $slot->service_id) == $serviceOption->id)>
                    {{ $serviceOption->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="day_of_week">Dan u nedelji</label>
        <select id="day_of_week" name="day_of_week" required>
            @foreach($dayLabels as $dayValue => $dayLabel)
                <option value="{{ $dayValue }}" @selected((string) old('day_of_week', $slot->day_of_week) === (string) $dayValue)>
                    {{ $dayLabel }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="grid">
    <div class="field">
        <label for="start_time">Pocetak rada</label>
        <input id="start_time" type="time" name="start_time" value="{{ old('start_time', $slot->start_time ? substr($slot->start_time, 0, 5) : '') }}" required>
    </div>

    <div class="field">
        <label for="end_time">Kraj rada</label>
        <input id="end_time" type="time" name="end_time" value="{{ old('end_time', $slot->end_time ? substr($slot->end_time, 0, 5) : '') }}" required>
    </div>
</div>

<div class="grid">
    <div class="field">
        <label for="slot_interval_minutes">Interval termina</label>
        <input id="slot_interval_minutes" type="number" min="5" step="5" name="slot_interval_minutes" value="{{ old('slot_interval_minutes', $slot->slot_interval_minutes ?? 60) }}" required>
    </div>

    <div class="field">
        <label for="capacity">Broj ekipa / kapacitet</label>
        <input id="capacity" type="number" min="1" name="capacity" value="{{ old('capacity', $slot->capacity ?? 4) }}" required>
    </div>
</div>

<div class="grid">
    <div class="field">
        <label for="valid_from">Vazi od</label>
        <input id="valid_from" type="date" name="valid_from" value="{{ old('valid_from', $slot->valid_from?->format('Y-m-d')) }}">
    </div>

    <div class="field">
        <label for="valid_until">Vazi do</label>
        <input id="valid_until" type="date" name="valid_until" value="{{ old('valid_until', $slot->valid_until?->format('Y-m-d')) }}">
    </div>
</div>

<div class="field">
    <label for="is_active">Status</label>
    <select id="is_active" name="is_active">
        <option value="1" @selected(old('is_active', (int) $slot->is_active) == 1)>Aktivno</option>
        <option value="0" @selected(old('is_active', (int) $slot->is_active) == 0)>Neaktivno</option>
    </select>
</div>

<div class="actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button" href="{{ route('admin.slots.index') }}">Nazad</a>
</div>
