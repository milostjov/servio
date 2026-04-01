@csrf

@if($errors->any())
    <div class="error">{{ $errors->first() }}</div>
@endif

<div class="grid">
    <div class="field">
        <label for="name">Naziv grada</label>
        <input id="name" type="text" name="name" value="{{ old('name', $city->name) }}" required>
    </div>

    <div class="field">
        <label for="code">Sifra</label>
        <input id="code" type="text" name="code" value="{{ old('code', $city->code) }}">
    </div>
</div>

<div class="grid">
    <div class="field">
        <label for="is_active">Status</label>
        <select id="is_active" name="is_active">
            <option value="1" @selected(old('is_active', (int) $city->is_active) == 1)>Aktivan</option>
            <option value="0" @selected(old('is_active', (int) $city->is_active) == 0)>Neaktivan</option>
        </select>
    </div>

    <div class="field">
        <label for="is_default">Podrazumevani grad</label>
        <select id="is_default" name="is_default">
            <option value="0" @selected(old('is_default', (int) $city->is_default) == 0)>Ne</option>
            <option value="1" @selected(old('is_default', (int) $city->is_default) == 1)>Da</option>
        </select>
    </div>
</div>

<div class="actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button" href="{{ route('admin.cities.index') }}">Nazad</a>
</div>
