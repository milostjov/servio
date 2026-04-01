@extends('layouts.admin')

@section('title', 'Radne Nedelje')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'slots'])

        <div class="panel">
            @if(session('success'))
                <div class="success">{{ session('success') }}</div>
            @endif

            <div class="panel-header">
                <div>
                    <h1>Radne nedelje usluga</h1>
                    <p class="muted">Osnovni nedeljni raspored koji vazi tokom cele godine. Praznici i izuzeci se vode kroz blokade.</p>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Usluga</th>
                        <th>Trajanje</th>
                        <th>Pon</th>
                        <th>Uto</th>
                        <th>Sre</th>
                        <th>Cet</th>
                        <th>Pet</th>
                        <th>Sub</th>
                        <th>Ned</th>
                        <th>Akcije</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $service)
                        @php($rulesByDay = $service->scheduleRules->keyBy('day_of_week'))
                        <tr>
                            <td><strong>{{ $service->name }}</strong></td>
                            <td>{{ $service->duration_minutes }} min</td>
                            @foreach([1, 2, 3, 4, 5, 6, 0] as $day)
                                @php($rule = $rulesByDay->get($day))
                                <td>
                                    @if($rule)
                                        <span class="muted">{{ substr($rule->start_time, 0, 5) }}-{{ substr($rule->end_time, 0, 5) }}</span><br>
                                        <strong>{{ $rule->capacity }}</strong>
                                    @else
                                        <span class="muted">neradno</span>
                                    @endif
                                </td>
                            @endforeach
                            <td>
                                <div class="actions">
                                    <a class="button" href="{{ route('admin.slots.weekly.edit', $service) }}">Podesi nedelju</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">Nema aktivnih usluga.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
