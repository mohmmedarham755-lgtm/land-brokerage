<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('ui.meta_description') }}">
    <meta name="theme-color" content="#123C32">
    <title>@yield('title', __('ui.brand'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
