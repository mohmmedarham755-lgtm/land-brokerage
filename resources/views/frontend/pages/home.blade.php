@extends('frontend.layouts.app')

@section('title', __('ui.hero_title').' | '.__('ui.brand'))

@push('head')
@if ($properties->isNotEmpty())
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "ItemList",
    "name": "{{ __('ui.latest_title') }}",
    "itemListElement": [
        @foreach ($properties as $index => $property)
        {
            "@type": "RealEstateListing",
            "position": {{ $index + 1 }},
            "name": "{{ $property->title }}",
            "url": "{{ route('home', ['locale' => app()->getLocale()]) }}",
            "price": "{{ $property->price }}",
            "priceCurrency": "{{ $property->currency }}"
        }@if (! $loop->last)
        ,
        @endif
        @endforeach
    ]
}
</script>
@endif
@endpush

@section('content')
    <section class="hero">
        <div class="container">
            <div class="hero-grid">
                <div class="hero-content">
                    <p class="hero-eyebrow mb-0">{{ __('ui.hero_eyebrow') }}</p>
                    <div class="hero-rule" aria-hidden="true"></div>
                    <h1 class="hero-title">{{ __('ui.hero_title') }}</h1>
                    <p class="hero-description mb-0">{{ __('ui.hero_description') }}</p>
                </div>
                <aside class="account-panel" aria-label="{{ __('ui.account') }}">
                    <a href="{{ route('login', ['locale' => app()->getLocale()]) }}" class="btn btn-outline-success account-button">
                        {{ __('ui.auth_login') }} <span>{{ __('ui.coming_soon') }}</span>
                    </a>
                    <a href="{{ route('register', ['locale' => app()->getLocale()]) }}" class="btn btn-success account-button">
                        {{ __('ui.auth_register') }} <span>{{ __('ui.coming_soon') }}</span>
                    </a>
                </aside>
            </div>
        </div>
    </section>

    <section class="search-section" aria-labelledby="search-heading">
        <div class="container">
            <div class="search-panel">
                <div class="search-heading">
                    <p class="section-eyebrow">{{ __('ui.search_eyebrow') }}</p>
                    <h2 id="search-heading">{{ __('ui.search_title') }}</h2>
                </div>
                @if ($searchErrors->any())
                    <div class="alert alert-danger search-errors" role="alert">
                        <strong>{{ __('ui.search_error_title') }}</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($searchErrors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form method="get" action="{{ route('home', ['locale' => app()->getLocale()]) }}" class="property-search">
                    <div class="search-field search-field-wide">
                        <label for="listing_type">{{ __('ui.listing_type') }}</label>
                        <select id="listing_type" name="listing_type" class="form-select">
                            <option value="">{{ __('ui.any_listing_type') }}</option>
                            <option value="sale" @selected(request('listing_type') === 'sale')>{{ __('ui.listing_type_sale') }}</option>
                            <option value="rental" @selected(request('listing_type') === 'rental')>{{ __('ui.listing_type_rental') }}</option>
                        </select>
                    </div>
                    <div class="search-field">
                        <label for="category">{{ __('ui.category') }}</label>
                        <select id="category" name="category" class="form-select">
                            <option value="">{{ __('ui.any_category') }}</option>
                            @foreach ($categories as $category)
                                @php
                                    $categoryName = __('ui.category_'.$category->slug);
                                    $categoryName = $categoryName === 'ui.category_'.$category->slug ? $category->name : $categoryName;
                                @endphp
                                <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $categoryName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="search-field">
                        <label for="province">{{ __('ui.province') }}</label>
                        <select id="province" name="province" class="form-select">
                            <option value="">{{ __('ui.any_province') }}</option>
                            @foreach ($provinces as $province)
                                <option value="{{ $province->id }}" @selected((string) request('province') === (string) $province->id)>{{ $province->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="search-field">
                        <label for="district">{{ __('ui.district') }}</label>
                        <select id="district" name="district" class="form-select">
                            <option value="">{{ __('ui.any_district') }}</option>
                            @foreach ($provinces as $province)
                                @foreach ($province->districts as $district)
                                    <option value="{{ $district->id }}" data-province="{{ $province->id }}"
                                        @selected((string) request('district') === (string) $district->id)>{{ $district->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="search-field">
                        <label for="city">{{ __('ui.city') }}</label>
                        <select id="city" name="city" class="form-select">
                            <option value="">{{ __('ui.any_city') }}</option>
                            @foreach ($provinces as $province)
                                @foreach ($province->districts as $district)
                                    @foreach ($district->cities as $city)
                                        <option value="{{ $city->id }}" data-district="{{ $district->id }}" data-province="{{ $province->id }}"
                                            @selected((string) request('city') === (string) $city->id)>{{ $city->name }}</option>
                                    @endforeach
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="search-field">
                        <label for="min_price">{{ __('ui.min_price') }}</label>
                        <input id="min_price" name="min_price" type="number" min="0" step="0.01"
                            class="form-control" value="{{ request('min_price') }}" placeholder="{{ __('ui.price_placeholder') }}">
                    </div>
                    <div class="search-field">
                        <label for="max_price">{{ __('ui.max_price') }}</label>
                        <input id="max_price" name="max_price" type="number" min="0" step="0.01"
                            class="form-control" value="{{ request('max_price') }}" placeholder="{{ __('ui.price_placeholder') }}">
                    </div>
                    <button type="submit" class="btn search-submit">{{ __('ui.search') }}</button>
                </form>
            </div>
        </div>
    </section>

    <section id="properties" class="content-section">
        <div class="container">
            <div class="section-heading">
                <div>
                    <p class="section-eyebrow">{{ $hasSearch ? __('ui.results_eyebrow') : __('ui.latest_eyebrow') }}</p>
                    <h2>{{ $hasSearch ? __('ui.results_title') : __('ui.latest_title') }}</h2>
                </div>
            </div>
            @if ($searchErrors->any())
                <div class="empty-state"><p>{{ __('ui.search_correct_filters') }}</p></div>
            @elseif ($properties->isEmpty())
                <div class="empty-state">
                    <span aria-hidden="true">⌂</span>
                    <h3>{{ $hasSearch ? __('ui.no_search_results_title') : __('ui.no_featured_title') }}</h3>
                    <p>{{ $hasSearch ? __('ui.no_search_results') : __('ui.no_featured') }}</p>
                </div>
            @else
                <div class="property-grid">
                    @foreach ($properties as $property)
                        <x-site.property-card :property="$property" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section id="categories" class="content-section category-section">
        <div class="container">
            <div class="section-heading">
                <div>
                    <p class="section-eyebrow">{{ __('ui.categories_eyebrow') }}</p>
                    <h2>{{ __('ui.categories_title') }}</h2>
                </div>
            </div>
            @if ($categories->isEmpty())
                <div class="empty-state"><p>{{ __('ui.no_categories') }}</p></div>
            @else
                <div class="category-grid">
                    @foreach ($categories as $category)
                        <x-site.category-card :category="$category" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section id="process" class="content-section foundation-note">
        <div class="container">
            <p class="section-eyebrow">{{ __('ui.intro_eyebrow') }}</p>
            <div class="process-grid">
                <div class="process-intro">
                    <h2>{{ __('ui.intro_title') }}</h2>
                    <p>{{ __('ui.intro_description') }}</p>
                </div>
                <ol class="process-list">
                    <li><span>01</span><div><h3>{{ __('ui.process_discover_title') }}</h3><p>{{ __('ui.process_discover') }}</p></div></li>
                    <li><span>02</span><div><h3>{{ __('ui.process_review_title') }}</h3><p>{{ __('ui.process_review') }}</p></div></li>
                    <li><span>03</span><div><h3>{{ __('ui.process_connect_title') }}</h3><p>{{ __('ui.process_connect') }}</p></div></li>
                </ol>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="container">
            <div class="cta-panel">
                <p class="section-eyebrow">{{ __('ui.cta_eyebrow') }}</p>
                <h2>{{ __('ui.cta_title') }}</h2>
                <p>{{ __('ui.cta_description') }}</p>
                <a class="btn cta-button" href="#search-heading">{{ __('ui.cta_button') }}</a>
            </div>
        </div>
    </section>
@endsection
