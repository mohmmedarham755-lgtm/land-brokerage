@extends('frontend.layouts.app')

@section('title', __('ui.error_500_title').' | '.__('ui.brand'))

@section('content')
<section class="content-section">
    <div class="container text-center py-5">
        <h1 class="display-1 fw-bold" style="color:#123C32;">500</h1>
        <h2 class="h4 mb-3">{{ __('ui.error_500_heading') }}</h2>
        <p class="text-muted mb-4">{{ __('ui.error_500_message') }}</p>
        <a href="{{ route('home', ['locale' => app()->getLocale()]) }}" class="btn btn-success">
            {{ __('ui.error_back_home') }}
        </a>
    </div>
</section>
@endsection
