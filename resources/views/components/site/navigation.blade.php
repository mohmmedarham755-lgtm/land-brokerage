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
            <ul class="navbar-nav ms-auto language-list align-items-lg-center gap-lg-4">
                @foreach (config('locales.supported') as $locale => $language)
                    <li class="nav-item">
                        <a class="language-link" href="{{ route('home', ['locale' => $locale]) }}"
                            hreflang="{{ $locale }}" lang="{{ $locale }}"
                            @if (app()->getLocale() === $locale) aria-current="page" @endif>
                            {{ $language }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</nav>
