@extends('customer.layouts.app')

@section('title', __('ui.payments'))

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h2 fw-semibold mb-1" style="color: #123C32;">{{ __('ui.payments') }}</h1>
            <p class="text-muted mb-0">{{ __('ui.payments_subtitle') }}</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('ui.close') }}"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger border-0 border-start border-4 border-danger shadow-sm mb-4" role="alert">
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
                    <h2 class="h5 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.submit_payment') }}</h2>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('customer.payments.store', ['locale' => app()->getLocale()]) }}" method="POST" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="property_id" class="form-label small fw-medium">{{ __('ui.payment_property') }}</label>
                            <select name="property_id" id="property_id" class="form-select @error('property_id') is-invalid @enderror">
                                <option value="">{{ __('ui.any_property') }}</option>
                                @foreach ($properties as $property)
                                    <option value="{{ $property->id }}" @selected((string) old('property_id') === (string) $property->id)>
                                        {{ $property->reference_number }} - {{ $property->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="amount" class="form-label small fw-medium">{{ __('ui.payment_amount') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" id="amount" required
                                   class="form-control @error('amount') is-invalid @enderror"
                                   value="{{ old('amount') }}">
                        </div>

                        <div class="mb-3">
                            <label for="currency" class="form-label small fw-medium">{{ __('ui.payment_currency') }} <span class="text-danger">*</span></label>
                            <select name="currency" id="currency" class="form-select @error('currency') is-invalid @enderror" required>
                                @foreach ($currencies as $currencyOption)
                                    <option value="{{ $currencyOption }}" @selected(old('currency', 'LKR') === $currencyOption)>{{ $currencyOption }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="reference_number" class="form-label small fw-medium">{{ __('ui.payment_reference') }}</label>
                            <input type="text" maxlength="64" name="reference_number" id="reference_number"
                                   class="form-control @error('reference_number') is-invalid @enderror"
                                   value="{{ old('reference_number') }}">
                        </div>

                        <div class="mb-3">
                            <label for="paid_at" class="form-label small fw-medium">{{ __('ui.payment_date') }}</label>
                            <input type="date" name="paid_at" id="paid_at"
                                   class="form-control @error('paid_at') is-invalid @enderror"
                                   value="{{ old('paid_at') }}">
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label small fw-medium">{{ __('ui.payment_notes') }}</label>
                            <textarea name="notes" id="notes" rows="3" maxlength="1000"
                                      class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" class="btn text-white w-100 fw-semibold" style="background-color: #123C32;">
                            {{ __('ui.submit_payment') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.payment_history') }}</h2>
                    <span class="badge rounded-pill" style="background-color: #123C32; color: #F7F7F2;">
                        {{ $payments->total() }}
                    </span>
                </div>
                <div class="card-body p-0">
                    @if ($payments->isEmpty())
                        <div class="p-5 text-center">
                            <p class="h6 fw-semibold mb-2" style="color: #123C32;">{{ __('ui.no_payments_yet') }}</p>
                            <p class="text-muted small mb-0">{{ __('ui.no_payments_description') }}</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">#</th>
                                        <th>{{ __('ui.payment_reference') }}</th>
                                        <th>{{ __('ui.payment_amount') }}</th>
                                        <th>{{ __('ui.status') }}</th>
                                        <th class="text-end pe-4">{{ __('ui.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($payments as $payment)
                                        <tr>
                                            <td class="ps-4 small text-muted">#{{ $payment->id }}</td>
                                            <td>{{ $payment->reference_number }}</td>
                                            <td class="small text-nowrap">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">
                                                    {{ __('ui.payment_status_'.$payment->status->value) }}
                                                </span>
                                            </td>
                                            <td class="text-end pe-4 text-nowrap">
                                                <a href="{{ route('customer.payments.show', ['locale' => app()->getLocale(), 'payment' => $payment->id]) }}"
                                                   class="btn btn-sm btn-outline-secondary">
                                                    {{ __('ui.view_details') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                @if ($payments->hasPages())
                    <div class="card-footer bg-white border-top py-3">
                        {{ $payments->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
