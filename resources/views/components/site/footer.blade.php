<footer class="site-footer">
    <div class="container py-5">
        <div class="row g-4 align-items-start">
            <div class="col-lg-5">
        <a class="site-brand d-flex align-items-center gap-2" href="{{ route('home', ['locale' => app()->getLocale()]) }}">
            <span class="brand-mark" aria-hidden="true">L</span>
            <span>{{ __('ui.brand') }}</span>
        </a>
                <p class="footer-copy mt-3 mb-0">{{ __('ui.footer_note') }}</p>
            </div>
            <div class="col-6 col-lg-2">
                <p class="footer-heading">{{ __('ui.footer_explore') }}</p>
                <a href="#properties">{{ __('ui.nav_properties') }}</a>
                <a href="#categories">{{ __('ui.nav_categories') }}</a>
            </div>
            <div class="col-6 col-lg-2">
                <p class="footer-heading">{{ __('ui.footer_support') }}</p>
                <span>{{ __('ui.contact_placeholder') }}</span>
            </div>
            <div class="col-lg-3">
                <p class="footer-heading">{{ __('ui.footer_community') }}</p>
                <span>{{ __('ui.social_placeholder') }}</span>
            </div>
        </div>
        <div class="footer-bottom mt-5 pt-3 d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>&copy; {{ date('Y') }} {{ __('ui.brand') }}</span>
            <span>{{ __('ui.footer_rights') }}</span>
        </div>
    </div>
</footer>
