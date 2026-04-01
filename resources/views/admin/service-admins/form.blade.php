@csrf

@if($errors->any())
    <div class="error">{{ $errors->first() }}</div>
@endif

<div class="grid">
    <div class="field">
        <label for="name">Ime i prezime</label>
        <input id="name" type="text" name="name" value="{{ old('name', $serviceAdmin->name) }}" required>
    </div>

    <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $serviceAdmin->email) }}" required>
    </div>
</div>

<div class="field">
    <label for="phone">Telefon</label>
    <input id="phone" type="text" name="phone" value="{{ old('phone', $serviceAdmin->phone) }}" required>
</div>

<div class="field">
    <label for="password">{{ $serviceAdmin->exists ? 'Nova lozinka' : 'Lozinka' }}</label>
    <input id="password" type="password" name="password" {{ $serviceAdmin->exists ? '' : 'required' }}>
    @if($serviceAdmin->exists)
        <div class="hint">Ostavi prazno ako ne menjas lozinku.</div>
    @endif
</div>

@php($selectedServiceIds = collect(old('service_ids', $serviceAdmin->services->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id)->all())
<div class="field">
    <label for="service_ids">Dodeljene usluge</label>
    <select id="service_ids" name="service_ids[]" multiple size="8">
        @foreach($services as $service)
            <option value="{{ $service->id }}" @selected(in_array($service->id, $selectedServiceIds, true))>
                {{ $service->name }}
            </option>
        @endforeach
    </select>
</div>

<div class="actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button" href="{{ route('admin.service-admins.index') }}">Nazad</a>
</div>
