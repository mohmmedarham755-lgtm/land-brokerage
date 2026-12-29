@extends('admin.layouts.app')

@section('content')

<div class="row mb-4">
    <div class="col-12">
        <h2 class="page-title">
            <i class="fas fa-edit text-warning me-2"></i> Edit Property: {{ $property->title }}
        </h2>
    </div>
</div>

<form action="{{ route('admin.properties.update', $property) }}" method="POST" enctype="multipart/form-data">
    @csrf @method('PUT')

    <input type="hidden" name="reference_number" value="{{ $property->reference_number }}">

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="property_category_id" class="form-label">Property Category</label>
                <select name="property_category_id" class="form-select" required>
                    <option value="">Select Category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ $property->property_category_id == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="city_id" class="form-label">City</label>
                <select name="city_id" class="form-select" required>
                    <option value="">Select City</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city->id }}" {{ $property->city_id == $city->id ? 'selected' : '' }}>
                            {{ $city->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="title" class="form-label">Title</label>
                <input type="text" name="title" class="form-control" value="{{ $property->title }}" required>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="listing_type" class="form-label">Listing Type</label>
                <select name="listing_type" class="form-select" required>
                    <option value="sale" {{ $property->listing_type == 'sale' ? 'selected' : '' }}>For Sale</option>
                    <option value="rental" {{ $property->listing_type == 'rental' ? 'selected' : '' }}>For Rent</option>
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <input type="text" name="address" class="form-control" value="{{ $property->address }}" required>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="land_size" class="form-label">Land Size</label>
                <input type="number" name="land_size" class="form-control" value="{{ $property->land_size }}" step="0.01" required>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="measurement_unit" class="form-label">Measurement Unit</label>
                <select name="measurement_unit" class="form-select" required>
                    <option value="perches" {{ $property->measurement_unit == 'perches' ? 'selected' : '' }}>Perches</option>
                    <option value="acres" {{ $property->measurement_unit == 'acres' ? 'selected' : '' }}>Acres</option>
                    <option value="square_feet" {{ ($property->measurement_unit->value ?? $property->measurement_unit) === 'square_feet' ? 'selected' : '' }}>Square Feet</option>
                    <option value="square_meters" {{ ($property->measurement_unit->value ?? $property->measurement_unit) === 'square_meters' ? 'selected' : '' }}>Square Meters</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="price" class="form-label">Price (LKR)</label>
                <input type="number" name="price" class="form-control" value="{{ $property->price }}" step="100" required>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="currency" class="form-label">Currency</label>
                <input type="text" name="currency" class="form-control" value="{{ $property->currency }}" maxlength="3">
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="property_type" class="form-label">Property Type</label>
                <select name="property_type" class="form-select" required>
                    @foreach (\App\Enums\PropertyType::cases() as $propertyType)
                        <option value="{{ $propertyType->value }}" @selected(($property->property_type->value ?? $property->property_type) === $propertyType->value)>{{ ucfirst($propertyType->value) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="road_access" class="form-label">Road Access</label>
                <input type="checkbox" name="road_access" id="road_access" class="form-check-input" {{ $property->road_access ? 'checked' : '' }}>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="water_available" class="form-label">Water Available</label>
                <input type="checkbox" name="water_available" id="water_available" class="form-check-input" {{ $property->water_available ? 'checked' : '' }}>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="electricity_available" class="form-label">Electricity Available</label>
                <input type="checkbox" name="electricity_available" id="electricity_available" class="form-check-input" {{ $property->electricity_available ? 'checked' : '' }}>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ownership_verification_status" class="form-label">Ownership Status</label>
                <select name="ownership_verification_status" class="form-select">
                    <option value="pending" {{ $property->ownership_verification_status == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="verified" {{ $property->ownership_verification_status == 'verified' ? 'selected' : '' }}>Verified</option>
                    <option value="rejected" {{ $property->ownership_verification_status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="publication_status" class="form-label">Publication Status</label>
                <select name="publication_status" class="form-select">
                    <option value="draft" {{ $property->publication_status == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="published" {{ $property->publication_status == 'published' ? 'selected' : '' }}>Published</option>
                    <option value="pending" {{ $property->publication_status == 'pending' ? 'selected' : '' }}>Pending Approval</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="availability_status" class="form-label">Availability Status</label>
                <select name="availability_status" class="form-select">
                    <option value="available" {{ $property->availability_status == 'available' ? 'selected' : '' }}>Available</option>
                    <option value="rented" {{ $property->availability_status == 'rented' ? 'selected' : '' }}>Rented</option>
                    <option value="reserved" {{ ($property->availability_status->value ?? $property->availability_status) === 'reserved' ? 'selected' : '' }}>Reserved</option>
                    <option value="sold" {{ ($property->availability_status->value ?? $property->availability_status) === 'sold' ? 'selected' : '' }}>Sold</option>
                    <option value="unavailable" {{ ($property->availability_status->value ?? $property->availability_status) === 'unavailable' ? 'selected' : '' }}>Unavailable</option>
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="mb-3">
                <label for="images" class="form-label">Current Images</label>
                <div class="row">
                    @foreach ($property->images as $image)
                    <div class="col-3 mb-2">
                        <img src="{{ asset('storage/' . $image->path) }}" alt="{{ $image->alt_text }}" width="100%">
                        <input type="hidden" name="existing_images[]" value="{{ $image->id }}">
                        <button type="button" class="btn btn-sm btn-danger remove-image" data-image-id="{{ $image->id }}">Remove</button>
                    </div>
                    @endforeach
                </div>
                <div class="mt-2">
                    <input type="file" name="images[]" multiple class="form-control form-control-sm">
                    <small class="text-muted">Add more images (JPG, PNG). Max 2MB each.</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="features" class="form-label">Features</label>
                <div id="features-container">
                    @foreach ($property->features as $feature)
                        <div class="feature-row mb-2">
                            <input type="text" name="features[{{ $feature->id }}]" class="form-control form-control-sm" value="{{ $feature->name }}">
                            <input type="text" name="features_value[{{ $feature->id }}]" class="form-control form-control-sm ms-2" value="{{ $feature->value ?? '' }}">
                            <button type="button" class="btn btn-link btn-sm text-danger remove-feature" data-feature-id="{{ $feature->id }}">×</button>
                        </div>
                    @endforeach
                    <button type="button" class="btn btn-link text-primary add-feature">Add Feature</button>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="amenities" class="form-label">Amenities</label>
                <select name="amenities[]" id="amenities" class="form-select" multiple>
                    {{-- Amenities will be populated --}}
                </select>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <button type="submit" class="btn btn-success">
                <i class="fas fa-save me-2"></i> Update Property
            </button>
            <a href="{{ route('admin.properties.index') }}" class="btn btn-link">Cancel</a>
        </div>
    </div>
</form>

@endsection