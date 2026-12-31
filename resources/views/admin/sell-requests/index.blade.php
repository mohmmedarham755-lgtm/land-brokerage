@extends('admin.layouts.app')

@section('title', __('ui.admin_sell_requests_title'))

@section('content')
@php
    $statusBadgeClass = fn (\App\Enums\RequestStatus $status): string => match ($status) {
        \App\Enums\RequestStatus::New => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        \App\Enums\RequestStatus::Reviewing => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        \App\Enums\RequestStatus::Matched => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        \App\Enums\RequestStatus::Closed => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        \App\Enums\RequestStatus::Rejected => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
    };
    $verificationBadgeClass = fn (\App\Enums\VerificationStatus $status): string => match ($status) {
        \App\Enums\VerificationStatus::Pending => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        \App\Enums\VerificationStatus::Verified => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        \App\Enums\VerificationStatus::Rejected => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
    };
@endphp

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h2 fw-semibold mb-1" style="color: #123C32;">{{ __('ui.admin_sell_requests_title') }}</h1>
        <p class="text-muted mb-0">{{ __('ui.admin_sell_requests_subtitle') }}</p>
    </div>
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
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #123C32 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.request_summary_total') }}</div>
                <div class="h3 fw-semibold mb-0" style="color: #123C32;">{{ $summaryCounts['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #D4B477 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.request_status_new') }}</div>
                <div class="h3 fw-semibold mb-0 text-warning-emphasis">{{ $summaryCounts['new'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #0dcaf0 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.request_status_reviewing') }}</div>
                <div class="h3 fw-semibold mb-0 text-info-emphasis">{{ $summaryCounts['reviewing'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #ffc107 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.verification_status_pending') }}</div>
                <div class="h3 fw-semibold mb-0 text-warning-emphasis">{{ $summaryCounts['pending_verification'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #198754 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.verification_status_verified') }}</div>
                <div class="h3 fw-semibold mb-0 text-success-emphasis">{{ $summaryCounts['verified'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid #dc3545 !important;">
            <div class="card-body">
                <div class="small text-muted text-uppercase">{{ __('ui.request_status_rejected') }}</div>
                <div class="h3 fw-semibold mb-0 text-danger-emphasis">{{ $summaryCounts['rejected'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 p-lg-4">
        <form action="{{ route('admin.sell.requests.index', ['locale' => app()->getLocale()]) }}" method="GET">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-xl-3">
                    <label for="search" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_filter_search') }}</label>
                    <input type="text" name="search" id="search" class="form-control form-control-sm"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="{{ __('ui.request_search_placeholder') }}">
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="status" class="form-label small fw-medium mb-1">{{ __('ui.status') }}</label>
                    <select name="status" id="status" class="form-select form-select-sm">
                        <option value="">{{ __('ui.admin_visit_all_statuses') }}</option>
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected(($filters['status'] ?? '') === $statusOption->value)>
                                {{ __('ui.request_status_'.$statusOption->value) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="verification_status" class="form-label small fw-medium mb-1">{{ __('ui.request_verification') }}</label>
                    <select name="verification_status" id="verification_status" class="form-select form-select-sm">
                        <option value="">{{ __('ui.request_all_verification_statuses') }}</option>
                        @foreach ($verificationStatuses as $verificationOption)
                            <option value="{{ $verificationOption->value }}" @selected(($filters['verification_status'] ?? '') === $verificationOption->value)>
                                {{ __('ui.verification_status_'.$verificationOption->value) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 col-xl-2">
                    <label for="assigned_staff_id" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_assigned_staff') }}</label>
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

                <div class="col-6 col-md-4 col-xl-1">
                    <label for="date_from" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_date_from') }}</label>
                    <input type="date" name="date_from" id="date_from" class="form-control form-control-sm" value="{{ $filters['date_from'] ?? '' }}">
                </div>

                <div class="col-6 col-md-4 col-xl-1">
                    <label for="date_to" class="form-label small fw-medium mb-1">{{ __('ui.admin_visit_date_to') }}</label>
                    <input type="date" name="date_to" id="date_to" class="form-control form-control-sm" value="{{ $filters['date_to'] ?? '' }}">
                </div>

                <div class="col-12 col-xl-1 d-flex justify-content-xl-end">
                    <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background-color: #123C32;">
                        {{ __('ui.admin_visit_apply_filters') }}
                    </button>
                </div>
            </div>
            <div class="mt-2 text-end">
                <a href="{{ route('admin.sell.requests.index', ['locale' => app()->getLocale()]) }}" class="small text-muted text-decoration-none">
                    {{ __('ui.admin_visit_reset_filters') }}
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.sell_requests') }}</h2>
        <span class="badge rounded-pill" style="background-color: #123C32; color: #F7F7F2;">{{ $sellRequests->total() }}</span>
    </div>

    <div class="card-body p-0">
        @if ($sellRequests->isEmpty())
            <div class="p-5 text-center">
                <p class="h6 fw-semibold mb-2" style="color: #123C32;">{{ __('ui.request_no_results') }}</p>
                <p class="text-muted small mb-0">{{ __('ui.admin_visit_no_results_help') }}</p>
            </div>
        @else
            <div class="d-none d-lg-block table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">#</th>
                            <th scope="col">{{ __('ui.request_owner_name') }}</th>
                            <th scope="col">{{ __('ui.request_location') }}</th>
                            <th scope="col">{{ __('ui.request_expected_price') }}</th>
                            <th scope="col">{{ __('ui.request_verification') }}</th>
                            <th scope="col">{{ __('ui.admin_visit_assigned_staff') }}</th>
                            <th scope="col">{{ __('ui.status') }}</th>
                            <th scope="col" class="text-end pe-4">{{ __('ui.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sellRequests as $req)
                            <tr>
                                <td class="ps-4 small text-muted">#{{ $req->id }}</td>
                                <td>
                                    <div class="fw-medium">{{ $req->owner_name }}</div>
                                    <div class="small text-muted">{{ $req->contact_phone }}</div>
                                </td>
                                <td class="small">{{ $req->city?->name ?? '—' }}</td>
                                <td class="small text-nowrap">{{ $req->currency }} {{ number_format((float) $req->expected_price, 0) }}</td>
                                <td>
                                    <span class="badge {{ $verificationBadgeClass($req->verification_status) }}">
                                        {{ __('ui.verification_status_'.$req->verification_status->value) }}
                                    </span>
                                </td>
                                <td class="small">
                                    @if ($req->assignedStaff)
                                        {{ $req->assignedStaff->name }}
                                    @else
                                        <span class="text-muted">{{ __('ui.admin_visit_unassigned') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $statusBadgeClass($req->status) }}">
                                        {{ __('ui.request_status_'.$req->status->value) }}
                                    </span>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a href="{{ route('admin.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $req->id]) }}"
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
                @foreach ($sellRequests as $req)
                    <div class="list-group-item p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-semibold">{{ $req->owner_name }}</div>
                                <div class="small text-muted">#{{ $req->id }} · {{ $req->city?->name ?? '—' }}</div>
                            </div>
                            <span class="badge {{ $statusBadgeClass($req->status) }}">
                                {{ __('ui.request_status_'.$req->status->value) }}
                            </span>
                        </div>
                        <div class="small mb-2">
                            <span class="badge {{ $verificationBadgeClass($req->verification_status) }}">
                                {{ __('ui.verification_status_'.$req->verification_status->value) }}
                            </span>
                            · {{ $req->assignedStaff?->name ?? __('ui.admin_visit_unassigned') }}
                        </div>
                        <a href="{{ route('admin.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $req->id]) }}"
                           class="btn btn-sm btn-outline-secondary w-100">
                            {{ __('ui.view_details') }}
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if ($sellRequests->hasPages())
        <div class="card-footer bg-white border-top py-3">
            {{ $sellRequests->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
