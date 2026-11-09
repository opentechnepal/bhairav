<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Something went wrong') · Bhairav Pet Products</title>
    <link rel="icon" href="{{ asset('images/bhairav-mark.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600|oswald:500,600&display=swap" rel="stylesheet">
    <style>
        :root {
            --crimson: #C8102E;
            --charcoal: #1D1D1D;
            --brass: #B8862F;
            --ivory: #FBF8F5;
            --warm-grey: #6F625B;
            --border: #E7DFD7;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 2rem 1.25rem;
            background: var(--ivory);
            color: var(--charcoal);
            font-family: Figtree, ui-sans-serif, system-ui, sans-serif;
        }
        .shell {
            width: 100%;
            max-width: 34rem;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 1.25rem;
            padding: 2.5rem 2rem;
            text-align: center;
            box-shadow: 0 12px 40px rgba(29, 29, 29, 0.08);
        }
        .crest { width: 56px; height: 56px; object-fit: contain; margin: 0 auto 1.25rem; display: block; }
        .code {
            margin: 0;
            font-family: Oswald, ui-sans-serif, sans-serif;
            font-size: 3.5rem;
            line-height: 1;
            letter-spacing: 0.04em;
            color: var(--crimson);
        }
        h1 {
            margin: 0.75rem 0 0;
            font-family: Oswald, ui-sans-serif, sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            letter-spacing: 0.01em;
        }
        p { margin: 0.75rem 0 0; color: var(--warm-grey); line-height: 1.6; font-size: 0.95rem; }
        .actions { margin-top: 1.75rem; display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: center; }
        a.button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.75rem;
            padding: 0 1.4rem;
            border-radius: 0.75rem;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            transition: filter 0.15s ease;
        }
        a.primary { background: var(--crimson); color: #fff; }
        a.secondary { border: 1px solid var(--border); color: var(--charcoal); }
        a:hover { filter: brightness(0.95); }
        .brand { margin-top: 1.5rem; font-size: 0.7rem; letter-spacing: 0.24em; text-transform: uppercase; color: var(--warm-grey); }
    </style>
</head>
<body>
    <main class="shell">
        <img class="crest" src="{{ asset('images/bhairav-mark.svg') }}" alt="Bhairav Pet Products">
        <p class="code">@yield('code', 'Error')</p>
        <h1>@yield('title', 'Something went wrong')</h1>
        <p>@yield('message', 'Please try again in a moment.')</p>
        <div class="actions">
            <a class="button primary" href="{{ url('/') }}">Back to home</a>
            <a class="button secondary" href="{{ url('/products') }}">Shop pet supplies</a>
        </div>
        <p class="brand">Bhairav Pet Products · Banepa, Kavre</p>
    </main>
</body>
</html>
