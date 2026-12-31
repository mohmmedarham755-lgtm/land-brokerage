<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123C32">
    <title>@yield('title', __('ui.staff_panel')) | {{ __('ui.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100" style="background-color: #F7F7F2; color: #252A28;">
    <a class="visually-hidden-focusable p-3" href="#main-content">{{ __('ui.skip_to_content') }}</a>

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm" style="background-color: #123C32; border-bottom: 2px solid #D4B477;">
        <div class="container-fluid px-lg-4">
            <a class="navbar-brand fw-semibold d-flex align-items-center gap-2" href="{{ route('staff.dashboard', ['locale' => app()->getLocale()]) }}" style="color: #F7F7F2;">
                <span class="brand-mark" aria-hidden="true">S</span>
                <span>{{ __('ui.staff_panel') }}</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#staffNavbar"
                    aria-controls="staffNavbar" aria-expanded="false" aria-label="{{ __('ui.toggle_navigation') }}">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="staffNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('staff.dashboard') ? 'active fw-semibold' : '' }}"
                           href="{{ route('staff.dashboard', ['locale' => app()->getLocale()]) }}"
                           @if (request()->routeIs('staff.dashboard')) style="color: #D4B477;" @endif>
                            {{ __('ui.staff_nav_dashboard') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('staff.properties.*') ? 'active fw-semibold' : '' }}"
                           href="{{ route('staff.properties.index', ['locale' => app()->getLocale()]) }}"
                           @if (request()->routeIs('staff.properties.*')) style="color: #D4B477;" @endif>
                            {{ __('ui.staff_nav_properties') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('staff.inquiries', 'staff.inquiry.*') ? 'active fw-semibold' : '' }}"
                           href="{{ route('staff.inquiries', ['locale' => app()->getLocale()]) }}"
                           @if (request()->routeIs('staff.inquiries', 'staff.inquiry.*')) style="color: #D4B477;" @endif>
                            {{ __('ui.staff_nav_inquiries') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('staff.site.*') ? 'active fw-semibold' : '' }}"
                           href="{{ route('staff.site.visits.index', ['locale' => app()->getLocale()]) }}"
                           @if (request()->routeIs('staff.site.*')) style="color: #D4B477;" @endif>
                            {{ __('ui.staff_nav_site_visits') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('staff.buy.*') ? 'active fw-semibold' : '' }}"
                           href="{{ route('staff.buy.requests.index', ['locale' => app()->getLocale()]) }}"
                           @if (request()->routeIs('staff.buy.*')) style="color: #D4B477;" @endif>
                            {{ __('ui.buy_requests') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('staff.sell.*') ? 'active fw-semibold' : '' }}"
                           href="{{ route('staff.sell.requests.index', ['locale' => app()->getLocale()]) }}"
                           @if (request()->routeIs('staff.sell.*')) style="color: #D4B477;" @endif>
                            {{ __('ui.sell_requests') }}
                        </a>
                    </li>
                </ul>

                <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-3">
                    <div class="d-flex align-items-center gap-2" aria-label="Language switcher">
                        @foreach (config('locales.supported', []) as $code => $label)
                            @php
                                $currentRoute = request()->route()?->getName();
                                $routeParams = request()->route()?->parameters() ?? [];
                                $switchUrl = $currentRoute
                                    ? route($currentRoute, array_merge($routeParams, ['locale' => $code]))
                                    : route('staff.dashboard', ['locale' => $code]);
                            @endphp
                            <a href="{{ $switchUrl }}"
                               class="text-decoration-none small {{ app()->getLocale() === $code ? 'fw-bold text-decoration-underline' : 'opacity-75' }}"
                               style="color: {{ app()->getLocale() === $code ? '#D4B477' : '#F7F7F2' }};"
                               @if (app()->getLocale() === $code) aria-current="page" @endif>
                                {{ strtoupper($code) }}
                            </a>
                        @endforeach
                    </div>

                    @auth
                        <span class="small text-white-50">{{ auth()->user()->name }}</span>
                    @endauth

                    <form action="{{ route('logout', ['locale' => app()->getLocale()]) }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light">
                            {{ __('ui.logout') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <main id="main-content" class="flex-grow-1 py-4">
        <div class="container-fluid px-lg-4">
            @yield('content')
        </div>
    </main>

    <footer class="py-3 mt-auto" style="background-color: #252A28; color: #F7F7F2;">
        <div class="container-fluid px-lg-4 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small">
            <span>{{ __('ui.brand') }} — {{ __('ui.staff_panel') }}</span>
            <span class="opacity-75">{{ __('ui.footer_rights') }}</span>
        </div>
    </footer>
</body>
</html>
