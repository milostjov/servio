@extends('layouts.admin')
@section('title', 'Izmena Blokade')
@section('body')
<div class="shell">
    @include('admin.partials.nav', ['active' => 'blocked-periods'])
    <div class="panel"><div class="panel-header"><div><h1>Izmena blokade</h1><p class="muted">Azuriranje opsega i razloga blokiranja dostupnih termina.</p></div></div><form method="POST" action="{{ route('admin.blocked-periods.update', $blockedPeriod) }}">@method('PUT') @include('admin.blocked-periods.form', ['submitLabel' => 'Sacuvaj izmene'])</form></div>
</div>
@endsection
