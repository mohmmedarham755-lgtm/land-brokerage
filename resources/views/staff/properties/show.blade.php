@extends('staff.layouts.app')

@section('content')

<div class="row mb-4">
    <div class="col-12">
        <h2 class="page-title">
            <i class="fas fa-info-circle text-warning me-2"></i> Property Details: {{ $property->title }}
        </h2>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card o-hidden h-100">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Detail</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Reference Number</td>
                                <td>{{ $property->reference_number }}</td>
                            </tr>
                            <tr>
                                <td>Category</td>
                                <td>
                                    @if ($property->category)
                                        {{ $property->category->name }}
                                    @else
                                        Uncategorized
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>City</td>
                                <td>{{ $property->city ? $property->city->name : 'Not assigned' }}</td>
                            </tr>
                            <tr>
                                <td>Land Size</td>
                                <td>{{ $property->land_size }} {{ $property->measurement_unit }}</td>
                            </tr>
                            <tr>
                                <td>Price</td>
                                <td>{{ number_format($property->price, 2) }} LKR</td>
                            </tr>
                            <tr>
                                <td>Listing Type</td>
                                <td>{{ ucfirst($property->listing_type) }}</td>
                            </tr>
                            <tr>
                                <td>Status</td>
                                <td>
                                    <span class="badge bg-{{ ($property->publication_status->value ?? $property->publication_status) === 'published' ? 'success' : (($property->publication_status->value ?? $property->publication_status) === 'pending' ? 'warning' : 'secondary') }}">
                                        {{ ucfirst($property->publication_status->value ?? $property->publication_status) }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td>Assigned To</td>
                                <td>{{ $property->creator ? $property->creator->name : 'Unassigned' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card o-hidden h-100">
                <div class="card-body p-4">
                    <h5 class="card-title">Description</h5>
                    <p class="card-text">{{ $property->description }}</p>
                    
                    @if ($property->images->isNotEmpty())
                        <h6>Property Images</h6>
                        <div class="row">
                            @foreach ($property->images as $index => $image)
                            <div class="col-6 mb-3">
                                <img src="{{ asset('storage/' . $image->path) }}" alt="{{ $image->alt_text }}" class="img-fluid" style="height: 200px; object-fit: cover;">
                            </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted">No images uploaded.</p>
                    @endif
                    
                    @if ($property->features->isNotEmpty())
                        <h6>Features</h6>
                        <ul class="list-unstyled">
                            @foreach ($property->features as $feature)
                                <li>{{ $feature->name }}: {{ $feature->value ?? '—' }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-muted">No features specified.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="mt-3">
    <a href="{{ route('staff.properties.edit', ['locale' => app()->getLocale(), 'property' => $property]) }}" class="btn btn-primary">Edit Property</a>
    @if (($property->publication_status->value ?? $property->publication_status) !== 'published')
        <form action="{{ route('staff.properties.submit-for-approval', ['locale' => app()->getLocale(), 'property' => $property]) }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-warning">Submit for Admin Approval</button>
        </form>
    @endif
</div>

@endsection