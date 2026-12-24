<footer class="site-footer py-4">
    <div class="container d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
        <a class="site-brand d-flex align-items-center gap-2" href="{{ route('home', ['locale' => app()->getLocale()]) }}">
            <span class="brand-mark" aria-hidden="true">L</span>
            <span>{{ __('ui.brand') }}</span>
        </a>
        <p class="mb-0">{{ __('ui.footer_note') }}</p>
    </div>
</footer>
