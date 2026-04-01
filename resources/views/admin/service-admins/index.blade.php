@extends('layouts.admin')

@section('title', 'Servisni Admini')

@section('body')
    <div class="shell">
        @include('admin.partials.nav', ['active' => 'service-admins'])

        <div class="panel">
            @if(session('success'))
                <div class="success">{{ session('success') }}</div>
            @endif

            @if($errors->has('service_admin'))
                <div class="error">{{ $errors->first('service_admin') }}</div>
            @endif

            <div class="panel-header">
                <div>
                    <h1>Servisni admini</h1>
                    <p class="muted">Korisnici koji rade nad dodeljenim uslugama, slotovima, rezervacijama i placanjima.</p>
                </div>
                <a class="button" href="{{ route('admin.service-admins.create') }}">Novi servisni admin</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Ime</th>
                        <th>Email</th>
                        <th>Telefon</th>
                        <th>Dodeljene usluge</th>
                        <th>Akcije</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($serviceAdmins as $serviceAdmin)
                        <tr>
                            <td><strong>{{ $serviceAdmin->name }}</strong></td>
                            <td>{{ $serviceAdmin->email }}</td>
                            <td>{{ $serviceAdmin->phone }}</td>
                            <td>
                                @forelse($serviceAdmin->services as $service)
                                    <strong>{{ $service->name }}</strong><br>
                                @empty
                                    <span class="muted">nema dodeljenih usluga</span>
                                @endforelse
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button" href="{{ route('admin.service-admins.edit', $serviceAdmin) }}">Izmeni</a>
                                    <form class="inline-form" method="POST" action="{{ route('admin.service-admins.destroy', $serviceAdmin) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button" type="submit" onclick="return confirm('Obrisi servisnog admina?')">Obrisi</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">Nema servisnih admina.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
