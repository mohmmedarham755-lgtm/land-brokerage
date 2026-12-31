@extends('admin.layouts.app')

@section('title', __('ui.admin_site_visits_title'))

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

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h2 fw-semibold mb-1" style="color: #123C32;">{{ __('ui.admin_site_visits_title') }}</h1>
        <p class="text-muted mb-0">{{ __('ui.admin_site_visits_subtitle') }}</p>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger border-0 border-start border-4 border-danger shadow-sm mb-4" role="alert">
        <div class="fw-semibold mb-1">{{ __('ui.visit_validation_error_title') }}</div>
        <ul class="mb-0 ps-3 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #123C32 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.admin_visit_summary_total') }}</div>
                <div class="h3 fw-semibold mb-0" style="color: #123C32;">{{ $summaryCounts['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #D4B477 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.admin_visit_summary_pending') }}</div>
                <div class="h3 fw-semibold mb-0 text-warning-emphasis">{{ $summaryCounts['pending'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #198754 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.admin_visit_summary_confirmed') }}</div>
                <div class="h3 fw-semibold mb-0 text-success-emphasis">{{ $summaryCounts['confirmed'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #dc3545 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.admin_visit_summary_cancelled') }}</div>
                <div class="h3 fw-semibold mb-0 text-danger-emphasis">{{ $summaryCounts['cancelled'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 p-lg-4">
        <form action="{{ route('admin.site.visits.index', ['locale' => app()->getLocale()]) }}" method="GET">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-xl-3">
                    <label for="search" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_filter_search') }}</label>
                    <input type="text"
                           name="search"
                           id="search"
                           class="form-control form-control-sm"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="{{ __('ui.admin_visit_search_placeholder') }}">
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="status" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_filter_status') }}</label>
                    <select name="status" id="status" class="form-select form-select-sm">
                        <option value="">{{ __('ui.admin_visit_all_statuses') }}</option>
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected(($filters['status'] ?? '') === $statusOption->value)>
                                {{ __('ui.visit_status_'.$statusOption->value) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="property_id" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_filter_property') }}</label>
                    <select name="property_id" id="property_id" class="form-select form-select-sm">
                        <option value="">{{ __('ui.admin_visit_all_properties') }}</option>
                        @foreach ($properties as $property)
                            <option value="{{ $property->id }}" @selected((string) ($filters['property_id'] ?? '') === (string) $property->id)>
                                {{ $property->title }} ({{ $property->reference_number }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 col-xl-2">
                    <label for="customer_profile_id" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_filter_customer') }}</label>
                    <select name="customer_profile_id" id="customer_profile_id" class="form-select form-select-sm">
                        <option value="">{{ __('ui.admin_visit_all_customers') }}</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) ($filters['customer_profile_id'] ?? '') === (string) $customer->id)>
                                {{ $customer->user?->name ?? __('ui.admin_visit_customer') }}
                                @if ($customer->user?->email)
                                    ({{ $customer->user->email }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 col-xl-3">
                    <label for="assigned_staff_id" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_filter_staff') }}</label>
                    <select name="assigned_staff_id" id="assigned_staff_id" class="form-select form-select-sm">
                        <option value="">{{ __('ui.admin_visit_all_staff') }}</option>
                        <option value="unassigned" @selected(($filters['assigned_staff_id'] ?? '') === 'unassigned')>
                            {{ __('ui.admin_visit_unassigned') }}
                        </option>
                        @foreach ($staffMembers as $staffMember)
                            <option value="{{ $staffMember->id }}" @selected((string) ($filters['assigned_staff_id'] ?? '') === (string) $staffMember->id)>
                                {{ $staffMember->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 col-xl-2">
                    <label for="date_from" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_date_from') }}</label>
                    <input type="date"
                           name="date_from"
                           id="date_from"
                           class="form-control form-control-sm"
                           value="{{ $filters['date_from'] ?? '' }}">
                </div>

                <div class="col-6 col-md-4 col-xl-2">
                    <label for="date_to" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_date_to') }}</label>
                    <input type="date"
                           name="date_to"
                           id="date_to"
                           class="form-control form-control-sm"
                           value="{{ $filters['date_to'] ?? '' }}">
                </div>

                <div class="col-12 col-md-4 col-xl-8 d-flex gap-2 justify-content-md-end">
                    <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background-color: #123C32;">
                        {{ __('ui.admin_visit_apply_filters') }}
                    </button>
                    <a href="{{ route('admin.site.visits.index', ['locale' => app()->getLocale()]) }}" class="btn btn-sm btn-outline-secondary px-3">
                        {{ __('ui.admin_visit_reset_filters') }}
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.site_visits') }}</h2>
        <span class="badge rounded-pill" style="background-color: #123C32; color: #F7F7F2;">
            {{ $siteVisits->total() }}
        </span>
    </div>

    <div class="card-body p-0">
        @if ($siteVisits->isEmpty())
            <div class="p-5 text-center">
                <p class="h6 fw-semibold mb-2" style="color: #123C32;">{{ __('ui.admin_visit_no_results') }}</p>
                <p class="text-muted small mb-0">{{ __('ui.admin_visit_no_results_help') }}</p>
            </div>
        @else
            <div class="d-none d-lg-block table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">#</th>
                            <th scope="col">{{ __('ui.property') }}</th>
                            <th scope="col">{{ __('ui.admin_visit_customer') }}</th>
                            <th scope="col">{{ __('ui.requested_date') }}</th>
                            <th scope="col">{{ __('ui.admin_visit_assigned_staff') }}</th>
                            <th scope="col">{{ __('ui.status') }}</th>
                            <th scope="col" class="text-end pe-4">{{ __('ui.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($siteVisits as $visit)
                            <tr>
                                <td class="ps-4 small text-muted">#{{ $visit->id }}</td>
                                <td>
                                    <div class="fw-medium">{{ $visit->property?->title ?? __('ui.property') }}</div>
                                    <div class="small text-muted">
                                        {{ $visit->property?->reference_number }}
                                        @if ($visit->property?->city)
                                            · {{ $visit->property->city->name }}
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium">{{ $visit->customerProfile?->user?->name ?? '—' }}</div>
                                    <div class="small text-muted">{{ $visit->customerProfile?->phone ?? $visit->customerProfile?->user?->email }}</div>
                                </td>
                                <td class="text-nowrap small">
                                    {{ $visit->requested_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                                </td>
                                <td class="small">
                                    @if ($visit->assignedStaff)
                                        {{ $visit->assignedStaff->name }}
                                    @else
                                        <span class="text-muted">{{ __('ui.admin_visit_unassigned') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $statusBadgeClass($visit->status) }}">
                                        {{ __('ui.visit_status_'.$visit->status->value) }}
                                    </span>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a href="{{ route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $visit->id]) }}"
                                       class="btn btn-sm btn-outline-secondary">
                                        {{ __('ui.view_details') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-lg-none list-group list-group-flush">
                @foreach ($siteVisits as $visit)
                    <div class="list-group-item p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-semibold">{{ $visit->property?->title ?? __('ui.property') }}</div>
                                <div class="small text-muted">
                                    #{{ $visit->id }} · {{ $visit->property?->reference_number }}
                                </div>
                            </div>
                            <span class="badge {{ $statusBadgeClass($visit->status) }}">
                                {{ __('ui.visit_status_'.$visit->status->value) }}
                            </span>
                        </div>

                        <div class="small mb-1">
                            <span class="text-muted">{{ __('ui.admin_visit_customer') }}:</span>
                            {{ $visit->customerProfile?->user?->name ?? '—' }}
                        </div>
                        <div class="small mb-1">
                            <span class="text-muted">{{ __('ui.requested_date') }}:</span>
                            {{ $visit->requested_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                        </div>
                        <div class="small mb-3">
                            <span class="text-muted">{{ __('ui.admin_visit_assigned_staff') }}:</span>
                            {{ $visit->assignedStaff?->name ?? __('ui.admin_visit_unassigned') }}
                        </div>

                        <a href="{{ route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $visit->id]) }}"
                           class="btn btn-sm btn-outline-secondary w-100">
                            {{ __('ui.view_details') }}
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if ($siteVisits->hasPages())
        <div class="card-footer bg-white border-top py-3">
            {{ $siteVisits->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
