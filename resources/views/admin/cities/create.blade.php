@extends('layouts.admin')
@section('title', 'Novi Grad')
@section('body')
<div class="shell">
    @include('admin.partials.nav', ['active' => 'cities'])
    <div class="panel"><div class="panel-header"><div><h1>Novi grad</h1><p class="muted">Dodavanje grada za lokacijski katalog.</p></div></div><form method="POST" action="{{ route('admin.cities.store') }}">@include('admin.cities.form', ['submitLabel' => 'Sacuvaj grad'])</form></div>
</div>
@endsection
