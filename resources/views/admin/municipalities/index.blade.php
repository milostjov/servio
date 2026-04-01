@extends('layouts.admin')
@section('title', 'Opstine')
@section('body')
<div class="shell">
    @include('admin.partials.nav', ['active' => 'municipalities'])
    <div class="panel">
        @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
        <div class="panel-header">
            <div><h1>Opstine</h1><p class="muted">GeoJSON i referentni podaci po opstini.</p></div>
            <a class="button" href="{{ route('admin.municipalities.create') }}">Nova opstina</a>
        </div>
        <table>
            <thead><tr><th>Opstina</th><th>Grad</th><th>Sifra</th><th>GeoJSON</th><th>Status</th><th>Akcije</th></tr></thead>
            <tbody>
            @forelse($municipalities as $municipality)
                <tr>
                    <td>{{ $municipality->name }}</td>
                    <td>{{ $municipality->city?->name }}</td>
                    <td>{{ $municipality->code }}</td>
                    <td><span class="muted">{{ $municipality->geojson_path }}</span></td>
                    <td><span class="badge">{{ $municipality->is_active ? 'aktivna' : 'neaktivna' }}</span></td>
                    <td><div class="actions"><a class="button" href="{{ route('admin.municipalities.edit', $municipality) }}">Izmeni</a><form class="inline-form" method="POST" action="{{ route('admin.municipalities.destroy', $municipality) }}">@csrf @method('DELETE')<button class="button" type="submit" onclick="return confirm('Obrisi opstinu?')">Obrisi</button></form></div></td>
                </tr>
            @empty
                <tr><td colspan="6">Nema opstina.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
