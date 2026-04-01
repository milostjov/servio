@extends('layouts.admin')
@section('title', 'Nova Opstina')
@section('body')
<div class="shell">
    @include('admin.partials.nav', ['active' => 'municipalities'])
    <div class="panel"><div class="panel-header"><div><h1>Nova opstina</h1><p class="muted">Upload GeoJSON fajla i vezivanje opstine za grad.</p></div></div><form method="POST" action="{{ route('admin.municipalities.store') }}" enctype="multipart/form-data">@include('admin.municipalities.form', ['submitLabel' => 'Sacuvaj opstinu'])</form></div>
</div>
@endsection
