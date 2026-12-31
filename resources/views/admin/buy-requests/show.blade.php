@extends('admin.layouts.app')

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

<div class="mb-3">
    <a href="{{ route('admin.buy.requests.index', ['locale' => app()->getLocale()]) }}" class="btn btn-sm btn-outline-secondary">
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

<div class="row g-4 align-items-start">
    <div class="col-12 col-xl-7">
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
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.admin_visit_customer') }}</div>
                        <div class="fw-semibold">{{ $buyRequest->customerProfile?->user?->name ?? '—' }}</div>
                        @if ($buyRequest->customerProfile?->user?->email)
                            <div class="small text-muted">{{ $buyRequest->customerProfile->user->email }}</div>
                        @endif
                        @if ($buyRequest->customerProfile?->phone)
                            <div class="small text-muted">{{ $buyRequest->customerProfile->phone }}</div>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.admin_visit_assigned_staff') }}</div>
                        <div class="fw-semibold">
                            @if ($buyRequest->assignedStaff)
                                {{ $buyRequest->assignedStaff->name }}
                                <div class="small fw-normal text-muted">{{ $buyRequest->assignedStaff->email }}</div>
                            @else
                                <span class="text-muted fw-normal">{{ __('ui.admin_visit_unassigned') }}</span>
                            @endif
                        </div>
                    </div>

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
                        <div class="col-12">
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

                    <div class="col-12">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_internal_notes') }}</div>
                        <div class="p-3 rounded border" style="background-color: #F7F7F2;">
                            @if ($buyRequest->internal_notes)
                                <p class="mb-0 small" style="white-space: pre-wrap;">{{ $buyRequest->internal_notes }}</p>
                            @else
                                <p class="mb-0 small text-muted">{{ __('ui.no_internal_notes_yet') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        @if ($buyRequest->status->isTerminal())
            <div class="alert alert-secondary border-0 shadow-sm mb-3 small">
                {{ __('ui.request_terminal_notice') }}
            </div>
        @else
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-bottom py-2">
                    <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.request_update_status_action') }}</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.buy.request.status', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id]) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="status" class="form-label small fw-medium">{{ __('ui.admin_visit_target_status') }}</label>
                            <select name="status" id="status" class="form-select form-select-sm" required>
                                <option value="">{{ __('ui.admin_visit_select_status') }}</option>
                                @foreach ($allowedTransitions as $transition)
                                    <option value="{{ $transition->value }}">{{ __('ui.request_status_'.$transition->value) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="status_note" class="form-label small fw-medium">{{ __('ui.request_optional_internal_note') }}</label>
                            <textarea name="note" id="status_note" rows="2" maxlength="500" class="form-control form-control-sm"></textarea>
                        </div>
                        <button type="submit" class="btn btn-sm text-white w-100 fw-semibold" style="background-color: #123C32;">
                            {{ __('ui.request_update_status_action') }}
                        </button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-bottom py-2">
                    <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.admin_visit_assign_staff_action') }}</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.buy.request.assign', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id]) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="assigned_staff_id" class="form-label small fw-medium">{{ __('ui.admin_visit_assigned_staff') }}</label>
                            <select name="assigned_staff_id" id="assigned_staff_id" class="form-select form-select-sm">
                                <option value="">{{ __('ui.admin_visit_leave_unassigned') }}</option>
                                @foreach ($staffMembers as $staffMember)
                                    <option value="{{ $staffMember->id }}" @selected((int) $buyRequest->assigned_staff_id === (int) $staffMember->id)>
                                        {{ $staffMember->name }} ({{ $staffMember->email }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-dark w-100 fw-semibold">
                            {{ __('ui.admin_visit_assign_staff_action') }}
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-2">
                <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.request_add_internal_note') }}</h2>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.buy.request.notes.store', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id]) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="internal_note" class="form-label small fw-medium">{{ __('ui.request_internal_notes') }} <span class="text-danger">*</span></label>
                        <textarea name="note" id="internal_note" rows="3" maxlength="500" class="form-control form-control-sm"
                                  placeholder="{{ __('ui.request_internal_note_placeholder') }}" required></textarea>
                        <div class="form-text">{{ __('ui.request_internal_note_help') }}</div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-secondary w-100 fw-semibold">
                        {{ __('ui.request_add_internal_note') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
