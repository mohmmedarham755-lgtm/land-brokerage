@props(['category'])

@php
    $categoryKey = 'category_'.$category->slug;
    $name = __($categoryKey) === $categoryKey ? $category->name : __($categoryKey);
@endphp

<article class="category-card h-100">
    <div class="category-icon" aria-hidden="true">
        @switch($category->slug)
            @case('residential-land') ◎ @break
            @case('commercial-land') ◇ @break
            @case('agricultural-land') ≋ @break
            @case('house')  ⌂ @break
            @case('apartment')  ▦ @break
            @default  ◫
        @endswitch
    </div>
    <div>
        <h3>{{ $name }}</h3>
        <p>{{ trans_choice('ui.category_count', $category->published_available_count, ['count' => $category->published_available_count]) }}</p>
    </div>
</article>
