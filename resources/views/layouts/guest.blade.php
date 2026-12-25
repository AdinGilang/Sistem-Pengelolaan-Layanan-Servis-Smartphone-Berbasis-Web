@php($judul = $attributes->get('judul', 'Akses staf'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1a2035">

    <title>{{ $judul }} | {{ config('seo.site_name') }}</title>

    <link rel="icon" href="{{ asset('images/logo-phone-repair.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-phone-repair.png') }}">

    @vite(['resources/css/app.css'])

    <style>
        .masuk { flex: 1; display: grid; place-items: center; padding: 32px 16px 48px; }
        .masuk__kotak { width: 100%; max-width: 420px; }
        .masuk__merek { display: flex; justify-content: center; margin-bottom: 20px; }
        .masuk__form { display: grid; gap: 18px; margin-top: 20px; }
        .masuk__form .btn--solid { width: 100%; }

        .tautan {
            display: inline-flex;
            align-items: center;
            min-height: 44px;
            padding: 0;
            border: 0;
            background: none;
            color: var(--blue-dark);
            font: inherit;
            font-size: 14px;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .tautan:hover { color: var(--navy); }
    </style>
</head>
<body class="page">
    <main class="masuk">
        <div class="masuk__kotak anim-fade-up">
            <div class="masuk__merek">
                <a href="{{ route('home') }}" class="brand" aria-label="Beranda Phone Repair">
                    <img src="{{ asset('images/logo-phone-repair.png') }}" alt="" width="332" height="232" class="brand__logo">
                    <span class="brand__name">Phone Repair</span>
                </a>
            </div>

            <div class="panel">
                <h1 class="panel__title">{{ $judul }}</h1>
                {{ $slot }}
            </div>
        </div>
    </main>

    @stack('scripts')
</body>
</html>
