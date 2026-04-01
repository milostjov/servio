@extends('layouts.admin')

@section('title', 'Usluge')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'services'])

        <div class="panel">
            @if(session('success'))
                <div class="success">{{ session('success') }}</div>
            @endif

            <div class="panel-header">
                <div>
                    <h1>Usluge</h1>
                    <p class="muted">Katalog usluga koje korisnik moze da rezervise i plati preko IPS koda.</p>
                </div>
                @if(auth()->user()?->isAdmin())
                    <a class="button" href="{{ route('admin.services.create') }}">Nova usluga</a>
                @endif
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Naziv</th>
                        <th>Slug</th>
                        <th>Primalac</th>
                        <th>Administratori</th>
                        <th>Primarni kontakt</th>
                        <th>Cena</th>
                        <th>Trajanje</th>
                        <th>Status</th>
                        <th>Akcije</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $service)
                        @php($primaryAdmin = $service->primaryAdmin())
                        <tr>
                            <td>
                                <strong>{{ $service->name }}</strong><br>
                                <span class="muted">{{ $service->description }}</span>
                            </td>
                            <td><span class="muted">{{ $service->slug }}</span></td>
                            <td>
                                @if($service->paymentRecipient)
                                    <strong>{{ $service->paymentRecipient->name }}</strong><br>
                                    <span class="muted">{{ $service->paymentRecipient->account_number }}</span>
                                @else
                                    <span class="muted">nije dodeljen</span>
                                @endif
                            </td>
                            <td>
                                @forelse($service->admins as $admin)
                                    <strong>{{ $admin->name }}</strong>@if($admin->pivot?->is_primary) <span class="muted">(primarni)</span>@endif<br>
                                    <span class="muted">{{ $admin->email }}</span><br>
                                @empty
                                    <span class="muted">nije dodeljen</span>
                                @endforelse
                            </td>
                            <td>
                                @if($primaryAdmin)
                                    <strong>{{ $primaryAdmin->name }}</strong><br>
                                    <span class="muted">{{ $primaryAdmin->phone }}</span>
                                @else
                                    <span class="muted">nije dodeljen</span>
                                @endif
                            </td>
                            <td>{{ number_format($service->price_amount / 100, 2, ',', '.') }} {{ $service->currency }}</td>
                            <td>{{ $service->duration_minutes }} min</td>
                            <td>
                                <span class="badge">{{ $service->is_active ? 'aktivna' : 'neaktivna' }}</span>
                            </td>
                            <td>
                                <div class="actions">
                                    @if(auth()->user()?->isAdmin())
                                        <a class="button" href="{{ route('admin.services.edit', $service) }}">Izmeni</a>
                                        <form class="inline-form" method="POST" action="{{ route('admin.services.destroy', $service) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button" type="submit" onclick="return confirm('Obrisi uslugu?')">Obrisi</button>
                                        </form>
                                    @else
                                        <span class="muted">Samo pregled</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">Nema definisanih usluga.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
