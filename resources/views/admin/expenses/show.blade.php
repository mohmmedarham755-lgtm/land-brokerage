@extends('admin.layouts.app')

@section('content')

<div class="row mb-4">
    <div class="col-12">
        <h2 class="page-title">
            <i class="fas fa-receipt text-warning me-2"></i> {{ __('ui.admin_expense_show') }}
        </h2>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-4">{{ __('ui.admin_expense_category') }}</dt>
                    <dd class="col-sm-8">{{ $expense->category }}</dd>

                    <dt class="col-sm-4">{{ __('ui.admin_expense_description') }}</dt>
                    <dd class="col-sm-8">{{ $expense->description }}</dd>

                    <dt class="col-sm-4">{{ __('ui.admin_expense_amount') }}</dt>
                    <dd class="col-sm-8">{{ number_format($expense->amount, 2) }} {{ $expense->currency }}</dd>

                    <dt class="col-sm-4">{{ __('ui.admin_expense_currency') }}</dt>
                    <dd class="col-sm-8">{{ $expense->currency }}</dd>

                    <dt class="col-sm-4">{{ __('ui.admin_expense_date') }}</dt>
                    <dd class="col-sm-8">{{ $expense->expense_date?->format('Y-m-d') }}</dd>

                    <dt class="col-sm-4">{{ __('ui.admin_expense_reference_number') }}</dt>
                    <dd class="col-sm-8">{{ $expense->reference_number ?? '—' }}</dd>

                    <dt class="col-sm-4">{{ __('ui.admin_expense_receipt_path') }}</dt>
                    <dd class="col-sm-8">{{ $expense->receipt_path ?? '—' }}</dd>

                    <dt class="col-sm-4">{{ __('ui.admin_expense_recorded_by') }}</dt>
                    <dd class="col-sm-8">{{ $expense->recorder?->name ?? '—' }}</dd>

                    <dt class="col-sm-4">{{ __('ui.admin_expense_created_at') }}</dt>
                    <dd class="col-sm-8">{{ $expense->created_at?->format('Y-m-d H:i:s') }}</dd>

                    <dt class="col-sm-4">{{ __('ui.admin_expense_updated_at') }}</dt>
                    <dd class="col-sm-8">{{ $expense->updated_at?->format('Y-m-d H:i:s') }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="row mt-3 justify-content-center">
    <div class="col-md-8">
        <a href="{{ route('admin.expenses.index', ['locale' => app()->getLocale()]) }}" class="btn btn-secondary">{{ __('ui.admin_expense_back_to_list') }}</a>
        @can('manage finances')
        <a href="{{ route('admin.expenses.edit', ['locale' => app()->getLocale(), 'expense' => $expense->id]) }}" class="btn btn-primary">{{ __('ui.admin_expense_edit') }}</a>
        @endcan
    </div>
</div>

@endsection
