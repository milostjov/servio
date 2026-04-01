@extends('layouts.admin')
@section('title', 'Izmena Opstine')
@section('body')
<div class="shell">
    @include('admin.partials.nav', ['active' => 'municipalities'])
    <div class="panel"><div class="panel-header"><div><h1>Izmena opstine</h1><p class="muted">Azuriranje metapodataka i zamena GeoJSON fajla.</p></div></div><form method="POST" action="{{ route('admin.municipalities.update', $municipality) }}" enctype="multipart/form-data">@method('PUT') @include('admin.municipalities.form', ['submitLabel' => 'Sacuvaj izmene'])</form></div>
</div>
@endsection
