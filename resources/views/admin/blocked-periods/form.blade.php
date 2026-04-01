@csrf

@if($errors->any())
    <div class="error">{{ $errors->first() }}</div>
@endif

<div class="grid">
    <div class="field">
        <label for="service_id">Usluga</label>
        <select id="service_id" name="service_id">
            <option value="">Globalna blokada</option>
            @foreach($services as $service)
                <option value="{{ $service->id }}" @selected(old('service_id', $blockedPeriod->service_id) == $service->id)>
                    {{ $service->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="name">Naziv blokade</label>
        <input id="name" type="text" name="name" value="{{ old('name', $blockedPeriod->name) }}" required>
    </div>
</div>

<div class="field">
    <label for="is_all_day">Tip blokade</label>
    <select id="is_all_day" name="is_all_day">
        <option value="0" @selected(old('is_all_day', (int) $blockedPeriod->is_all_day) == 0)>Vremenski period</option>
        <option value="1" @selected(old('is_all_day', (int) $blockedPeriod->is_all_day) == 1)>Celodnevna blokada</option>
    </select>
    <div class="hint">Kod celodnevne blokade sistem automatski siri opseg na ceo izabrani dan ili vise dana.</div>
</div>

<div class="grid">
    <div class="field">
        <label for="starts_at">Pocetak</label>
        @php($isAllDay = (int) old('is_all_day', (int) $blockedPeriod->is_all_day) === 1)
        <input
            id="starts_at"
            type="{{ $isAllDay ? 'date' : 'datetime-local' }}"
            name="starts_at"
            value="{{ old('starts_at', $isAllDay ? $blockedPeriod->starts_at?->format('Y-m-d') : $blockedPeriod->starts_at?->format('Y-m-d\TH:i')) }}"
            required
        >
    </div>

    <div class="field">
        <label for="ends_at">Kraj</label>
        <input
            id="ends_at"
            type="{{ $isAllDay ? 'date' : 'datetime-local' }}"
            name="ends_at"
            value="{{ old('ends_at', $isAllDay ? $blockedPeriod->ends_at?->format('Y-m-d') : $blockedPeriod->ends_at?->format('Y-m-d\TH:i')) }}"
            required
        >
    </div>
</div>

<div class="field">
    <label for="reason">Razlog</label>
    <textarea id="reason" name="reason" rows="4">{{ old('reason', $blockedPeriod->reason) }}</textarea>
</div>

<div class="field">
    <label for="is_active">Status</label>
    <select id="is_active" name="is_active">
        <option value="1" @selected(old('is_active', (int) $blockedPeriod->is_active) == 1)>Aktivna</option>
        <option value="0" @selected(old('is_active', (int) $blockedPeriod->is_active) == 0)>Neaktivna</option>
    </select>
</div>

<div class="actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button" href="{{ route('admin.blocked-periods.index') }}">Nazad</a>
</div>

<script>
    const allDaySelect = document.getElementById('is_all_day');
    const startsAtInput = document.getElementById('starts_at');
    const endsAtInput = document.getElementById('ends_at');

    function toDateValue(value) {
        return value ? value.slice(0, 10) : '';
    }

    function toDateTimeValue(value) {
        if (! value) {
            return '';
        }

        return value.length === 10 ? `${value}T00:00` : value;
    }

    function syncBlockedPeriodInputs() {
        const isAllDay = allDaySelect?.value === '1';

        if (! startsAtInput || ! endsAtInput) {
            return;
        }

        startsAtInput.type = isAllDay ? 'date' : 'datetime-local';
        endsAtInput.type = isAllDay ? 'date' : 'datetime-local';

        startsAtInput.value = isAllDay ? toDateValue(startsAtInput.value) : toDateTimeValue(startsAtInput.value);
        endsAtInput.value = isAllDay ? toDateValue(endsAtInput.value) : toDateTimeValue(endsAtInput.value);
    }

    allDaySelect?.addEventListener('change', syncBlockedPeriodInputs);
    syncBlockedPeriodInputs();
</script>
