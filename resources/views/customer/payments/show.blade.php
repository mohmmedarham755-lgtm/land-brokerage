@extends('customer.layouts.app')

@section('title', __('ui.payment_details').' #'.$payment->id)

@section('content')
<div class="container">
    <div class="mb-3">
        <a href="{{ route('customer.payments.index', ['locale' => app()->getLocale()]) }}" class="btn btn-sm btn-outline-secondary">
            &larr; {{ __('ui.back_to_payments') }}
        </a>
        <a href="{{ route('customer.payments.receipt', ['locale' => app()->getLocale(), 'payment' => $payment->id]) }}" class="btn btn-sm btn-outline-primary">
            {{ __('ui.download_receipt') }}
        </a>
    </div>

    <div class="card border-0 shadow-sm" style="border-top: 3px solid #D4B477 !important;">
        <div class="card-header bg-white border-bottom py-3">
            <h1 class="h4 mb-1 fw-semibold" style="color: #123C32;">{{ __('ui.payment_details') }} #{{ $payment->id }}</h1>
            <div class="small text-muted">
                {{ __('ui.submitted_at') }}: {{ $payment->created_at?->timezone(config('app.timezone'))->format('M d, Y · H:i') }}
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_reference') }}</div>
                    <div class="fw-semibold">{{ $payment->reference_number }}</div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.status') }}</div>
                    <div class="fw-semibold">{{ __('ui.payment_status_'.$payment->status->value) }}</div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_amount') }}</div>
                    <div class="fw-semibold">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_currency') }}</div>
                    <div class="fw-semibold">{{ $payment->currency }}</div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_property') }}</div>
                    <div class="fw-semibold">{{ $payment->property?->reference_number ?? '—' }} {{ $payment->property?->title }}</div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_date') }}</div>
                    <div class="fw-semibold">{{ $payment->paid_at?->format('M d, Y') ?? '—' }}</div>
                </div>
                <div class="col-12">
                    <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_notes') }}</div>
                    <div class="p-3 rounded" style="background-color: #F7F7F2;">
                        @if ($payment->notes)
                            <p class="mb-0 small" style="white-space: pre-wrap;">{{ $payment->notes }}</p>
                        @else
                            <p class="mb-0 small text-muted">{{ __('ui.no_notes_provided') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
