@extends('staff.layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2>{{ __('ui.staff_inquiries_assigned') }} <small>{{ $staffName }}</small></h2>
        </div>
    </div>

    @if($inquiries->isEmpty())
        <div class="alert alert-info">
            {{ __('ui.no_inquiries_assigned') }}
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
                        <th>{{ __('ui.actions') }}</th>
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
                            <td>
                                @can('inquiry.assign')
                                    <form method="POST" action="{{ route('staff.inquiry.assign', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id]) }}" style="display:inline">
                                        @csrf
                                        @method('POST')
                                        <select name="staff_id" class="form-select form-select-sm" style="width: auto">
                                            <option value="">-- Reassign --</option>
                                            @foreach (App\Models\User::where('role', 'staff')->get() as $staff)
                                                <option value="{{ $staff->id }}" {{ $inquiry->assignedStaff->contains($staff) ? 'selected' : '' }}>{{ $staff->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary ms-1">Assign</select>
                                    </form>
                                @endif
                                @can('inquiry.unassign')
                                    <form method="POST" action="{{ route('staff.inquiry.unassign', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id]) }}" style="display:inline">
                                        @csrf
                                        @method('POST')
                                        <button type="submit" class="btn btn-sm btn-danger">Unassign</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $inquiries->links('vendor.pagination.bootstrap-4') }}
    @endif
</div>
@endsection