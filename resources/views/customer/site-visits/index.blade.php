@extends('customer.layouts.app')

@section('title', __('ui.site_visits'))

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

<div class="container">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h2 fw-semibold mb-2" style="color: #123C32;">{{ __('ui.site_visits') }}</h1>
            <p class="text-muted mb-0">{{ __('ui.visit_subtitle') }}</p>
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

    <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm" style="border-top: 3px solid #D4B477 !important;">
                <div class="card-header bg-white border-bottom py-3">
                    <h2 class="h5 mb-1 fw-semibold" style="color: #123C32;">{{ __('ui.add_site_visit_request') }}</h2>
                    <p class="small text-muted mb-0">{{ __('ui.visit_form_help') }}</p>
                </div>
                <div class="card-body p-4">
                    @if ($properties->isEmpty())
                        <div class="alert alert-secondary mb-0">
                            {{ __('ui.no_eligible_properties') }}
                        </div>
                    @else
                        <form action="{{ route('customer.site.visit.store', ['locale' => app()->getLocale()]) }}" method="POST" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="property_id" class="form-label fw-medium">
                                    {{ __('ui.property') }} <span class="text-danger">*</span>
                                </label>
                                <select name="property_id"
                                        id="property_id"
                                        class="form-select @error('property_id') is-invalid @enderror"
                                        required>
                                    <option value="">{{ __('ui.select_property') }}</option>
                                    @foreach ($properties as $property)
                                        @php
                                            $unitLabel = $property->measurement_unit
                                                ? __('ui.unit_'.$property->measurement_unit->value)
                                                : '';
                                            $isSelected = (string) old('property_id', $selectedPropertyId) === (string) $property->id;
                                        @endphp
                                        <option value="{{ $property->id }}" @selected($isSelected)>
                                            {{ $property->title }}
                                            ({{ $property->reference_number }})
                                            @if ($property->city)
                                                — {{ $property->city->name }}
                                            @endif
                                            @if ($property->land_size !== null)
                                                · {{ rtrim(rtrim((string) $property->land_size, '0'), '.') }} {{ $unitLabel }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('property_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-12 col-sm-6">
                                    <label for="preferred_date" class="form-label fw-medium">
                                        {{ __('ui.preferred_date') }} <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="preferred_date"
                                           id="preferred_date"
                                           class="form-control @error('preferred_date') is-invalid @enderror"
                                           min="{{ now(config('app.timezone'))->format('Y-m-d') }}"
                                           value="{{ old('preferred_date') }}"
                                           required>
                                    @error('preferred_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 col-sm-6">
                                    <label for="preferred_time" class="form-label fw-medium">
                                        {{ __('ui.preferred_time') }} <span class="text-danger">*</span>
                                    </label>
                                    <input type="time"
                                           name="preferred_time"
                                           id="preferred_time"
                                           class="form-control @error('preferred_time') is-invalid @enderror"
                                           value="{{ old('preferred_time') }}"
                                           required>
                                    @error('preferred_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            @if ($customerInquiries->isNotEmpty())
                                <div class="mb-3">
                                    <label for="inquiry_id" class="form-label fw-medium">{{ __('ui.related_inquiry') }}</label>
                                    <select name="inquiry_id"
                                            id="inquiry_id"
                                            class="form-select @error('inquiry_id') is-invalid @enderror">
                                        <option value="">{{ __('ui.no_related_inquiry') }}</option>
                                        @foreach ($customerInquiries as $inquiry)
                                            <option value="{{ $inquiry->id }}" @selected((string) old('inquiry_id') === (string) $inquiry->id)>
                                                {{ __('ui.inquiry_option_label', [
                                                    'id' => $inquiry->id,
                                                    'property' => $inquiry->property?->title ?? __('ui.property'),
                                                ]) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('inquiry_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endif

                            <div class="mb-4">
                                <label for="notes" class="form-label fw-medium">{{ __('ui.notes') }}</label>
                                <textarea name="notes"
                                          id="notes"
                                          rows="3"
                                          maxlength="500"
                                          class="form-control @error('notes') is-invalid @enderror"
                                          placeholder="{{ __('ui.optional_notes') }}">{{ old('notes') }}</textarea>
                                <div class="form-text">{{ __('ui.notes_limit_help') }}</div>
                                @error('notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn w-100 fw-semibold text-white" style="background-color: #123C32;">
                                {{ __('ui.submit_request') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.visit_history') }}</h2>
                    <span class="badge rounded-pill" style="background-color: #123C32; color: #F7F7F2;">
                        {{ $siteVisits->total() }}
                    </span>
                </div>

                <div class="card-body p-0">
                    @if ($siteVisits->isEmpty())
                        <div class="p-5 text-center">
                            <p class="h6 fw-semibold mb-2" style="color: #123C32;">{{ __('ui.no_visits_yet') }}</p>
                            <p class="text-muted small mb-0">{{ __('ui.no_visits_description') }}</p>
                        </div>
                    @else
                        <div class="d-none d-md-block table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="ps-4">{{ __('ui.property') }}</th>
                                        <th scope="col">{{ __('ui.requested_date') }}</th>
                                        <th scope="col">{{ __('ui.status') }}</th>
                                        <th scope="col" class="text-end pe-4">{{ __('ui.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($siteVisits as $siteVisit)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-medium">{{ $siteVisit->property?->title ?? __('ui.property') }}</div>
                                                <div class="small text-muted">
                                                    {{ $siteVisit->property?->reference_number }}
                                                    @if ($siteVisit->property?->city)
                                                        · {{ $siteVisit->property->city->name }}
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-nowrap small">
                                                {{ $siteVisit->requested_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                                            </td>
                                            <td>
                                                <span class="badge {{ $statusBadgeClass($siteVisit->status) }}">
                                                    {{ __('ui.visit_status_'.$siteVisit->status->value) }}
                                                </span>
                                            </td>
                                            <td class="text-end pe-4 text-nowrap">
                                                <div class="d-inline-flex gap-2 align-items-center">
                                                    <a href="{{ route('customer.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id]) }}"
                                                       class="btn btn-sm btn-outline-secondary">
                                                        {{ __('ui.view_details') }}
                                                    </a>

                                                    @if ($siteVisit->status === \App\Enums\SiteVisitStatus::Requested)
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
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="d-md-none list-group list-group-flush">
                            @foreach ($siteVisits as $siteVisit)
                                <div class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <div class="fw-semibold">{{ $siteVisit->property?->title ?? __('ui.property') }}</div>
                                            <div class="small text-muted">
                                                {{ $siteVisit->property?->reference_number }}
                                                @if ($siteVisit->property?->city)
                                                    · {{ $siteVisit->property->city->name }}
                                                @endif
                                            </div>
                                        </div>
                                        <span class="badge {{ $statusBadgeClass($siteVisit->status) }}">
                                            {{ __('ui.visit_status_'.$siteVisit->status->value) }}
                                        </span>
                                    </div>

                                    <div class="small text-muted mb-3">
                                        {{ __('ui.requested_date') }}:
                                        <strong class="text-body">
                                            {{ $siteVisit->requested_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
                                        </strong>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="{{ route('customer.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id]) }}"
                                           class="btn btn-sm btn-outline-secondary flex-fill">
                                            {{ __('ui.view_details') }}
                                        </a>

                                        @if ($siteVisit->status === \App\Enums\SiteVisitStatus::Requested)
                                            <form action="{{ route('customer.site.visit.cancel', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id]) }}"
                                                  method="POST"
                                                  class="flex-fill m-0"
                                                  onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('ui.confirm_cancel_visit')) }});">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                                                    {{ __('ui.cancel_request') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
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
        </div>
    </div>
</div>
@endsection
