@extends('staff.layouts.app')

@section('content')

<div class="row mb-4">
    <div class="col-12">
        <h2 class="page-title">
            <i class="fas fa-building text-warning me-2"></i> My Assigned Properties
        </h2>
    </div>
</div>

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
                    <div class="btn-group btn-group-sm">
                        <a href="{{ route('staff.properties.show', $property) }}" class="btn btn-outline-info"><i class="fas fa-eye"></i></a>
                        <form action="{{ route('staff.properties.edit', $property) }}" method="POST" style="display:inline">
                            @csrf @method('PUT')
                            <button type="submit" class="btn btn-outline-primary"><i class="fas fa-edit"></i></button>
                        </form>
                        <form action="{{ route('staff.properties.submit-for-approval', $property) }}" method="POST" style="display:inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-warning" onclick="return confirm('Submit for admin approval?')">Submit for Approval</button>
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
                <i class="fas fa-info-circle me-2"></i> No properties assigned to you.
            </div>
        </div>
    </div>
@endunless

@endsection