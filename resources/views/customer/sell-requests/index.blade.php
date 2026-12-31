@extends('customer.layouts.app')

@section('title', __('ui.sell_requests'))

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

<div class="container">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h2 fw-semibold mb-1" style="color: #123C32;">{{ __('ui.sell_requests') }}</h1>
            <p class="text-muted mb-0">{{ __('ui.sell_requests_subtitle') }}</p>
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

    <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm" style="border-top: 3px solid #D4B477 !important;">
                <div class="card-header bg-white border-bottom py-3">
                    <h2 class="h5 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.submit_sell_request') }}</h2>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('customer.sell.request.store', ['locale' => app()->getLocale()]) }}" method="POST" novalidate>
                        @csrf

                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label for="owner_name" class="form-label small fw-medium">{{ __('ui.request_owner_name') }} <span class="text-danger">*</span></label>
                                <input type="text" maxlength="160" name="owner_name" id="owner_name"
                                       class="form-control @error('owner_name') is-invalid @enderror"
                                       value="{{ old('owner_name', auth()->user()?->name) }}" required>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="contact_phone" class="form-label small fw-medium">{{ __('ui.contact_phone') }} <span class="text-danger">*</span></label>
                                <input type="text" maxlength="32" name="contact_phone" id="contact_phone"
                                       class="form-control @error('contact_phone') is-invalid @enderror"
                                       value="{{ old('contact_phone', $profile->phone) }}" required>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="contact_email" class="form-label small fw-medium">{{ __('ui.contact_email') }}</label>
                                <input type="email" maxlength="254" name="contact_email" id="contact_email"
                                       class="form-control @error('contact_email') is-invalid @enderror"
                                       value="{{ old('contact_email', auth()->user()?->email) }}">
                            </div>

                            <div class="col-12">
                                <label for="city_id" class="form-label small fw-medium">{{ __('ui.city') }}</label>
                                <select name="city_id" id="city_id" class="form-select @error('city_id') is-invalid @enderror">
                                    <option value="">{{ __('ui.any_city') }}</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city->id }}" @selected((string) old('city_id') === (string) $city->id)>
                                            {{ $city->name }}@if ($city->district) ({{ $city->district->name }})@endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="property_address" class="form-label small fw-medium">{{ __('ui.address') }}</label>
                                <textarea name="property_address" id="property_address" rows="2" maxlength="1000"
                                          class="form-control @error('property_address') is-invalid @enderror">{{ old('property_address') }}</textarea>
                            </div>

                            <div class="col-6">
                                <label for="land_size" class="form-label small fw-medium">{{ __('ui.land_size') }} <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="land_size" id="land_size"
                                       class="form-control @error('land_size') is-invalid @enderror"
                                       value="{{ old('land_size') }}" required>
                            </div>

                            <div class="col-6">
                                <label for="measurement_unit" class="form-label small fw-medium">{{ __('ui.request_measurement_unit') }} <span class="text-danger">*</span></label>
                                <select name="measurement_unit" id="measurement_unit" class="form-select @error('measurement_unit') is-invalid @enderror" required>
                                    @foreach ($measurementUnits as $unit)
                                        <option value="{{ $unit->value }}" @selected(old('measurement_unit', 'perches') === $unit->value)>
                                            {{ __('ui.unit_'.$unit->value) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-8">
                                <label for="expected_price" class="form-label small fw-medium">{{ __('ui.request_expected_price') }} <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="expected_price" id="expected_price"
                                       class="form-control @error('expected_price') is-invalid @enderror"
                                       value="{{ old('expected_price') }}" required>
                            </div>

                            <div class="col-4">
                                <label for="currency" class="form-label small fw-medium">{{ __('ui.request_currency') }} <span class="text-danger">*</span></label>
                                <select name="currency" id="currency" class="form-select @error('currency') is-invalid @enderror" required>
                                    @foreach ($currencies as $currencyOption)
                                        <option value="{{ $currencyOption }}" @selected(old('currency', 'LKR') === $currencyOption)>
                                            {{ $currencyOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label small fw-medium">{{ __('ui.request_description') }}</label>
                                <textarea name="description" id="description" rows="3" maxlength="2000"
                                          class="form-control @error('description') is-invalid @enderror"
                                          placeholder="{{ __('ui.request_description_placeholder') }}">{{ old('description') }}</textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn text-white w-100 fw-semibold" style="background-color: #123C32;">
                            {{ __('ui.submit_sell_request') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.sell_request_history') }}</h2>
                    <span class="badge rounded-pill" style="background-color: #123C32; color: #F7F7F2;">
                        {{ $sellRequests->total() }}
                    </span>
                </div>

                <div class="card-body p-0">
                    @if ($sellRequests->isEmpty())
                        <div class="p-5 text-center">
                            <p class="h6 fw-semibold mb-2" style="color: #123C32;">{{ __('ui.no_sell_requests_yet') }}</p>
                            <p class="text-muted small mb-0">{{ __('ui.no_sell_requests_description') }}</p>
                        </div>
                    @else
                        <div class="d-none d-md-block table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="ps-4">#</th>
                                        <th scope="col">{{ __('ui.request_location') }}</th>
                                        <th scope="col">{{ __('ui.request_expected_price') }}</th>
                                        <th scope="col">{{ __('ui.request_verification') }}</th>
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
                                                <div class="small text-muted">{{ $req->city?->name ?? '—' }}</div>
                                            </td>
                                            <td class="small text-nowrap">
                                                {{ $req->currency }} {{ number_format((float) $req->expected_price, 0) }}
                                            </td>
                                            <td>
                                                <span class="badge {{ $verificationBadgeClass($req->verification_status) }}">
                                                    {{ __('ui.verification_status_'.$req->verification_status->value) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge {{ $statusBadgeClass($req->status) }}">
                                                    {{ __('ui.request_status_'.$req->status->value) }}
                                                </span>
                                            </td>
                                            <td class="text-end pe-4 text-nowrap">
                                                <a href="{{ route('customer.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $req->id]) }}"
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
                            @foreach ($sellRequests as $req)
                                <div class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <div class="fw-semibold">{{ $req->owner_name }}</div>
                                        <span class="badge {{ $statusBadgeClass($req->status) }}">
                                            {{ __('ui.request_status_'.$req->status->value) }}
                                        </span>
                                    </div>
                                    <div class="small text-muted mb-2">
                                        #{{ $req->id }} · {{ $req->city?->name ?? '—' }} · {{ $req->currency }} {{ number_format((float) $req->expected_price, 0) }}
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge {{ $verificationBadgeClass($req->verification_status) }}">
                                            {{ __('ui.verification_status_'.$req->verification_status->value) }}
                                        </span>
                                    </div>
                                    <a href="{{ route('customer.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $req->id]) }}"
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
        </div>
    </div>
</div>
@endsection
