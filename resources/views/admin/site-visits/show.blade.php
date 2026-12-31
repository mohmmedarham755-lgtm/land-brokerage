@extends('admin.layouts.app')

@section('title', __('ui.site_visit_details').' #'.$siteVisit->id)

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
    $scheduledDate = $siteVisit->requested_at?->timezone(config('app.timezone'))->format('Y-m-d') ?? '';
    $scheduledTime = $siteVisit->requested_at?->timezone(config('app.timezone'))->format('H:i') ?? '';
@endphp

<div class="mb-3">
    <a href="{{ route('admin.site.visits.index', ['locale' => app()->getLocale()]) }}" class="btn btn-sm btn-outline-secondary">
        &larr; {{ __('ui.admin_visit_back_to_list') }}
    </a>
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

<div class="row g-4 align-items-start">
    <div class="col-12 col-xl-7">
        <div class="card border-0 shadow-sm" style="border-top: 3px solid #D4B477 !important;">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
                <div>
                    <h1 class="h4 mb-1 fw-semibold" style="color: #123C32;">
                        {{ __('ui.site_visit_details') }} #{{ $siteVisit->id }}
                    </h1>
                    <div class="small text-muted">
                        {{ __('ui.submitted_at') }}:
                        {{ $siteVisit->created_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                        ·
                        {{ __('ui.admin_visit_updated_at') }}:
                        {{ $siteVisit->updated_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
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
                        <div class="fw-semibold">{{ $siteVisit->property?->title ?? '—' }}</div>
                        <div class="small text-muted">{{ __('ui.reference_number') }}: {{ $siteVisit->property?->reference_number }}</div>
                        @if ($siteVisit->property?->address)
                            <div class="small text-muted">{{ $siteVisit->property->address }}</div>
                        @endif
                        @if ($siteVisit->property?->city)
                            <div class="small text-muted">
                                {{ $siteVisit->property->city->name }}
                                @if ($siteVisit->property->city->district)
                                    , {{ $siteVisit->property->city->district->name }}
                                @endif
                            </div>
                        @endif
                        @if ($siteVisit->property?->land_size !== null)
                            <div class="small mt-1">
                                {{ __('ui.land_size') }}:
                                {{ rtrim(rtrim((string) $siteVisit->property->land_size, '0'), '.') }} {{ $unitLabel }}
                            </div>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.admin_visit_customer') }}</div>
                        <div class="fw-semibold">{{ $siteVisit->customerProfile?->user?->name ?? '—' }}</div>
                        @if ($siteVisit->customerProfile?->user?->email)
                            <div class="small text-muted">
                                {{ __('ui.admin_visit_email') }}: {{ $siteVisit->customerProfile->user->email }}
                            </div>
                        @endif
                        @if ($siteVisit->customerProfile?->phone)
                            <div class="small text-muted">
                                {{ __('ui.admin_visit_phone') }}: {{ $siteVisit->customerProfile->phone }}
                            </div>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.requested_date') }}</div>
                        <div class="fw-semibold fs-6">
                            {{ $siteVisit->requested_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.admin_visit_assigned_staff') }}</div>
                        <div class="fw-semibold">
                            @if ($siteVisit->assignedStaff)
                                {{ $siteVisit->assignedStaff->name }}
                                <div class="small fw-normal text-muted">{{ $siteVisit->assignedStaff->email }}</div>
                            @else
                                <span class="text-muted fw-normal">{{ __('ui.admin_visit_unassigned') }}</span>
                            @endif
                        </div>
                    </div>

                    @if ($siteVisit->inquiry)
                        <div class="col-12">
                            <div class="text-muted small text-uppercase mb-1">{{ __('ui.admin_visit_inquiry_details') }}</div>
                            <div class="p-3 rounded border" style="background-color: #F7F7F2;">
                                <div class="small fw-semibold mb-1">#{{ $siteVisit->inquiry->id }} · {{ $siteVisit->inquiry->status?->value ?? '' }}</div>
                                @if ($siteVisit->inquiry->message)
                                    <div class="small text-muted" style="white-space: pre-wrap;">{{ $siteVisit->inquiry->message }}</div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="col-12">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.notes') }}</div>
                        <div class="p-3 rounded" style="background-color: #F7F7F2;">
                            @if ($siteVisit->notes)
                                <p class="mb-0 small" style="white-space: pre-wrap;">{{ $siteVisit->notes }}</p>
                            @else
                                <p class="mb-0 small text-muted">{{ __('ui.no_notes_provided') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        @if ($siteVisit->status->isTerminal())
            <div class="alert alert-secondary border-0 shadow-sm mb-0">
                {{ __('ui.admin_visit_terminal_notice') }}
            </div>
        @else
            @if ($siteVisit->status === \App\Enums\SiteVisitStatus::Requested)
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white border-bottom py-2">
                        <h2 class="h6 mb-0 fw-semibold text-success-emphasis">{{ __('ui.admin_visit_approve_action') }}</h2>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.site.visit.approve', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id]) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label for="approve_staff_id" class="form-label small fw-medium">{{ __('ui.admin_visit_assigned_staff') }}</label>
                                <select name="assigned_staff_id" id="approve_staff_id" class="form-select form-select-sm">
                                    <option value="">{{ __('ui.admin_visit_leave_unassigned') }}</option>
                                    @foreach ($staffMembers as $staffMember)
                                        <option value="{{ $staffMember->id }}" @selected((int) $siteVisit->assigned_staff_id === (int) $staffMember->id)>
                                            {{ $staffMember->name }} ({{ $staffMember->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="approve_notes" class="form-label small fw-medium">{{ __('ui.admin_visit_optional_note_label') }}</label>
                                <textarea name="notes" id="approve_notes" rows="2" maxlength="500" class="form-control form-control-sm"></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">
                                {{ __('ui.admin_visit_approve_action') }}
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white border-bottom py-2">
                        <h2 class="h6 mb-0 fw-semibold text-danger-emphasis">{{ __('ui.admin_visit_reject_action') }}</h2>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.site.visit.reject', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id]) }}"
                              method="POST"
                              onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('ui.admin_visit_confirm_reject')) }});">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label for="reject_reason" class="form-label small fw-medium">
                                    {{ __('ui.admin_visit_reason_label') }} <span class="text-danger">*</span>
                                </label>
                                <textarea name="reason"
                                          id="reject_reason"
                                          rows="2"
                                          maxlength="500"
                                          class="form-control form-control-sm"
                                          placeholder="{{ __('ui.admin_visit_reason_placeholder') }}"
                                          required></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-danger w-100 fw-semibold">
                                {{ __('ui.admin_visit_reject_action') }}
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-bottom py-2">
                    <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.admin_visit_reschedule_action') }}</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.site.visit.reschedule', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id]) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="scheduled_date" class="form-label small fw-medium">{{ __('ui.admin_visit_scheduled_date') }}</label>
                                <input type="date"
                                       name="scheduled_date"
                                       id="scheduled_date"
                                       class="form-control form-control-sm"
                                       min="{{ now(config('app.timezone'))->format('Y-m-d') }}"
                                       value="{{ old('scheduled_date', $scheduledDate) }}"
                                       required>
                            </div>
                            <div class="col-6">
                                <label for="scheduled_time" class="form-label small fw-medium">{{ __('ui.admin_visit_scheduled_time') }}</label>
                                <input type="time"
                                       name="scheduled_time"
                                       id="scheduled_time"
                                       class="form-control form-control-sm"
                                       value="{{ old('scheduled_time', $scheduledTime) }}"
                                       required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="reschedule_reason" class="form-label small fw-medium">{{ __('ui.admin_visit_optional_note_label') }}</label>
                            <textarea name="reason" id="reschedule_reason" rows="2" maxlength="500" class="form-control form-control-sm"></textarea>
                        </div>
                        <button type="submit" class="btn btn-sm text-white w-100 fw-semibold" style="background-color: #123C32;">
                            {{ __('ui.admin_visit_reschedule_action') }}
                        </button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-bottom py-2">
                    <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.admin_visit_assign_staff_action') }}</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.site.visit.assign', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id]) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="assign_staff_id" class="form-label small fw-medium">{{ __('ui.admin_visit_assigned_staff') }}</label>
                            <select name="assigned_staff_id" id="assign_staff_id" class="form-select form-select-sm">
                                <option value="">{{ __('ui.admin_visit_leave_unassigned') }}</option>
                                @foreach ($staffMembers as $staffMember)
                                    <option value="{{ $staffMember->id }}" @selected((int) $siteVisit->assigned_staff_id === (int) $staffMember->id)>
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

            @if ($siteVisit->status === \App\Enums\SiteVisitStatus::Confirmed)
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white border-bottom py-2">
                        <h2 class="h6 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.admin_visit_update_status_action') }}</h2>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.site.visit.status', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id]) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label for="target_status" class="form-label small fw-medium">{{ __('ui.admin_visit_target_status') }}</label>
                                <select name="status" id="target_status" class="form-select form-select-sm" required>
                                    <option value="">{{ __('ui.admin_visit_select_status') }}</option>
                                    @foreach ($allowedTransitions as $transition)
                                        <option value="{{ $transition->value }}">
                                            {{ __('ui.visit_status_'.$transition->value) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="status_notes" class="form-label small fw-medium">{{ __('ui.admin_visit_optional_note_label') }}</label>
                                <textarea name="notes" id="status_notes" rows="2" maxlength="500" class="form-control form-control-sm"></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-primary w-100 fw-semibold">
                                {{ __('ui.admin_visit_update_status_action') }}
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-2">
                        <h2 class="h6 mb-0 fw-semibold text-danger-emphasis">{{ __('ui.admin_visit_cancel_action') }}</h2>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.site.visit.cancel', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id]) }}"
                              method="POST"
                              onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('ui.admin_visit_confirm_cancel')) }});">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label for="cancel_reason" class="form-label small fw-medium">
                                    {{ __('ui.admin_visit_reason_label') }} <span class="text-danger">*</span>
                                </label>
                                <textarea name="reason"
                                          id="cancel_reason"
                                          rows="2"
                                          maxlength="500"
                                          class="form-control form-control-sm"
                                          placeholder="{{ __('ui.admin_visit_reason_placeholder') }}"
                                          required></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-danger w-100 fw-semibold">
                                {{ __('ui.admin_visit_cancel_action') }}
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
