<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('ui.meta_description') }}">
    <meta name="theme-color" content="#123C32">
    <title>{{ __('ui.brand') }} | Customer</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="visually-hidden-focusable p-3" href="#main-content">{{ __('ui.skip_to_content') }}</a>
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="{{ route('customer.dashboard', ['locale' => app()->getLocale()]) }}">
                {{ __('ui.brand') }}
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="{{ __('ui.toggle_navigation') }}">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('customer.dashboard', ['locale' => app()->getLocale()]) }}">
                            {{ __('ui.dashboard') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('customer.dashboard', ['locale' => app()->getLocale()]) }}">
                            {{ __('ui.dashboard') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('customer.profile', ['locale' => app()->getLocale()]) }}">
                            {{ __('ui.my_profile') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('customer.properties', ['locale' => app()->getLocale()]) }}">
                            {{ ui.browse_properties }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('customer.favorites', ['locale' => app()->getLocale()]) }}">
                            {{ ui.favorite_properties }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            {{ __('ui.my_inquiries') }}
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <form id="logout-form" action="{{ route('logout', ['locale' => app()->getLocale()]) }}" method="POST" class="d-none">
                            @csrf
                        </form>
                        <a class="nav-link text-danger"
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            {{ __('ui.logout') }}
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="pt-5">
        @yield('content')
    </main>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @vite('resources/js/app.js')
</body>
</html>