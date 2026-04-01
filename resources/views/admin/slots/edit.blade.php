@extends('layouts.admin')

@section('title', 'Radne Nedelje')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'slots'])
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h1>Radna nedelja usluge</h1>
                    <p class="muted">Podesavanje je prebaceno na nedeljni raspored po usluzi.</p>
                </div>
            </div>
            <a class="button" href="{{ route('admin.slots.index') }}">Idi na radne nedelje</a>
        </div>
    </div>
@endsection
