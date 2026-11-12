<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gangguan Layanan - {{ config('app.name') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
               background: #f7f7f9; color: #374151; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        main { max-width: 32rem; padding: 2rem; text-align: center; }
        h1 { font-size: 1.25rem; margin: 0 0 .75rem; }
        p { line-height: 1.5; margin: 0 0 1.5rem; }
        a { color: #1654c1; }
    </style>
</head>
<body>
    <main>
        <h1>Layanan sedang terganggu</h1>
        <p>{{ $message }}</p>
        <a href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
