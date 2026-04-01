@extends('layouts.admin')
@section('title', 'Nova Blokada')
@section('body')
<div class="shell">
    @include('admin.partials.nav', ['active' => 'blocked-periods'])
    <div class="panel"><div class="panel-header"><div><h1>Nova blokada</h1><p class="muted">Iskljuci termine za odredjenu uslugu ili globalno za ceo sistem.</p></div></div><form method="POST" action="{{ route('admin.blocked-periods.store') }}">@include('admin.blocked-periods.form', ['submitLabel' => 'Sacuvaj blokadu'])</form></div>
</div>
@endsection
