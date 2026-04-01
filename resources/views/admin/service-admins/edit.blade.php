@extends('layouts.admin')
@section('title', 'Izmena Servisnog Admina')
@section('body')
<div class="shell">
    @include('admin.partials.nav', ['active' => 'service-admins'])
    <div class="panel"><div class="panel-header"><div><h1>Izmena servisnog admina</h1><p class="muted">Azuriranje naloga, lozinke i dodeljenih usluga.</p></div></div><form method="POST" action="{{ route('admin.service-admins.update', $serviceAdmin) }}">@method('PUT') @include('admin.service-admins.form', ['submitLabel' => 'Sacuvaj izmene'])</form></div>
</div>
@endsection
