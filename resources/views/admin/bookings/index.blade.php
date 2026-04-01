@extends('layouts.admin')

@section('title', 'Rezervacije')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'bookings'])

        <div class="panel">
            @if(session('success'))
                <div class="success">{{ session('success') }}</div>
            @endif

            <div class="panel-header">
                <div>
                    <h1>Rezervacije</h1>
                    <p class="muted">Pregled korisnickih rezervacija i vezanih payment statusa.</p>
                </div>
                <a class="button" href="{{ route('admin.payments.index') }}">Idi na placanja</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Broj</th>
                        <th>Korisnik</th>
                        <th>Adresa</th>
                        <th>Usluga</th>
                        <th>Kolicina</th>
                        <th>Termin</th>
                        <th>Status rezervacije</th>
                        <th>Placanje</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        @php($payment = $booking->payments->first())
                        <tr>
                            <td>{{ $booking->booking_number }}</td>
                            <td>
                                <strong>{{ $booking->customer_name }}</strong><br>
                                <span class="muted">{{ $booking->customer_email }}</span><br>
                                <span class="muted">{{ $booking->customer_phone }}</span>
                            </td>
                            <td><span class="muted">{{ $booking->customerAddress() }}</span></td>
                            <td>{{ $booking->service?->name }}</td>
                            <td>{{ $booking->quantityLabel() }}</td>
                            <td>{{ $booking->scheduledLabel() }}</td>
                            <td><span class="badge">{{ $booking->status->value }}</span></td>
                            <td>
                                @if($payment)
                                    <strong>{{ $payment->reference }}</strong><br>
                                    <span class="badge">{{ $payment->status->value }}</span><br>
                                    <span class="muted">{{ number_format($payment->amount / 100, 2, ',', '.') }} {{ $payment->currency }}</span>
                                @else
                                    <span class="muted">bez placanja</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">Nema rezervacija.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
