<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Nova prijava - Servio</title>
</head>
<body>
    <h1>Nova prijava</h1>

    @if($errors->any())
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="/prijava">
        @csrf

        <div>
            <label>Naslov</label><br>
            <input type="text" name="title" value="{{ old('title') }}">
        </div>

        <div>
            <label>Opis</label><br>
            <textarea name="description">{{ old('description') }}</textarea>
        </div>

        <div>
            <label>Kategorija</label><br>
            <input type="text" name="category" value="{{ old('category') }}">
        </div>

        <div>
            <label>Lokacija</label><br>
            <input type="text" name="location" value="{{ old('location') }}">
        </div>

        <button type="submit">Pošalji prijavu</button>
    </form>

    <p><a href="/">Nazad</a></p>
</body>
</html>