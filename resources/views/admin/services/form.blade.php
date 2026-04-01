@csrf

@if($errors->any())
    <div class="error">{{ $errors->first() }}</div>
@endif

<div class="grid">
    <div class="field">
        <label for="name">Naziv</label>
        <input id="name" type="text" name="name" value="{{ old('name', $service->name) }}" required>
    </div>

    <div class="field">
        <label for="slug">Slug</label>
        <input id="slug" type="text" name="slug" value="{{ old('slug', $service->slug) }}">
    </div>
</div>

<div class="grid">
    <div class="field">
        <label for="booking_prefix">Prefix broja rezervacije</label>
        <input id="booking_prefix" type="text" name="booking_prefix" maxlength="16" value="{{ old('booking_prefix', $service->booking_prefix ?: 'SV') }}">
        <div class="hint">Primer: SV, KON ili TER. Sistem ce generisati broj kao PREFIX-YYYYMMDD-XXXXXX.</div>
    </div>

    <div class="field">
        <label for="booking_expiry_hours">Vazenje rezervacije u satima</label>
        <input id="booking_expiry_hours" type="number" min="1" max="168" name="booking_expiry_hours" value="{{ old('booking_expiry_hours', $service->booking_expiry_hours ?: 24) }}" required>
        <div class="hint">Odredjuje do kada uplata mora biti evidentirana pre nego sto rezervacija istekne.</div>
    </div>
</div>

<div class="field">
    <label for="payment_recipient_id">Primalac uplate</label>
    <select id="payment_recipient_id" name="payment_recipient_id">
        <option value="">Izaberi primaoca</option>
        @foreach($paymentRecipients as $paymentRecipient)
            <option value="{{ $paymentRecipient->id }}" @selected(old('payment_recipient_id', $service->payment_recipient_id) == $paymentRecipient->id)>
                {{ $paymentRecipient->name }} | {{ $paymentRecipient->company_name }} | {{ $paymentRecipient->account_number }}
            </option>
        @endforeach
    </select>
</div>

@if(isset($serviceAdmins))
    @php($selectedAdminIds = collect(old('service_admin_ids', $service->admins->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id)->all())
    @php($primaryAdminId = old('primary_service_admin_id', $service->primaryAdmin()?->id))
    <div class="field">
        <label for="service_admin_ids">Administratori usluge</label>
        <select id="service_admin_ids" name="service_admin_ids[]" multiple size="6">
            @foreach($serviceAdmins as $serviceAdmin)
                <option value="{{ $serviceAdmin->id }}" @selected(in_array($serviceAdmin->id, $selectedAdminIds, true))>
                    {{ $serviceAdmin->name }} | {{ $serviceAdmin->email }} | {{ $serviceAdmin->phone }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="primary_service_admin_id">Primarni servisni admin</label>
        <select id="primary_service_admin_id" name="primary_service_admin_id">
            <option value="">Bez eksplicitnog primarnog</option>
            @foreach($serviceAdmins as $serviceAdmin)
                <option value="{{ $serviceAdmin->id }}" @selected((string) $primaryAdminId === (string) $serviceAdmin->id)>
                    {{ $serviceAdmin->name }} | {{ $serviceAdmin->phone }}
                </option>
            @endforeach
        </select>
        <div class="hint">Primarni admin mora biti i u listi administratora usluge.</div>
    </div>
@endif

<div class="field">
    <label for="description">Opis</label>
    <textarea id="description" name="description" rows="4">{{ old('description', $service->description) }}</textarea>
</div>

<div class="grid">
    <div class="field">
        <label for="price_amount">Cena u parama</label>
        <input id="price_amount" type="number" min="1" name="price_amount" value="{{ old('price_amount', $service->price_amount) }}" required>
    </div>

    <div class="field">
        <label for="currency">Valuta</label>
        <input id="currency" type="text" name="currency" maxlength="3" value="{{ old('currency', $service->currency ?: 'RSD') }}" required>
    </div>
</div>

<div class="grid">
    <div class="field">
        <label for="duration_minutes">Trajanje u minutima</label>
        <input id="duration_minutes" type="number" min="5" name="duration_minutes" value="{{ old('duration_minutes', $service->duration_minutes ?: 30) }}" required>
    </div>

    <div class="field">
        <label for="buffer_before_minutes">Buffer pre</label>
        <input id="buffer_before_minutes" type="number" min="0" name="buffer_before_minutes" value="{{ old('buffer_before_minutes', $service->buffer_before_minutes ?? 0) }}" required>
    </div>
</div>

<div class="grid">
    <div class="field">
        <label for="buffer_after_minutes">Buffer posle</label>
        <input id="buffer_after_minutes" type="number" min="0" name="buffer_after_minutes" value="{{ old('buffer_after_minutes', $service->buffer_after_minutes ?? 0) }}" required>
    </div>

    <div class="field">
        <label for="is_active">Status</label>
        <select id="is_active" name="is_active">
            <option value="1" @selected(old('is_active', (int) $service->is_active) == 1)>Aktivna</option>
            <option value="0" @selected(old('is_active', (int) $service->is_active) == 0)>Neaktivna</option>
        </select>
    </div>
</div>

<div class="actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button" href="{{ route('admin.services.index') }}">Nazad</a>
</div>
