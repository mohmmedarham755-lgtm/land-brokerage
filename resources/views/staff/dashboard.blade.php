@extends('staff.layouts.app')

@section('title', __('ui.staff_dashboard_title'))

@section('content')
@php
    $statusBadgeClass = fn (\App\Enums\SiteVisitStatus $status): string => match ($status) {
        \App\Enums\SiteVisitStatus::Requested => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        \App\Enums\SiteVisitStatus::Confirmed => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        \App\Enums\SiteVisitStatus::Completed => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
        \App\Enums\SiteVisitStatus::Cancelled => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        \App\Enums\SiteVisitStatus::NoShow => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
    };
@endphp

<div class="row mb-4 align-items-center">
    <div class="col-12 col-md-8">
        <h1 class="h2 fw-semibold mb-1" style="color: #123C32;">{{ __('ui.staff_dashboard_title') }}</h1>
        <p class="text-muted mb-0">{{ __('ui.staff_dashboard_subtitle') }}</p>
    </div>
    <div class="col-12 col-md-4 text-md-end mt-3 mt-md-0">
        <a href="{{ route('staff.site.visits.index', ['locale' => app()->getLocale()]) }}"
           class="btn btn-sm text-white fw-semibold px-3"
           style="background-color: #123C32;">
            {{ __('ui.staff_view_all_visits') }}
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #123C32 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.staff_my_properties_count') }}</div>
                <div class="h3 fw-semibold mb-0" style="color: #123C32;">{{ $assignedPropertyCount }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #123C32 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.staff_my_inquiries_count') }}</div>
                <div class="h3 fw-semibold mb-0" style="color: #123C32;">{{ $assignedInquiryCount }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #D4B477 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.staff_visit_summary_total') }}</div>
                <div class="h3 fw-semibold mb-0" style="color: #123C32;">{{ $visitStats['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #ffc107 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.staff_visit_summary_pending') }}</div>
                <div class="h3 fw-semibold mb-0 text-warning-emphasis">{{ $visitStats['pending'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #198754 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.staff_visit_summary_confirmed') }}</div>
                <div class="h3 fw-semibold mb-0 text-success-emphasis">{{ $visitStats['confirmed'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #0d6efd !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.staff_visit_summary_completed') }}</div>
                <div class="h3 fw-semibold mb-0 text-primary-emphasis">{{ $visitStats['completed'] }}</div>
                <div class="small text-muted mt-1">{{ __('ui.staff_visit_summary_no_show') }}: {{ $visitStats['no_show'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.staff_upcoming_visits') }}</h2>
                <a href="{{ route('staff.site.visits.index', ['locale' => app()->getLocale()]) }}" class="small text-decoration-none fw-medium" style="color: #123C32;">
                    {{ __('ui.staff_view_all_visits') }} &rarr;
                </a>
            </div>
            <div class="card-body p-0">
                @if ($upcomingVisits->isEmpty())
                    <div class="p-4 text-center text-muted small">
                        {{ __('ui.staff_no_upcoming_visits') }}
                    </div>
                @else
                    <div class="d-none d-md-block table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" class="ps-4">{{ __('ui.property') }}</th>
                                    <th scope="col">{{ __('ui.staff_visit_customer') }}</th>
                                    <th scope="col">{{ __('ui.requested_date') }}</th>
                                    <th scope="col">{{ __('ui.status') }}</th>
                                    <th scope="col" class="text-end pe-4">{{ __('ui.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($upcomingVisits as $visit)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-medium">{{ $visit->property?->title ?? __('ui.property') }}</div>
                                            <div class="small text-muted">
                                                {{ $visit->property?->reference_number }}
                                                @if ($visit->property?->city)
                                                    · {{ $visit->property->city->name }}
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small fw-medium">{{ $visit->customerProfile?->user?->name ?? '—' }}</div>
                                            @if ($visit->customerProfile?->phone)
                                                <div class="small text-muted">{{ $visit->customerProfile->phone }}</div>
                                            @endif
                                        </td>
                                        <td class="text-nowrap small">
                                            {{ $visit->requested_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                                        </td>
                                        <td>
                                            <span class="badge {{ $statusBadgeClass($visit->status) }}">
                                                {{ __('ui.visit_status_'.$visit->status->value) }}
                                            </span>
                                        </td>
                                        <td class="text-end pe-4 text-nowrap">
                                            <a href="{{ route('staff.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $visit->id]) }}"
                                               class="btn btn-sm btn-outline-secondary">
                                                {{ __('ui.view_details') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="d-md-none list-group list-group-flush">
                        @foreach ($upcomingVisits as $visit)
                            <div class="list-group-item p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div class="fw-semibold">{{ $visit->property?->title ?? __('ui.property') }}</div>
                                    <span class="badge {{ $statusBadgeClass($visit->status) }}">
                                        {{ __('ui.visit_status_'.$visit->status->value) }}
                                    </span>
                                </div>
                                <div class="small text-muted mb-1">
                                    {{ $visit->customerProfile?->user?->name ?? '—' }}
                                    · {{ $visit->requested_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                                </div>
                                <a href="{{ route('staff.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $visit->id]) }}"
                                   class="btn btn-sm btn-outline-secondary w-100 mt-2">
                                    {{ __('ui.view_details') }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.staff_recent_properties') }}</h2>
                <a href="{{ route('staff.properties.index', ['locale' => app()->getLocale()]) }}" class="small text-decoration-none fw-medium" style="color: #123C32;">
                    {{ __('ui.staff_nav_properties') }} &rarr;
                </a>
            </div>
            <div class="card-body p-0">
                @if ($myProperties->isEmpty())
                    <div class="p-4 text-center text-muted small">
                        {{ __('ui.staff_no_assigned_properties') }}
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" class="ps-4">{{ __('ui.property') }}</th>
                                    <th scope="col">{{ __('ui.category') }}</th>
                                    <th scope="col" class="pe-4">{{ __('ui.status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($myProperties as $property)
                                    <tr>
                                        <td class="ps-4">
                                            <a href="{{ route('staff.properties.show', ['locale' => app()->getLocale(), 'property' => $property->id]) }}"
                                               class="text-decoration-none fw-medium" style="color: #123C32;">
                                                {{ $property->title }}
                                            </a>
                                        </td>
                                        <td class="small text-muted">
                                            {{ $property->category?->name ?? __('ui.un_categorized') }}
                                        </td>
                                        <td class="pe-4">
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">
                                                {{ ucfirst($property->publication_status?->value ?? (string) $property->publication_status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
