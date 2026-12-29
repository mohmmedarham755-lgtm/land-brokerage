@extends('admin.layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2>{{ __('ui.inquiries') }} <small>{{ $totalInquiries }} {{ __('ui.total') }}</small></h2>
        </div>
    </div>

    {{-- Status Filter Form --}}
    <div class="row mb-3">
        <div class="col-12 col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5>{{ __('ui.filter_by_status') }}</h5>
                    <form method="GET" action="{{ route('admin.inquiries.index', locale=app()->getLocale()) }}" class="row g-3">
                        <div class="col-12">
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                @foreach ($statuses as $key => $value)
                                    <option value="{{ $key }}" {{ $selectedStatus == $key ? 'selected' : '' }}>{{ __("ui.{$key}") }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100 mt-2">{{ __('ui.apply_filter') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5>{{ __('ui.search') }}</h5>
                    <form method="GET" action="{{ route('admin.inquiries.index', locale=app()->getLocale()) }}" class="row g-3">
                        <div class="col-12">
                            <input type="text" name="keyword" class="form-control" value="{{ $keyword }}" placeholder="{{ __('ui.search_inquiries') }}" />
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100 mt-2">{{ __('ui.search') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5>{{ __('ui.pagination') }}</h5>
                    <p class="mb-0 small text-muted">
                        {{ $inquiries->count() }} {{ __('ui.inquiries_found') }} {{ $inquiries->lastPage() }} {{ __('ui.pages') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Inquiries Table --}}
    @if($inquiries->isEmpty())
        <div class="alert alert-info">
            {{ __('ui.no_inquiries_found') }}
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('ui.inquiry_id') }}</th>
                        <th>{{ __('ui.property') }}</th>
                        <th>{{ __('ui.customer') }}</th>
                        <th>{{ __('ui.contact_name') }}</th>
                        <th>{{ __('ui.email') }}</th>
                        <th>{{ __('ui.status') }}</th>
                        <th>{{ __('ui.submitted_on') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($inquiries as $inquiry)
                        <tr>
                            <td>{{ '#'.$inquiry->id }}</td>
                            <td>
                                <a href="{{ route('admin.properties.show', ['locale' => app()->getLocale(), 'property' => $inquiry->property->id]) }}">
                                    {{ $inquiry->property->title }}
                                </a>
                            </td>
                            <td>
                                {{ $inquiry->customerProfile->user->name ?? 'N/A' }}
                            </td>
                            <td>{{ $inquiry->contact_name }}</td>
                            <td>{{ $inquiry->contact_email }}</td>
                            <td>
                                <span class="badge bg-{{ match($inquiry->status, 'new') ? 'secondary' : match($inquiry->status, 'contacted') ? 'success' : match($inquiry->status, 'interested') ? 'info' : match($inquiry->status, 'negotiation') ? 'warning' : match($inquiry->status, 'converted') ? 'primary' : match($inquiry->status, 'rejected') ? 'danger' : 'secondary' }}">
                                    {{ __("ui.{$inquiry->status}") }}
                                </span>
                            </td>
                            <td>{{ \Carbon\Carbon::parse($inquiry->created_at)->format('M d, Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $inquiries->links('vendor.pagination.bootstrap-4') }}
    @endif
</div>
@endsection