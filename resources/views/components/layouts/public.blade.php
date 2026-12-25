@props([
    'title'       => null,
    'description' => null,
    'keywords'    => null,
    'noindex'     => false,
    'schema'      => null,
    'wide'        => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <x-seo
        :title="$title"
        :description="$description"
        :keywords="$keywords"
        :noindex="$noindex"
        :schema="$schema"
    />

    <link rel="icon" href="{{ asset('images/logo-phone-repair.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-phone-repair.png') }}">

    @vite(['resources/css/app.css', 'resources/js/public.js'])

    @stack('styles')
</head>

<body class="page {{ $wide ? 'page--wide' : '' }}">
    <a class="skip-link" href="#konten">Lompat ke konten utama</a>

    <header class="site-header">
        <a href="{{ route('home') }}" class="brand" aria-label="Beranda Phone Repair">
            <img src="{{ asset('images/logo-phone-repair.png') }}"
                 alt=""
                 width="332" height="232" class="brand__logo">
            <span class="brand__name">Phone Repair</span>
        </a>

        {{-- Tidak ada tautan masuk staf di halaman pelanggan. Staf membuka
             /login langsung. --}}
        <nav class="site-nav" aria-label="Navigasi utama">
            <a href="{{ route('servis.cek') }}"
               class="btn btn--ghost {{ request()->routeIs('servis.cek') ? 'is-active' : '' }}"
               @if (request()->routeIs('servis.cek')) aria-current="page" @endif>
                Cek status
            </a>
        </nav>
    </header>

    <main id="konten" class="site-main" tabindex="-1">
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <p class="site-footer__copy">&copy; {{ date('Y') }} Phone Repair</p>
        <nav class="site-footer__links" aria-label="Tautan legal">
            <a href="{{ route('servis.cek') }}">Cek status</a>
            <a href="{{ route('legal.privasi') }}">Kebijakan privasi</a>
            <a href="{{ route('legal.syarat') }}">Syarat &amp; ketentuan</a>
        </nav>
    </footer>

    @stack('scripts')
</body>
</html>
