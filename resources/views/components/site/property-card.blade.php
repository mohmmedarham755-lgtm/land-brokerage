@props(['property'])

@php
    $locale = app()->getLocale();
    $translation = $property->translations->firstWhere('locale', $locale)
        ?? $property->translations->first();
    $publicImage = $property->images->first(function ($image) {
        return $image->disk === 'public'
            && Illuminate\Support\Facades\Storage::disk('public')->exists($image->path);
    });
    $imageUrl = $publicImage ? Illuminate\Support\Facades\Storage::disk('public')->url($publicImage->path) : null;
@endphp

<article class="property-card h-100">
    <div class="property-card-media">
        @if ($publicImage)
            <img src="{{ $imageUrl }}"
                alt="{{ $publicImage->alt_text ?: ($translation?->title ?: $property->title) }}"
                loading="lazy">
        @else
            <div class="property-fallback" role="img" aria-label="{{ __('ui.image_placeholder') }}">
                <span aria-hidden="true">⌂</span>
            </div>
        @endif
        <span class="listing-badge">{{ __('ui.listing_type_'.$property->listing_type->value) }}</span>
    </div>
    <div class="property-card-body">
        <p class="property-category">{{ $property->category?->name }}</p>
        <h3>{{ $translation?->title ?: $property->title }}</h3>
        <p class="property-location">
    @if ($property->city)
        {{ $property->city->name }}
        @if ($property->city->district)
            · {{ $property->city->district->name }}
            @if ($property->city->district->province)
                · {{ $property->city->district->province->name }}
            @endif
        @endif
    @endif
</p>
        <div class="property-meta">
            <strong>{{ $property->currency }} {{ $property->price }}</strong>
            <span>{{ $property->land_size }} {{ __('ui.unit_'.$property->measurement_unit->value) }}</span>
        </div>
    </div>
</article>
