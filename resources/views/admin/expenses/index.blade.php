@extends('admin.layouts.app')

@section('content')

<div class="row mb-4">
    <div class="col-12">
        <h2 class="page-title">
            <i class="fas fa-money-bill-wave text-warning me-2"></i> {{ __('ui.admin_expenses_title') }}
        </h2>
    </div>
</div>

@can('manage finances')
<div class="row mb-3">
    <div class="col-12">
        <a href="{{ route('admin.expenses.create', ['locale' => app()->getLocale()]) }}" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> {{ __('ui.admin_expense_create') }}
        </a>
    </div>
</div>
@endcan

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.expenses.index', ['locale' => app()->getLocale()]) }}" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">{{ __('ui.admin_expense_filter_search') }}</label>
                <input type="text" name="search" class="form-control" placeholder="{{ __('ui.admin_expense_search_placeholder') }}" value="{{ old('search', request('search')) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('ui.admin_expense_filter_category') }}</label>
                <select name="category" class="form-select">
                    <option value="">{{ __('ui.admin_expense_all_categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" {{ old('category', request('category')) === $category ? 'selected' : '' }}>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('ui.admin_expense_date_from') }}</label>
                <input type="date" name="date_from" class="form-control" value="{{ old('date_from', request('date_from')) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('ui.admin_expense_date_to') }}</label>
                <input type="date" name="date_to" class="form-control" value="{{ old('date_to', request('date_to')) }}">
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">{{ __('ui.admin_expense_apply_filters') }}</button>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <a href="{{ route('admin.expenses.index', ['locale' => app()->getLocale()]) }}" class="btn btn-outline-secondary w-100">{{ __('ui.admin_expense_reset_filters') }}</a>
            </div>
        </form>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-hover mb-0">
        <thead>
            <tr>
                <th>#</th>
                <th>{{ __('ui.admin_expense_category') }}</th>
                <th>{{ __('ui.admin_expense_description') }}</th>
                <th>{{ __('ui.admin_expense_amount') }}</th>
                <th>{{ __('ui.admin_expense_currency') }}</th>
                <th>{{ __('ui.admin_expense_date') }}</th>
                <th>{{ __('ui.admin_expense_reference') }}</th>
                <th>{{ __('ui.admin_expense_recorded_by') }}</th>
                <th>{{ __('ui.admin_expense_actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @if ($expenses->isEmpty())
                <tr>
                    <td colspan="9" class="text-center py-4">{{ __('ui.admin_expense_no_results') }}</td>
                </tr>
            @else
                @php $index = ($expenses->currentPage() - 1) * $expenses->perPage(); @endphp
                @foreach ($expenses as $expense)
                <tr>
                    <td>{{ ++$index }}</td>
                    <td>{{ $expense->category }}</td>
                    <td>{{ $expense->description }}</td>
                    <td>{{ number_format($expense->amount, 2) }}</td>
                    <td>{{ $expense->currency }}</td>
                    <td>{{ $expense->expense_date?->format('Y-m-d') }}</td>
                    <td>{{ $expense->reference_number ?? '—' }}</td>
                    <td>{{ $expense->recorder?->name ?? '—' }}</td>
                    <td>
                        <a href="{{ route('admin.expenses.show', ['locale' => app()->getLocale(), 'expense' => $expense->id]) }}" class="btn btn-sm btn-outline-primary">{{ __('ui.view') }}</a>
                        @can('manage finances')
                        <a href="{{ route('admin.expenses.edit', ['locale' => app()->getLocale(), 'expense' => $expense->id]) }}" class="btn btn-sm btn-outline-secondary">{{ __('ui.admin_expense_edit') }}</a>
                        @endcan
                    </td>
                </tr>
                @endforeach
            @endif
        </tbody>
    </table>
</div>

<div class="d-flex justify-content-between align-items-center">
    {{ $expenses->links() }}
    <span class="text-muted small">
        {{ __('ui.admin_expense_showing') }} {{ $expenses->firstItem() ?? 0 }} {{ __('ui.admin_expense_to') }} {{ $expenses->lastItem() ?? 0 }} {{ __('ui.admin_expense_of') }} {{ $expenses->total() }}
    </span>
</div>

@endsection
