@extends('layouts.admin')

@section('title', 'Izmena Primaoca')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'payment-recipients'])

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h1>Izmena primaoca uplate</h1>
                    <p class="muted">Azuriranje firme, adrese i racuna za IPS placanje.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.payment-recipients.update', $paymentRecipient) }}">
                @method('PUT')
                @include('admin.payment-recipients.form', ['submitLabel' => 'Sacuvaj izmene'])
            </form>
        </div>
    </div>
@endsection
