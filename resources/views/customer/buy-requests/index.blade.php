@extends('customer.layouts.app')

@section('title', __('ui.buy_requests'))

@section('content')
@php
    $statusBadgeClass = fn (\App\Enums\RequestStatus $status): string => match ($status) {
        \App\Enums\RequestStatus::New => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        \App\Enums\RequestStatus::Reviewing => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        \App\Enums\RequestStatus::Matched => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        \App\Enums\RequestStatus::Closed => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        \App\Enums\RequestStatus::Rejected => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
    };
@endphp

<div class="container">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h2 fw-semibold mb-1" style="color: #123C32;">{{ __('ui.buy_requests') }}</h1>
            <p class="text-muted mb-0">{{ __('ui.buy_requests_subtitle') }}</p>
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
                    <h2 class="h5 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.submit_buy_request') }}</h2>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('customer.buy.request.store', ['locale' => app()->getLocale()]) }}" method="POST" novalidate>
                        @csrf

                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label for="property_category_id" class="form-label small fw-medium">{{ __('ui.property_category') }}</label>
                                <select name="property_category_id" id="property_category_id" class="form-select @error('property_category_id') is-invalid @enderror">
                                    <option value="">{{ __('ui.any_category') }}</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) old('property_category_id') === (string) $category->id)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="preferred_province_id" class="form-label small fw-medium">{{ __('ui.province') }}</label>
                                <select name="preferred_province_id" id="preferred_province_id" class="form-select @error('preferred_province_id') is-invalid @enderror">
                                    <option value="">{{ __('ui.any_province') }}</option>
                                    @foreach ($provinces as $province)
                                        <option value="{{ $province->id }}" @selected((string) old('preferred_province_id') === (string) $province->id)>
                                            {{ $province->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="preferred_district_id" class="form-label small fw-medium">{{ __('ui.district') }}</label>
                                <select name="preferred_district_id" id="preferred_district_id" class="form-select @error('preferred_district_id') is-invalid @enderror">
                                    <option value="">{{ __('ui.any_district') }}</option>
                                    @foreach ($districts as $district)
                                        <option value="{{ $district->id }}"
                                                data-province-id="{{ $district->province_id }}"
                                                @selected((string) old('preferred_district_id') === (string) $district->id)>
                                            {{ $district->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="preferred_city_id" class="form-label small fw-medium">{{ __('ui.city') }}</label>
                                <select name="preferred_city_id" id="preferred_city_id" class="form-select @error('preferred_city_id') is-invalid @enderror">
                                    <option value="">{{ __('ui.any_city') }}</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city->id }}"
                                                data-district-id="{{ $city->district_id }}"
                                                @selected((string) old('preferred_city_id') === (string) $city->id)>
                                            {{ $city->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-6">
                                <label for="budget_min" class="form-label small fw-medium">{{ __('ui.request_budget_min') }}</label>
                                <input type="number" step="0.01" min="0" name="budget_min" id="budget_min"
                                       class="form-control @error('budget_min') is-invalid @enderror"
                                       value="{{ old('budget_min') }}">
                            </div>

                            <div class="col-6">
                                <label for="budget_max" class="form-label small fw-medium">{{ __('ui.request_budget_max') }}</label>
                                <input type="number" step="0.01" min="0" name="budget_max" id="budget_max"
                                       class="form-control @error('budget_max') is-invalid @enderror"
                                       value="{{ old('budget_max') }}">
                            </div>

                            <div class="col-12 col-sm-4">
                                <label for="currency" class="form-label small fw-medium">{{ __('ui.request_currency') }} <span class="text-danger">*</span></label>
                                <select name="currency" id="currency" class="form-select @error('currency') is-invalid @enderror" required>
                                    @foreach ($currencies as $currencyOption)
                                        <option value="{{ $currencyOption }}" @selected(old('currency', 'LKR') === $currencyOption)>
                                            {{ $currencyOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-6 col-sm-4">
                                <label for="land_size_min" class="form-label small fw-medium">{{ __('ui.request_land_size_min') }}</label>
                                <input type="number" step="0.01" min="0.01" name="land_size_min" id="land_size_min"
                                       class="form-control @error('land_size_min') is-invalid @enderror"
                                       value="{{ old('land_size_min') }}">
                            </div>

                            <div class="col-6 col-sm-4">
                                <label for="land_size_max" class="form-label small fw-medium">{{ __('ui.request_land_size_max') }}</label>
                                <input type="number" step="0.01" min="0.01" name="land_size_max" id="land_size_max"
                                       class="form-control @error('land_size_max') is-invalid @enderror"
                                       value="{{ old('land_size_max') }}">
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="measurement_unit" class="form-label small fw-medium">{{ __('ui.request_measurement_unit') }}</label>
                                <select name="measurement_unit" id="measurement_unit" class="form-select @error('measurement_unit') is-invalid @enderror">
                                    <option value="">{{ __('ui.request_select_unit') }}</option>
                                    @foreach ($measurementUnits as $unit)
                                        <option value="{{ $unit->value }}" @selected(old('measurement_unit') === $unit->value)>
                                            {{ __('ui.unit_'.$unit->value) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="purpose" class="form-label small fw-medium">{{ __('ui.request_purpose') }}</label>
                                <input type="text" maxlength="120" name="purpose" id="purpose"
                                       class="form-control @error('purpose') is-invalid @enderror"
                                       value="{{ old('purpose') }}"
                                       placeholder="{{ __('ui.request_purpose_placeholder') }}">
                            </div>

                            <div class="col-12">
                                <label for="additional_requirements" class="form-label small fw-medium">{{ __('ui.request_additional_requirements') }}</label>
                                <textarea name="additional_requirements" id="additional_requirements" rows="3" maxlength="2000"
                                          class="form-control @error('additional_requirements') is-invalid @enderror"
                                          placeholder="{{ __('ui.request_additional_requirements_placeholder') }}">{{ old('additional_requirements') }}</textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn text-white w-100 fw-semibold" style="background-color: #123C32;">
                            {{ __('ui.submit_buy_request') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.buy_request_history') }}</h2>
                    <span class="badge rounded-pill" style="background-color: #123C32; color: #F7F7F2;">
                        {{ $buyRequests->total() }}
                    </span>
                </div>

                <div class="card-body p-0">
                    @if ($buyRequests->isEmpty())
                        <div class="p-5 text-center">
                            <p class="h6 fw-semibold mb-2" style="color: #123C32;">{{ __('ui.no_buy_requests_yet') }}</p>
                            <p class="text-muted small mb-0">{{ __('ui.no_buy_requests_description') }}</p>
                        </div>
                    @else
                        <div class="d-none d-md-block table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="ps-4">#</th>
                                        <th scope="col">{{ __('ui.request_location') }}</th>
                                        <th scope="col">{{ __('ui.request_budget') }}</th>
                                        <th scope="col">{{ __('ui.status') }}</th>
                                        <th scope="col" class="text-end pe-4">{{ __('ui.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($buyRequests as $req)
                                        <tr>
                                            <td class="ps-4 small text-muted">#{{ $req->id }}</td>
                                            <td>
                                                <div class="fw-medium">{{ $req->propertyCategory?->name ?? __('ui.any_category') }}</div>
                                                <div class="small text-muted">
                                                    {{ collect([$req->preferredCity?->name, $req->preferredDistrict?->name, $req->preferredProvince?->name])->filter()->implode(', ') ?: __('ui.any_province') }}
                                                </div>
                                            </td>
                                            <td class="small text-nowrap">
                                                @if ($req->budget_min !== null || $req->budget_max !== null)
                                                    {{ $req->currency }}
                                                    {{ $req->budget_min !== null ? number_format((float) $req->budget_min, 0) : '0' }}
                                                    –
                                                    {{ $req->budget_max !== null ? number_format((float) $req->budget_max, 0) : '∞' }}
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge {{ $statusBadgeClass($req->status) }}">
                                                    {{ __('ui.request_status_'.$req->status->value) }}
                                                </span>
                                            </td>
                                            <td class="text-end pe-4 text-nowrap">
                                                <a href="{{ route('customer.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $req->id]) }}"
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
                            @foreach ($buyRequests as $req)
                                <div class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <div class="fw-semibold">{{ $req->propertyCategory?->name ?? __('ui.any_category') }}</div>
                                        <span class="badge {{ $statusBadgeClass($req->status) }}">
                                            {{ __('ui.request_status_'.$req->status->value) }}
                                        </span>
                                    </div>
                                    <div class="small text-muted mb-2">
                                        #{{ $req->id }} ·
                                        {{ collect([$req->preferredCity?->name, $req->preferredDistrict?->name, $req->preferredProvince?->name])->filter()->implode(', ') ?: __('ui.any_province') }}
                                    </div>
                                    <a href="{{ route('customer.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $req->id]) }}"
                                       class="btn btn-sm btn-outline-secondary w-100">
                                        {{ __('ui.view_details') }}
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($buyRequests->hasPages())
                    <div class="card-footer bg-white border-top py-3">
                        {{ $buyRequests->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const provinceSelect = document.getElementById('preferred_province_id');
    const districtSelect = document.getElementById('preferred_district_id');
    const citySelect = document.getElementById('preferred_city_id');
    if (!provinceSelect || !districtSelect || !citySelect) return;

    function filterDistricts() {
        const provinceId = provinceSelect.value;
        Array.from(districtSelect.options).forEach(opt => {
            if (!opt.value) return;
            const match = !provinceId || opt.dataset.provinceId === provinceId;
            opt.hidden = !match;
            if (!match && opt.selected) opt.selected = false;
        });
        filterCities();
    }

    function filterCities() {
        const districtId = districtSelect.value;
        const allowedDistrictIds = new Set(
            Array.from(districtSelect.options).filter(o => o.value && !o.hidden).map(o => o.value)
        );
        Array.from(citySelect.options).forEach(opt => {
            if (!opt.value) return;
            const match = districtId
                ? opt.dataset.districtId === districtId
                : allowedDistrictIds.has(opt.dataset.districtId);
            opt.hidden = !match;
            if (!match && opt.selected) opt.selected = false;
        });
    }

    provinceSelect.addEventListener('change', filterDistricts);
    districtSelect.addEventListener('change', filterCities);
    filterDistricts();
});
</script>
@endsection
