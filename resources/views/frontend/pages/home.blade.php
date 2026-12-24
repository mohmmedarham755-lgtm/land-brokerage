@extends('frontend.layouts.app')

@section('title', __('ui.hero_title').' | '.__('ui.brand'))

@section('content')
    <section class="hero d-flex align-items-center">
        <div class="container py-5">
            <div class="hero-content py-5">
                <p class="hero-eyebrow mb-0">{{ __('ui.hero_eyebrow') }}</p>
                <div class="hero-rule" aria-hidden="true"></div>
                <h1 class="hero-title">{{ __('ui.hero_title') }}</h1>
                <p class="hero-description mb-0">{{ __('ui.hero_description') }}</p>
            </div>
        </div>
    </section>

    <section class="foundation-note py-5">
        <div class="container py-lg-4">
            <p class="hero-eyebrow mb-3">{{ __('ui.intro_eyebrow') }}</p>
            <h2 class="mb-3">{{ __('ui.intro_title') }}</h2>
            <p class="mb-0">{{ __('ui.intro_description') }}</p>
        </div>
    </section>
@endsection
