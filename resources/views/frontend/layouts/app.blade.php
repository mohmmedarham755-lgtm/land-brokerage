<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('ui.meta_description') }}">
    <meta name="theme-color" content="#123C32">
    <meta name="robots" content="index, follow">
    <title>@yield('title', __('ui.brand'))</title>
    @php
        $currentUrl = url()->current();
        $locale = app()->getLocale();
    @endphp
    <link rel="canonical" href="{{ $currentUrl }}">
    @foreach (config('locales.supported') as $loc => $label)
        <link rel="alternate" hreflang="{{ $loc }}" href="{{ route('home', ['locale' => $loc]) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ route('home', ['locale' => config('app.locale')]) }}">
    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', __('ui.brand'))">
    <meta property="og:description" content="{{ __('ui.meta_description') }}">
    <meta property="og:url" content="{{ $currentUrl }}">
    <meta property="og:site_name" content="{{ __('ui.brand') }}">
    <meta property="og:locale" content="{{ str_replace('_', '-', $locale) }}">
    @foreach (config('locales.supported') as $loc => $label)
        @if ($loc !== $locale)
            <meta property="og:locale:alternate" content="{{ str_replace('_', '-', $loc) }}">
        @endif
    @endforeach
    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', __('ui.brand'))">
    <meta name="twitter:description" content="{{ __('ui.meta_description') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
    <a class="visually-hidden-focusable p-3" href="#main-content">{{ __('ui.skip_to_content') }}</a>
    <x-site.navigation />
    <main id="main-content">
        @yield('content')
    </main>
    <x-site.footer />
</body>
</html>
