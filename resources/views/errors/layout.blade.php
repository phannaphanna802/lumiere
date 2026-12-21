{{-- Self-contained error page: it must render even if the database or the asset build is unavailable. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#F8F5EF;color:#342B27;font-family:Georgia,'Times New Roman',serif;padding:2rem;text-align:center}
        .code{font-size:.75rem;letter-spacing:.4em;text-transform:uppercase;color:#a98f66;font-family:system-ui,sans-serif}
        h1{font-weight:400;font-size:clamp(2.4rem,7vw,4.5rem);margin:1.2rem 0 1rem;line-height:1.05}
        p{font-family:system-ui,sans-serif;color:#6b5d55;max-width:30rem;margin:0 auto 2.2rem;line-height:1.7}
        a{display:inline-block;background:#342B27;color:#F8F5EF;text-decoration:none;font-family:system-ui,sans-serif;font-size:.72rem;letter-spacing:.24em;text-transform:uppercase;padding:1.1rem 2.2rem;border-radius:999px}
    </style>
</head>
<body>
    <main>
        <div class="code">Error {{ $code }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a href="{{ url('/') }}">Back to the boutique</a>
    </main>
</body>
</html>
