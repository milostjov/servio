@extends('layouts.admin')

@section('title', 'Primaoci Uplata')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'payment-recipients'])

        <div class="panel">
            @if(session('success'))
                <div class="success">{{ session('success') }}</div>
            @endif

            <div class="panel-header">
                <div>
                    <h1>Primaoci uplata</h1>
                    <p class="muted">Baza profila koji se dodeljuju uslugama za IPS placanje.</p>
                </div>
                <a class="button" href="{{ route('admin.payment-recipients.create') }}">Novi primalac</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Naziv</th>
                        <th>Firma</th>
                        <th>Adresa</th>
                        <th>Racun</th>
                        <th>Status</th>
                        <th>Akcije</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($paymentRecipients as $paymentRecipient)
                        <tr>
                            <td>
                                <strong>{{ $paymentRecipient->name }}</strong><br>
                                <span class="muted">{{ $paymentRecipient->purpose_prefix }}</span>
                            </td>
                            <td>{{ $paymentRecipient->company_name }}</td>
                            <td>{{ $paymentRecipient->address }}</td>
                            <td>{{ $paymentRecipient->account_number }}</td>
                            <td>
                                <span class="badge">{{ $paymentRecipient->is_active ? 'aktivan' : 'neaktivan' }}</span>
                                @if($paymentRecipient->is_default)
                                    <span class="badge">default</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button" href="{{ route('admin.payment-recipients.edit', $paymentRecipient) }}">Izmeni</a>
                                    <form class="inline-form" method="POST" action="{{ route('admin.payment-recipients.destroy', $paymentRecipient) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button" type="submit" onclick="return confirm('Obrisi primaoca uplate?')">Obrisi</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">Nema definisanih primalaca uplata.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
