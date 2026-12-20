<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login SSO Gagal - OREVA</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #eaf2ff; color: #1f2937; font-family: 'Inter', system-ui, sans-serif; }
        main { max-width: 400px; margin: 16px; padding: 32px; background: #fff; border-radius: 24px; text-align: center; }
        h1 { margin: 0 0 12px; font-size: 1.25rem; }
        p { margin: 0 0 24px; line-height: 1.5; }
        a { display: block; margin-top: 10px; padding: 12px 20px; border-radius: 13px; border: 1.5px solid #2563eb; color: #1d4ed8; font-weight: 700; text-decoration: none; }
        a.primary { background: #2563eb; color: #fff; }
    </style>
</head>
<body>
    <main>
        <h1>Login SSO gagal</h1>
        <p>{{ $message }}</p>
        <a class="primary" href="{{ route('login') }}">Masuk dengan NRK &amp; Password</a>
        @if ($portalUrl)
            <a href="{{ $portalUrl }}">Kembali ke Portal</a>
        @endif
    </main>
</body>
</html>
