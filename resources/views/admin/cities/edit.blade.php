@extends('layouts.admin')
@section('title', 'Izmena Grada')
@section('body')
<div class="shell">
    @include('admin.partials.nav', ['active' => 'cities'])
    <div class="panel"><div class="panel-header"><div><h1>Izmena grada</h1><p class="muted">Azuriranje osnovnih podataka o gradu.</p></div></div><form method="POST" action="{{ route('admin.cities.update', $city) }}">@method('PUT') @include('admin.cities.form', ['submitLabel' => 'Sacuvaj izmene'])</form></div>
</div>
@endsection
