@extends('layouts.admin')
@section('title', 'Novi Servisni Admin')
@section('body')
<div class="shell">
    @include('admin.partials.nav', ['active' => 'service-admins'])
    <div class="panel"><div class="panel-header"><div><h1>Novi servisni admin</h1><p class="muted">Kreiranje naloga i dodela usluga koje korisnik sme da vodi.</p></div></div><form method="POST" action="{{ route('admin.service-admins.store') }}">@include('admin.service-admins.form', ['submitLabel' => 'Sacuvaj servisnog admina'])</form></div>
</div>
@endsection
