@extends('layouts.admin')
@section('title', 'Gradovi')
@section('body')
<div class="shell">
    @include('admin.partials.nav', ['active' => 'cities'])
    <div class="panel">
        @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
        <div class="panel-header">
            <div><h1>Gradovi</h1><p class="muted">Referentna lista gradova za booking adresu.</p></div>
            <a class="button" href="{{ route('admin.cities.create') }}">Novi grad</a>
        </div>
        <table>
            <thead><tr><th>Naziv</th><th>Sifra</th><th>Opstine</th><th>Status</th><th>Podrazumevani</th><th>Akcije</th></tr></thead>
            <tbody>
            @forelse($cities as $city)
                <tr>
                    <td>{{ $city->name }}</td>
                    <td>{{ $city->code }}</td>
                    <td>{{ $city->municipalities_count }}</td>
                    <td><span class="badge">{{ $city->is_active ? 'aktivan' : 'neaktivan' }}</span></td>
                    <td><span class="badge">{{ $city->is_default ? 'da' : 'ne' }}</span></td>
                    <td><div class="actions"><a class="button" href="{{ route('admin.cities.edit', $city) }}">Izmeni</a><form class="inline-form" method="POST" action="{{ route('admin.cities.destroy', $city) }}">@csrf @method('DELETE')<button class="button" type="submit" onclick="return confirm('Obrisi grad?')">Obrisi</button></form></div></td>
                </tr>
            @empty
                <tr><td colspan="6">Nema gradova.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
