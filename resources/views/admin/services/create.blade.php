@extends('layouts.admin')

@section('title', 'Nova usluga')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'services'])

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h1>Nova usluga</h1>
                    <p class="muted">Dodavanje nove usluge u javni booking katalog.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.services.store') }}">
                @include('admin.services.form', ['submitLabel' => 'Sacuvaj uslugu'])
            </form>
        </div>
    </div>
@endsection
