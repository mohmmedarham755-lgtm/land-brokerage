<nav class="navbar navbar-expand-lg site-nav" aria-label="{{ __('ui.primary_navigation') }}">
    <div class="container py-2">
        <a class="navbar-brand site-brand d-flex align-items-center gap-3" href="{{ route('home', ['locale' => app()->getLocale()]) }}">
            <span class="brand-mark" aria-hidden="true">L</span>
            <span>{{ __('ui.brand') }}</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#site-navigation"
            aria-controls="site-navigation" aria-expanded="false" aria-label="{{ __('ui.toggle_navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="site-navigation">
            <ul class="navbar-nav me-auto main-navigation align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="#properties">{{ __('ui.nav_properties') }}</a></li>
                <li class="nav-item"><a class="nav-link" href="#categories">{{ __('ui.nav_categories') }}</a></li>
                <li class="nav-item"><a class="nav-link" href="#process">{{ __('ui.nav_how_it_works') }}</a></li>
            </ul>
            <ul class="navbar-nav ms-auto language-list align-items-lg-center gap-lg-4">
                @foreach (config('locales.supported') as $locale => $language)
                    <li class="nav-item">
                        <a class="language-link" href="{{ route('home', ['locale' => $locale]).(request()->getQueryString() ? '?'.request()->getQueryString() : '') }}"
                            hreflang="{{ $locale }}" lang="{{ $locale }}"
                            @if (app()->getLocale() === $locale) aria-current="page" @endif>
                            {{ $language }}
                        </a>
                    </li>
                @endforeach
                @if (Auth::check())
                    <li class="nav-item ms-3">
                        <form method="POST" action="{{ route('logout', ['locale' => app()->getLocale()]) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="nav-link link-danger p-0">{{ __('ui.auth_logout') }}</button>
                        </form>
                    </li>
                @else
                    <li class="nav-item ms-2">
                        <a class="nav-link btn btn-sm btn-outline-success" href="{{ route('login', ['locale' => app()->getLocale()]) }}">
                            {{ __('ui.auth_login') }}
                        </a>
                    </li>
                    <li class="nav-item ms-2">
                        <a class="nav-link btn btn-sm btn-success" href="{{ route('register', ['locale' => app()->getLocale()]) }}">
                            {{ __('ui.auth_register') }}
                        </a>
                    </li>
                @endif
            </ul>
        </div>
    </div>
</nav>
