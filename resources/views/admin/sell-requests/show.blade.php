@extends('admin.layouts.app')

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

<div class="mb-3">
    <a href="{{ route('admin.sell.requests.index', ['locale' => app()->getLocale()]) }}" class="btn btn-sm btn-outline-secondary">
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
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.admin_visit_assigned_staff') }}</div>
                        <div class="fw-semibold">
                            @if ($sellRequest->assignedStaff)
                                {{ $sellRequest->assignedStaff->name }}
                                <div class="small fw-normal text-muted">{{ $sellRequest->assignedStaff->email }}</div>
                            @else
                                <span class="text-muted fw-normal">{{ __('ui.admin_visit_unassigned') }}</span>
                            @endif
                        </div>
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
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_verified_by') }}</div>
                        <div class="fw-semibold">
                            {{ $sellRequest->verifier?->name ?? '—' }}
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.land_size') }}</div>
                        <div class="fw-semibold">{{ rtrim(rtrim((string) $sellRequest->land_size, '0'), '.') }} {{ $unitLabel }}</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_expected_price') }}</div>
                        <div class="fw-semibold">{{ $sellRequest->currency }} {{ number_format((float) $sellRequest->expected_price, 2) }}</div>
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

                    <div class="col-12">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.request_internal_notes') }}</div>
                        <div class="p-3 rounded border" style="background-color: #F7F7F2;">
                            @if ($sellRequest->internal_notes)
                                <p class="mb-0 small" style="white-space: pre-wrap;">{{ $sellRequest->internal_notes }}</p>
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
        @if (! $sellRequest->verification_status->isTerminal())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-bottom py-2">
                    <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.request_verify_action') }}</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.sell.request.verify', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id]) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="verification_status" class="form-label small fw-medium">{{ __('ui.request_verification') }}</label>
                            <select name="verification_status" id="verification_status" class="form-select form-select-sm" required>
                                <option value="">{{ __('ui.request_select_verification') }}</option>
                                @foreach ($allowedVerificationTransitions as $vTransition)
                                    <option value="{{ $vTransition->value }}">{{ __('ui.verification_status_'.$vTransition->value) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="verify_note" class="form-label small fw-medium">{{ __('ui.request_optional_internal_note') }}</label>
                            <textarea name="note" id="verify_note" rows="2" maxlength="500" class="form-control form-control-sm"></textarea>
                        </div>
                        <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">
                            {{ __('ui.request_verify_action') }}
                        </button>
                    </form>
                </div>
            </div>
        @endif

        @if ($sellRequest->status->isTerminal())
            <div class="alert alert-secondary border-0 shadow-sm mb-3 small">
                {{ __('ui.request_terminal_notice') }}
            </div>
        @else
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-bottom py-2">
                    <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.request_update_status_action') }}</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.sell.request.status', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id]) }}" method="POST">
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
                    <form action="{{ route('admin.sell.request.assign', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id]) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="assigned_staff_id" class="form-label small fw-medium">{{ __('ui.admin_visit_assigned_staff') }}</label>
                            <select name="assigned_staff_id" id="assigned_staff_id" class="form-select form-select-sm">
                                <option value="">{{ __('ui.admin_visit_leave_unassigned') }}</option>
                                @foreach ($staffMembers as $staffMember)
                                    <option value="{{ $staffMember->id }}" @selected((int) $sellRequest->assigned_staff_id === (int) $staffMember->id)>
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
                <form action="{{ route('admin.sell.request.notes.store', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id]) }}" method="POST">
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
