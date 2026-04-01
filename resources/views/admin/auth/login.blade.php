@extends('layouts.admin')

@section('title', 'Admin Login')

@section('body')
    <div class="auth">
        <div class="auth-card">
            <h1>Servio Admin</h1>
            <p class="hint">Prijava za administraciju usluga, slotova i rezervacija.</p>

            @if($errors->any())
                <div class="error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}">
                @csrf

                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="field">
                    <label for="password">Lozinka</label>
                    <input id="password" type="password" name="password" required>
                </div>

                <div class="field">
                    <label>
                        <input type="checkbox" name="remember" value="1" style="width:auto;">
                        Zapamti me
                    </label>
                </div>

                <button class="button" type="submit">Prijavi se</button>
            </form>
        </div>
    </div>
@endsection
