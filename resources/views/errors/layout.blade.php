<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Something went wrong') · Bhairav Pet Products</title>
    <link rel="icon" href="{{ asset('images/bhairav-mark.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fredoka:400,500,600,700|nunito:400,600,700&display=swap" rel="stylesheet">
    <style>
        :root {
            --crimson: #D91E36;
            --cream: #FFF8F0;
            --ink: #221A18;
            --muted: #6B5A52;
            --border: #EFDFCE;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 2rem 1.25rem;
            background: var(--cream);
            color: var(--ink);
            font-family: 'Nunito', ui-sans-serif, system-ui, sans-serif;
        }
        .shell {
            width: 100%;
            max-width: 34rem;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 1.75rem;
            padding: 2.5rem 2rem;
            text-align: center;
            box-shadow: 0 12px 40px rgba(74, 50, 38, 0.08);
        }
        .pet {
            width: 72px;
            height: 72px;
            margin: 0 auto 1.25rem;
            display: block;
            background-color: var(--crimson);
            opacity: 0.9;
            -webkit-mask-image: url('/images/playful/dog.svg');
            mask-image: url('/images/playful/dog.svg');
            -webkit-mask-position: center;
            mask-position: center;
            -webkit-mask-repeat: no-repeat;
            mask-repeat: no-repeat;
            -webkit-mask-size: contain;
            mask-size: contain;
        }
        .code {
            margin: 0;
            font-family: 'Fredoka', 'Nunito', ui-sans-serif, sans-serif;
            font-weight: 600;
            font-size: 3.5rem;
            line-height: 1;
            color: var(--crimson);
        }
        h1 {
            margin: 0.75rem 0 0;
            font-family: 'Fredoka', 'Nunito', ui-sans-serif, sans-serif;
            font-weight: 600;
            font-size: 1.5rem;
            letter-spacing: -0.01em;
        }
        p { margin: 0.75rem 0 0; color: var(--muted); line-height: 1.6; font-size: 0.95rem; }
        .actions { margin-top: 1.75rem; display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: center; }
        a.button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.75rem;
            padding: 0 1.4rem;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.9rem;
            text-decoration: none;
            box-shadow: 0 3px 0 rgba(74, 50, 38, 0.18);
            transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
        }
        a.primary { background: var(--crimson); color: #fff; }
        a.secondary { border: 1px solid var(--border); color: var(--ink); box-shadow: 0 3px 0 var(--border); }
        a.button:hover { filter: brightness(0.96); transform: translateY(-1px); }
        a.button:active { transform: translateY(2px); box-shadow: 0 1px 0 rgba(74, 50, 38, 0.18); }
        .brand { margin-top: 1.5rem; font-size: 0.7rem; letter-spacing: 0.24em; text-transform: uppercase; color: var(--muted); }
    </style>
</head>
<body>
    <main class="shell">
        <span class="pet" aria-hidden="true"></span>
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
