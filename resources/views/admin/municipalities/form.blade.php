@csrf

@if($errors->any())
    <div class="error">{{ $errors->first() }}</div>
@endif

<div class="grid">
    <div class="field">
        <label for="city_id">Grad</label>
        <select id="city_id" name="city_id" required>
            <option value="">Izaberi grad</option>
            @foreach($cities as $city)
                <option value="{{ $city->id }}" @selected(old('city_id', $municipality->city_id) == $city->id)>{{ $city->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="name">Naziv opstine</label>
        <input id="name" type="text" name="name" value="{{ old('name', $municipality->name) }}" required>
    </div>
</div>
<div class="grid">
    <div class="field">
        <label for="code">Sifra</label>
        <input id="code" type="text" name="code" value="{{ old('code', $municipality->code) }}">
    </div>
    <div class="field">
        <label for="geojson_file">GeoJSON fajl</label>
        <input id="geojson_file" type="file" name="geojson_file" accept=".geojson,.json">
    </div>
</div>
<div class="field">
    <label for="is_active">Status</label>
    <select id="is_active" name="is_active">
        <option value="1" @selected(old('is_active', (int) $municipality->is_active) == 1)>Aktivna</option>
        <option value="0" @selected(old('is_active', (int) $municipality->is_active) == 0)>Neaktivna</option>
    </select>
</div>
@if($municipality->geojson_path)
<div class="field"><span class="muted">Trenutni GeoJSON: {{ $municipality->geojson_path }}</span></div>
@endif
<div class="actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button" href="{{ route('admin.municipalities.index') }}">Nazad</a>
</div>
