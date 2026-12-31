@extends('customer.layouts.app')

@section('title', __('ui.sell_request_details').' #'.$sellRequest->id)

@section('content')
@php
    $statusBadgeClass = match ($sellRequest->status) {
        \App\Enums\RequestStatus::New => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        \App\Enums\RequestStatus::Reviewing => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        \App\Enums\RequestStatus::Matched => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        \App\Enums\RequestStatus::Closed => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        \App\Enums\RequestStatus::Rejected => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
    };
    $verificationBadgeClass = match ($sellRequest->verification_status) {
        \App\Enums\VerificationStatus::Pending => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        \App\Enums\VerificationStatus::Verified => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        \App\Enums\VerificationStatus::Rejected => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
    };
    $unitLabel = $sellRequest->measurement_unit ? __('ui.unit_'.$sellRequest->measurement_unit->value) : '';
@endphp

<div class="container">
    <div class="mb-3">
        <a href="{{ route('customer.sell.requests.index', ['locale' => app()->getLocale()]) }}" class="btn btn-sm btn-outline-secondary">
            &larr; {{ __('ui.back_to_sell_requests') }}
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
                <h1 class="h4 mb-1 fw-semibold" style="color: #123C32;">{{ __('ui.sell_request_details') }} #{{ $sellRequest->id }}</h1>
                <div class="small text-muted">
                    {{ __('ui.submitted_at') }}: {{ $sellRequest->created_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <span class="badge fs-6 {{ $verificationBadgeClass }}">
                    {{ __('ui.verification_status_'.$sellRequest->verification_status->value) }}
                </span>
                <span class="badge fs-6 {{ $statusBadgeClass }}">
                    {{ __('ui.request_status_'.$sellRequest->status->value) }}
                </span>
            </div>
        </div>

        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_owner_name') }}</div>
                    <div class="fw-semibold">{{ $sellRequest->owner_name }}</div>
                    <div class="small text-muted">{{ $sellRequest->contact_phone }}</div>
                    @if ($sellRequest->contact_email)
                        <div class="small text-muted">{{ $sellRequest->contact_email }}</div>
                    @endif
                </div>

                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_location') }}</div>
                    <div class="fw-semibold">
                        @if ($sellRequest->city)
                            {{ $sellRequest->city->name }}@if ($sellRequest->city->district), {{ $sellRequest->city->district->name }}@endif
                            @if ($sellRequest->city->district?->province), {{ $sellRequest->city->district->province->name }}@endif
                        @else
                            —
                        @endif
                    </div>
                    @if ($sellRequest->property_address)
                        <div class="small text-muted">{{ $sellRequest->property_address }}</div>
                    @endif
                </div>

                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.land_size') }}</div>
                    <div class="fw-semibold">
                        {{ rtrim(rtrim((string) $sellRequest->land_size, '0'), '.') }} {{ $unitLabel }}
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_expected_price') }}</div>
                    <div class="fw-semibold">
                        {{ $sellRequest->currency }} {{ number_format((float) $sellRequest->expected_price, 2) }}
                    </div>
                </div>

                <div class="col-12">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_description') }}</div>
                    <div class="p-3 rounded" style="background-color: #F7F7F2;">
                        @if ($sellRequest->description)
                            <p class="mb-0 small" style="white-space: pre-wrap;">{{ $sellRequest->description }}</p>
                        @else
                            <p class="mb-0 small text-muted">{{ __('ui.no_notes_provided') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if ($sellRequest->status === \App\Enums\RequestStatus::New)
            <div class="card-footer bg-white border-top p-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <span class="small text-muted">{{ __('ui.request_close_help') }}</span>
                <form action="{{ route('customer.sell.request.close', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id]) }}"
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
