@extends('customer.layouts.app')

@section('title', __('ui.site_visit_details'))

@section('content')
@php
    $statusBadgeClass = match ($siteVisit->status) {
        \App\Enums\SiteVisitStatus::Requested => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        \App\Enums\SiteVisitStatus::Confirmed => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        \App\Enums\SiteVisitStatus::Completed => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
        \App\Enums\SiteVisitStatus::Cancelled => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        \App\Enums\SiteVisitStatus::NoShow => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
    };
    $unitLabel = $siteVisit->property?->measurement_unit
        ? __('ui.unit_'.$siteVisit->property->measurement_unit->value)
        : '';
@endphp

<div class="container">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="mb-3">
                <a href="{{ route('customer.site.visits.index', ['locale' => app()->getLocale()]) }}"
                   class="btn btn-sm btn-outline-secondary">
                    &larr; {{ __('ui.back_to_site_visits') }}
                </a>
            </div>

            @if (session('success'))
                <div class="alert alert-success border-0 shadow-sm mb-4" role="alert">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <div class="card border-0 shadow-sm" style="border-top: 3px solid #D4B477 !important;">
                <div class="card-header bg-white border-bottom py-3 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
                    <div>
                        <h1 class="h4 mb-1 fw-semibold" style="color: #123C32;">{{ __('ui.site_visit_details') }}</h1>
                        <div class="small text-muted">
                            {{ __('ui.submitted_at') }}:
                            {{ $siteVisit->created_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                        </div>
                    </div>
                    <span class="badge fs-6 {{ $statusBadgeClass }}">
                        {{ __('ui.visit_status_'.$siteVisit->status->value) }}
                    </span>
                </div>

                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-12 col-md-6">
                            <div class="text-muted small text-uppercase mb-1">{{ __('ui.property') }}</div>
                            <div class="fw-semibold fs-6">{{ $siteVisit->property?->title ?? __('ui.property') }}</div>
                            @if ($siteVisit->property?->reference_number)
                                <div class="small text-muted">
                                    {{ __('ui.reference_number') }}: {{ $siteVisit->property->reference_number }}
                                </div>
                            @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="text-muted small text-uppercase mb-1">{{ __('ui.requested_date') }}</div>
                            <div class="fw-semibold fs-6">
                                {{ $siteVisit->requested_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                            </div>
                        </div>

                        @if ($siteVisit->property?->city || $siteVisit->property?->address)
                            <div class="col-12 col-md-6">
                                <div class="text-muted small text-uppercase mb-1">{{ __('ui.address') }}</div>
                                <div>
                                    {{ $siteVisit->property->address }}
                                    @if ($siteVisit->property->city)
                                        <div class="small text-muted">{{ $siteVisit->property->city->name }}</div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if ($siteVisit->property?->land_size !== null)
                            <div class="col-12 col-md-6">
                                <div class="text-muted small text-uppercase mb-1">{{ __('ui.land_size') }}</div>
                                <div>
                                    {{ rtrim(rtrim((string) $siteVisit->property->land_size, '0'), '.') }} {{ $unitLabel }}
                                </div>
                            </div>
                        @endif

                        @if ($siteVisit->inquiry)
                            <div class="col-12">
                                <div class="text-muted small text-uppercase mb-1">{{ __('ui.related_inquiry') }}</div>
                                <a href="{{ route('customer.inquiry.detail', ['locale' => app()->getLocale(), 'inquiry' => $siteVisit->inquiry->id]) }}"
                                   class="text-decoration-none fw-medium"
                                   style="color: #123C32;">
                                    {{ __('ui.inquiry_option_label', [
                                        'id' => $siteVisit->inquiry->id,
                                        'property' => $siteVisit->property?->title ?? __('ui.property'),
                                    ]) }}
                                </a>
                            </div>
                        @endif

                        <div class="col-12">
                            <div class="text-muted small text-uppercase mb-1">{{ __('ui.notes') }}</div>
                            <div class="p-3 rounded" style="background-color: #F7F7F2;">
                                @if ($siteVisit->notes)
                                    <p class="mb-0" style="white-space: pre-wrap;">{{ $siteVisit->notes }}</p>
                                @else
                                    <p class="mb-0 text-muted">{{ __('ui.no_notes_provided') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @if ($siteVisit->status === \App\Enums\SiteVisitStatus::Requested)
                    <div class="card-footer bg-white border-top py-3 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
                        <span class="small text-muted">{{ __('ui.visit_pending_cancel_note') }}</span>
                        <form action="{{ route('customer.site.visit.cancel', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id]) }}"
                              method="POST"
                              class="m-0"
                              onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('ui.confirm_cancel_visit')) }});">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                {{ __('ui.cancel_request') }}
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
