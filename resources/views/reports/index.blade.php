<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Servio - Prijave</title>
</head>
<body>
    <h1>Servio - Lista prijava</h1>

    @if(session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <p><a href="/prijava/nova">Nova prijava</a></p>

    @forelse($reports as $report)
        <hr>
        <h3>{{ $report->title }}</h3>
        <p><strong>Status:</strong> {{ $report->status }}</p>
        <p><strong>Kategorija:</strong> {{ $report->category }}</p>
        <p><strong>Lokacija:</strong> {{ $report->location }}</p>
        <p>{{ $report->description }}</p>
    @empty
        <p>Nema prijava.</p>
    @endforelse
</body>
</html>