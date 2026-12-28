@extends('admin.layouts.app')

@section('content')

<div class="row mb-4">
    <div class="col-12">
        <h2 class="page-title">
            <i class="fas fa-building text-warning me-2"></i> Manage Properties
        </h2>
    </div>
</div>

@can('manage properties')
<div class="row mb-3">
    <div class="col-12">
        <a href="{{ route('admin.properties.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> Add New Property
        </a>
    </div>
</div>
@endcan

<div class="table-responsive">
    <table class="table table-bordered table-hover mb-0">
        <thead>
            <tr>
                <th>#</th>
                <th>Title</th>
                <th>Category</th>
                <th>Location</th>
                <th>Price</th>
                <th>Status</th>
                <th>Assigned To</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($properties as $property)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>
                    <a href="{{ property_route($property) }}">{{ $property->title }}</a>
                </td>
                <td>
                    @if ($property->category)
                        {{ $property->category->name }}
                    @else
                        Uncategorized
                    @endif
                </td>
                <td>{{ $property->city ? $property->city->name : 'Not assigned' }}</td>
                <td>{{ number_format($property->price, 2) . ' LKR' }}</td>
                <td>
                    <span class="badge bg-{{ $property->publication_status === 'published' ? 'success' : ($property->publication_status === 'pending' ? 'warning' : 'secondary') }}">
                        {{ ucfirst($property->publication_status) }}
                    </span>
                </td>
                <td>
                    @if ($property->assigned_staff_id)
                        {{ User::find($property->assigned_staff_id)?->name ?? 'Staff' }}
                    @else
                        Unassigned
                    @endif
                </td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <a href="{{ route('admin.properties.edit', $property) }}" class="btn btn-outline-secondary"><i class="fas fa-edit"></i></a>
                        <form action="{{ route('admin.properties.approve', $property) }}" method="POST" style="display:inline">
                            @csrf @method('POST')
                            <button type="submit" class="btn btn-outline-success" onclick="return confirm('Approve this property?')">Approve</button>
                        </form>
                        <form action="{{ route('admin.properties.unpublish', $property) }}" method="POST" style="display:inline">
                            @csrf @method('POST')
                            <button type="submit" class="btn btn-outline-secondary" onclick="return confirm('Unpublish this property?')">Unpublish</button>
                        </form>
                        <form action="{{ route('admin.properties.archive', $property) }}" method="POST" style="display:inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Archive this property?')">Archive</button>
                        </form>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@unless ($properties->isEmpty())
    <div class="row mt-3">
        <div class="col-12">
            {{ $properties->links() }}
        </div>
    </div>
@else
    <div class="row mt-3">
        <div class="col-12">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i> No properties found.
            </div>
        </div>
    </div>
@endunless

@endsection