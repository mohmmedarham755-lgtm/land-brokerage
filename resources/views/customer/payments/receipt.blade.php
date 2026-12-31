@extends('customer.layouts.app')

@section('title', __('ui.receipt_title').' #'.$payment->id)

@section('content')
<div class="container">
    <div class="mb-3">
        <a href="{{ route('customer.payments.index', ['locale' => app()->getLocale()]) }}" class="btn btn-sm btn-outline-secondary">
            &larr; {{ __('ui.back_to_payments') }}
        </a>
        <button onclick="window.print()" class="btn btn-sm btn-primary">
            {{ __('ui.print_receipt') }}
        </button>
    </div>

    <div class="receipt-wrapper d-print-block" style="max-width: 720px; margin: 0 auto; padding: 40px; border: 1px solid #dee2e6; background: #ffffff;">
        <div class="receipt-header text-center mb-4">
            <h2 class="h4 fw-semibold mb-1" style="color: #123C32;">{{ __('ui.company_name') }}</h2>
            <p class="text-muted small mb-0">{{ __('ui.receipt_title') }}</p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="text-muted small text-uppercase">{{ __('ui.receipt_number') }}</div>
                <div class="fw-semibold">{{ $receiptNumber }}</div>
            </div>
            <div class="col-6">
                <div class="text-muted small text-uppercase">{{ __('ui.receipt_date') }}</div>
                <div class="fw-semibold">{{ $receiptDate }}</div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="text-muted small text-uppercase">{{ __('ui.paid_by') }}</div>
                <div class="fw-semibold">{{ auth()->user()->name }}</div>
            </div>
            <div class="col-6">
                <div class="text-muted small text-uppercase">{{ __('ui.payment_reference') }}</div>
                <div class="fw-semibold">{{ $payment->reference_number }}</div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" style="border-top: 3px solid #D4B477 !important;">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="h5 mb-0 fw-semibold" style="color: #123C32;">{{ __('ui.payment_details') }} #{{ $payment->id }}</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_property') }}</div>
                        <div class="fw-semibold">{{ $payment->property?->reference_number ?? '—' }} {{ $payment->property?->title }}</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_currency') }}</div>
                        <div class="fw-semibold">{{ $payment->currency }}</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_amount') }}</div>
                        <div class="fw-semibold">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_date') }}</div>
                        <div class="fw-semibold">{{ $payment->paid_at?->format('M d, Y') ?? '—' }}</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="text-muted small text-uppercase mb-1">{{ __('ui.payment_status') }}</div>
                        <div class="fw-semibold">{{ __('ui.payment_status_'.$payment->status->value) }}</div>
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

        <div class="text-center mt-5 pt-3 border-top">
            <p class="small text-muted mb-0">{{ __('ui.receipt_footer') }}</p>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    @media print {
        .d-print-block {
            display: block !important;
        }
        .btn, .navbar, .footer {
            display: none !important;
        }
        body {
            padding-top: 0 !important;
        }
    }
</style>
@endpush
