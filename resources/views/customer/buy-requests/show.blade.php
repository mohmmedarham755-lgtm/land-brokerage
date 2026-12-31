@extends('customer.layouts.app')

@section('title', __('ui.buy_request_details').' #'.$buyRequest->id)

@section('content')
@php
    $statusBadgeClass = match ($buyRequest->status) {
        \App\Enums\RequestStatus::New => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        \App\Enums\RequestStatus::Reviewing => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        \App\Enums\RequestStatus::Matched => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        \App\Enums\RequestStatus::Closed => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        \App\Enums\RequestStatus::Rejected => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
    };
    $unitLabel = $buyRequest->measurement_unit ? __('ui.unit_'.$buyRequest->measurement_unit->value) : '';
@endphp

<div class="container">
    <div class="mb-3">
        <a href="{{ route('customer.buy.requests.index', ['locale' => app()->getLocale()]) }}" class="btn btn-sm btn-outline-secondary">
            &larr; {{ __('ui.back_to_buy_requests') }}
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('ui.close') }}"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('ui.close') }}"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm" style="border-top: 3px solid #D4B477 !important;">
        <div class="card-header bg-white border-bottom py-3 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
            <div>
                <h1 class="h4 mb-1 fw-semibold" style="color: #123C32;">{{ __('ui.buy_request_details') }} #{{ $buyRequest->id }}</h1>
                <div class="small text-muted">
                    {{ __('ui.submitted_at') }}: {{ $buyRequest->created_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                </div>
            </div>
            <span class="badge fs-6 {{ $statusBadgeClass }}">
                {{ __('ui.request_status_'.$buyRequest->status->value) }}
            </span>
        </div>

        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.property_category') }}</div>
                    <div class="fw-semibold">{{ $buyRequest->propertyCategory?->name ?? __('ui.any_category') }}</div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_location') }}</div>
                    <div class="fw-semibold">
                        {{ collect([$buyRequest->preferredCity?->name, $buyRequest->preferredDistrict?->name, $buyRequest->preferredProvince?->name])->filter()->implode(', ') ?: __('ui.any_province') }}
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_budget') }}</div>
                    <div class="fw-semibold">
                        @if ($buyRequest->budget_min !== null || $buyRequest->budget_max !== null)
                            {{ $buyRequest->currency }}
                            {{ $buyRequest->budget_min !== null ? number_format((float) $buyRequest->budget_min, 2) : '0.00' }}
                            –
                            {{ $buyRequest->budget_max !== null ? number_format((float) $buyRequest->budget_max, 2) : '∞' }}
                        @else
                            —
                        @endif
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.land_size') }}</div>
                    <div class="fw-semibold">
                        @if ($buyRequest->land_size_min !== null || $buyRequest->land_size_max !== null)
                            {{ $buyRequest->land_size_min !== null ? rtrim(rtrim((string) $buyRequest->land_size_min, '0'), '.') : '0' }}
                            –
                            {{ $buyRequest->land_size_max !== null ? rtrim(rtrim((string) $buyRequest->land_size_max, '0'), '.') : '∞' }}
                            {{ $unitLabel }}
                        @else
                            —
                        @endif
                    </div>
                </div>

                @if ($buyRequest->purpose)
                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_purpose') }}</div>
                        <div class="fw-semibold">{{ $buyRequest->purpose }}</div>
                    </div>
                @endif

                <div class="col-12">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_additional_requirements') }}</div>
                    <div class="p-3 rounded" style="background-color: #F7F7F2;">
                        @if ($buyRequest->additional_requirements)
                            <p class="mb-0 small" style="white-space: pre-wrap;">{{ $buyRequest->additional_requirements }}</p>
                        @else
                            <p class="mb-0 small text-muted">{{ __('ui.no_notes_provided') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if ($buyRequest->status === \App\Enums\RequestStatus::New)
            <div class="card-footer bg-white border-top p-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <span class="small text-muted">{{ __('ui.request_close_help') }}</span>
                <form action="{{ route('customer.buy.request.close', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id]) }}"
                      method="POST"
                      onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('ui.request_confirm_close')) }});">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        {{ __('ui.request_close_action') }}
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
