@csrf

@if($errors->any())
    <div class="error">{{ $errors->first() }}</div>
@endif

<div class="grid">
    <div class="field">
        <label for="name">Naziv profila</label>
        <input id="name" type="text" name="name" value="{{ old('name', $paymentRecipient->name) }}" required>
    </div>

    <div class="field">
        <label for="company_name">Ime firme</label>
        <input id="company_name" type="text" name="company_name" value="{{ old('company_name', $paymentRecipient->company_name) }}" required>
    </div>
</div>

<div class="grid">
    <div class="field">
        <label for="address">Adresa</label>
        <input id="address" type="text" name="address" value="{{ old('address', $paymentRecipient->address) }}" required>
    </div>

    <div class="field">
        <label for="account_number">Broj racuna</label>
        <input id="account_number" type="text" name="account_number" value="{{ old('account_number', $paymentRecipient->account_number) }}" placeholder="105-860-68" required>
        <div class="hint">{{ __('admin.payment_recipient_account_hint') }}</div>
    </div>
</div>

<div class="grid">
    <div class="field">
        <label for="payment_code">Sifra placanja</label>
        <input id="payment_code" type="text" name="payment_code" value="{{ old('payment_code', $paymentRecipient->payment_code ?: '289') }}" required>
    </div>

    <div class="field">
        <label for="currency">Valuta</label>
        <input id="currency" type="text" name="currency" maxlength="3" value="{{ old('currency', $paymentRecipient->currency ?: 'RSD') }}" required>
    </div>
</div>

<div class="field">
    <label for="purpose_prefix">Prefix svrhe placanja</label>
    <input id="purpose_prefix" type="text" name="purpose_prefix" value="{{ old('purpose_prefix', $paymentRecipient->purpose_prefix ?: 'Rezervacija usluge') }}" required>
</div>

<div class="grid">
    <div class="field">
        <label for="is_default">Podrazumevani profil</label>
        <select id="is_default" name="is_default">
            <option value="1" @selected(old('is_default', (int) $paymentRecipient->is_default) == 1)>Da</option>
            <option value="0" @selected(old('is_default', (int) $paymentRecipient->is_default) == 0)>Ne</option>
        </select>
    </div>

    <div class="field">
        <label for="is_active">Status</label>
        <select id="is_active" name="is_active">
            <option value="1" @selected(old('is_active', (int) $paymentRecipient->is_active) == 1)>Aktivan</option>
            <option value="0" @selected(old('is_active', (int) $paymentRecipient->is_active) == 0)>Neaktivan</option>
        </select>
    </div>
</div>

<div class="actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button" href="{{ route('admin.payment-recipients.index') }}">Nazad</a>
</div>
