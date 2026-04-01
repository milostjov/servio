@extends('layouts.admin')

@section('title', 'Radna Nedelja Usluge')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'slots'])

        <div class="panel">
            @if(session('success'))
                <div class="success">{{ session('success') }}</div>
            @endif

            <div class="panel-header">
                <div>
                    <h1>{{ $service->name }}</h1>
                    <p class="muted">Podesi radne dane, radno vreme i kapacitet za celu godinu. Blokade i praznici se vode posebno.</p>
                </div>
            </div>

            @if($errors->any())
                <div class="error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('admin.slots.weekly.update', $service) }}">
                @csrf
                @method('PUT')

                <table>
                    <thead>
                        <tr>
                            <th>Dan</th>
                            <th>Radni dan</th>
                            <th>Od</th>
                            <th>Do</th>
                            <th>Kapacitet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daySettings as $dayOfWeek => $day)
                            <tr>
                                <td><strong>{{ $day['label'] }}</strong></td>
                                <td>
                                    <select name="days[{{ $dayOfWeek }}][is_working_day]">
                                        <option value="1" @selected(old("days.$dayOfWeek.is_working_day", (int) $day['is_working_day']) == 1)>Radi</option>
                                        <option value="0" @selected(old("days.$dayOfWeek.is_working_day", (int) $day['is_working_day']) == 0)>Neradno</option>
                                    </select>
                                </td>
                                <td>
                                    <input type="time" name="days[{{ $dayOfWeek }}][start_time]" value="{{ old("days.$dayOfWeek.start_time", $day['start_time']) }}">
                                </td>
                                <td>
                                    <input type="time" name="days[{{ $dayOfWeek }}][end_time]" value="{{ old("days.$dayOfWeek.end_time", $day['end_time']) }}">
                                </td>
                                <td>
                                    <input type="number" min="1" name="days[{{ $dayOfWeek }}][capacity]" value="{{ old("days.$dayOfWeek.capacity", $day['capacity']) }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="hint" style="margin-top: 16px;">Interval termina se automatski uzima iz trajanja usluge: {{ $service->duration_minutes }} min.</div>

                <div class="actions" style="margin-top: 18px;">
                    <button class="button" type="submit">Sacuvaj radnu nedelju</button>
                    <a class="button" href="{{ route('admin.slots.index') }}">Nazad</a>
                </div>
            </form>
        </div>
    </div>
@endsection
