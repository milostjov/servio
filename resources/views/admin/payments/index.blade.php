@extends('layouts.admin')

@section('title', 'Placanja')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'payments'])

        <div class="stats">
            <div class="stat"><small>Na cekanju</small><strong>{{ $pendingCount }}</strong></div>
            <div class="stat"><small>Placeno</small><strong>{{ $paidCount }}</strong></div>
            <div class="stat"><small>Ukupno</small><strong>{{ $payments->count() }}</strong></div>
        </div>

        <div class="panel">
            @if(session('success'))
                <div class="success">{{ session('success') }}</div>
            @endif

            <div class="panel-header">
                <div>
                    <h1>Placanja</h1>
                    <p class="muted">Pregled IPS payment zapisa i rucna potvrda uplata.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.payments.index') }}" class="grid" style="margin-bottom: 20px;">
                <div class="field" style="margin-bottom: 0;">
                    <label for="q">Pretraga</label>
                    <input id="q" type="text" name="q" value="{{ $query }}" placeholder="Poziv na broj, rezervacija, korisnik, referenca">
                </div>
                <div class="field" style="margin-bottom: 0;">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">Svi statusi</option>
                        <option value="pending" @selected($status === 'pending')>Na cekanju</option>
                        <option value="paid" @selected($status === 'paid')>Placeno</option>
                        <option value="expired" @selected($status === 'expired')>Isteklo</option>
                    </select>
                </div>
                <div class="actions" style="align-items: end;">
                    <button class="button" type="submit">Filtriraj</button>
                    <a class="button secondary" href="{{ route('admin.payments.index') }}">Reset</a>
                </div>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Referenca</th>
                        <th>Poziv na broj</th>
                        <th>Rezervacija</th>
                        <th>Korisnik</th>
                        <th>Iznos</th>
                        <th>Status</th>
                        <th>Vazi do</th>
                        <th>Akcije</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>
                                <strong>{{ $payment->reference }}</strong><br>
                                <span class="muted">{{ $payment->purpose }}</span>
                            </td>
                            <td>
                                <strong>{{ $payment->reference_number ?: $payment->referenceNumber() ?: '-' }}</strong><br>
                                <span class="muted">{{ $payment->recipient_account }}</span>
                            </td>
                            <td>
                                <strong>{{ $payment->booking?->booking_number }}</strong><br>
                                <span class="muted">{{ $payment->booking?->service?->name }}</span><br>
                                <span class="muted">{{ $payment->booking?->quantityLabel() }}</span><br>
                                <span class="muted">{{ $payment->booking?->scheduledLabel() }}</span>
                            </td>
                            <td>
                                <strong>{{ $payment->booking?->customer_name }}</strong><br>
                                <span class="muted">{{ $payment->booking?->customer_email }}</span>
                            </td>
                            <td>{{ number_format($payment->amount / 100, 2, ',', '.') }} {{ $payment->currency }}</td>
                            <td><span class="badge">{{ $payment->status->value }}</span></td>
                            <td>{{ $payment->expires_at?->format('d.m.Y H:i') }}</td>
                            <td>
                                <div class="actions">
                                    @if($payment->status->value === 'pending')
                                        <form class="inline-form" method="POST" action="{{ route('admin.payments.confirm', $payment) }}">
                                            @csrf
                                            <button class="button" type="submit" onclick="return confirm('Potvrdi uplatu za ovaj payment zapis?')">Potvrdi uplatu</button>
                                        </form>
                                    @else
                                        <span class="muted">Nema akcija</span>
                                    @endif
                                    <a class="button secondary" href="{{ route('booking.show', $payment->booking) }}" target="_blank">Javni prikaz</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">Nema payment zapisa za zadati filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection