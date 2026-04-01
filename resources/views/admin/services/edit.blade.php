@extends('layouts.admin')

@section('title', 'Izmena usluge')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'services'])

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h1>Izmena usluge</h1>
                    <p class="muted">Azuriranje cene, trajanja i dostupnosti postojece usluge.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.services.update', $service) }}">
                @method('PUT')
                @include('admin.services.form', ['submitLabel' => 'Sacuvaj izmene'])
            </form>
        </div>
    </div>
@endsection
