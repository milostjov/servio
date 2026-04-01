@extends('layouts.admin')

@section('title', 'Blokade')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'blocked-periods'])

        <div class="panel">
            @if(session('success'))
                <div class="success">{{ session('success') }}</div>
            @endif

            <div class="panel-header">
                <div>
                    <h1>Blokirani periodi</h1>
                    <p class="muted">Praznici, odsustva i vanredne blokade koje iskljucuju termine iz javnog booking toka.</p>
                </div>
                <a class="button" href="{{ route('admin.blocked-periods.create') }}">Nova blokada</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Naziv</th>
                        <th>Opseg</th>
                        <th>Tip</th>
                        <th>Usluga</th>
                        <th>Status</th>
                        <th>Razlog</th>
                        <th>Akcije</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($blockedPeriods as $blockedPeriod)
                        <tr>
                            <td><strong>{{ $blockedPeriod->name }}</strong></td>
                            <td>{{ $blockedPeriod->starts_at?->format('d.m.Y H:i') }} - {{ $blockedPeriod->ends_at?->format('d.m.Y H:i') }}</td>
                            <td>{{ $blockedPeriod->is_all_day ? 'celodnevna' : 'vremenska' }}</td>
                            <td>{{ $blockedPeriod->service?->name ?? 'Globalna blokada' }}</td>
                            <td><span class="badge">{{ $blockedPeriod->is_active ? 'aktivna' : 'neaktivna' }}</span></td>
                            <td><span class="muted">{{ $blockedPeriod->reason }}</span></td>
                            <td>
                                <div class="actions">
                                    <a class="button" href="{{ route('admin.blocked-periods.edit', $blockedPeriod) }}">Izmeni</a>
                                    <form class="inline-form" method="POST" action="{{ route('admin.blocked-periods.destroy', $blockedPeriod) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button" type="submit" onclick="return confirm('Obrisi blokirani period?')">Obrisi</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">Nema blokiranih perioda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
