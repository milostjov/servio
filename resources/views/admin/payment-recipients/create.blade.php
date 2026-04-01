@extends('layouts.admin')

@section('title', 'Novi Primalac')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'payment-recipients'])

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h1>Novi primalac uplate</h1>
                    <p class="muted">Kreiranje novog IPS profila za dodelu uslugama.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.payment-recipients.store') }}">
                @include('admin.payment-recipients.form', ['submitLabel' => 'Sacuvaj profil'])
            </form>
        </div>
    </div>
@endsection
