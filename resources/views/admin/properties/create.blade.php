@extends('admin.layouts.app')

@section('content')

<div class="row mb-4">
    <div class="col-12">
        <h2 class="page-title">
            <i class="fas fa-plus text-warning me-2"></i> Add New Property
        </h2>
    </div>
</div>

<form action="{{ route('admin.properties.store') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="reference_number" class="form-label">Reference Number</label>
                <input type="text" name="reference_number" id="reference_number" class="form-control" required>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="property_category_id" class="form-label">Property Category</label>
                <select name="property_category_id" id="property_category_id" class="form-select" required>
                    <option value="">Select Category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="city_id" class="form-label">City</label>
                <select name="city_id" id="city_id" class="form-select" required>
                    <option value="">Select City</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city->id }}">{{ $city->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="property_type" class="form-label">Property Type</label>
                <select name="property_type" id="property_type" class="form-select" required>
                    @foreach (\App\Enums\PropertyType::cases() as $propertyType)
                        <option value="{{ $propertyType->value }}" @selected(old('property_type') === $propertyType->value)>{{ ucfirst($propertyType->value) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="title" class="form-label">Title</label>
                <input type="text" name="title" id="title" class="form-control" required>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="listing_type" class="form-label">Listing Type</label>
                <select name="listing_type" id="listing_type" class="form-select" required>
                    <option value="sale">For Sale</option>
                    <option value="rental">For Rent</option>
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <input type="text" name="address" id="address" class="form-control" required>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="land_size" class="form-label">Land Size</label>
                <input type="number" name="land_size" id="land_size" class="form-control" step="0.01" required>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="measurement_unit" class="form-label">Measurement Unit</label>
                <select name="measurement_unit" id="measurement_unit" class="form-select" required>
                    <option value="perches">Perches</option>
                    <option value="acres">Acres</option>
                    <option value="square_feet" @selected(old('measurement_unit') === 'square_feet')>Square Feet</option>
                    <option value="square_meters" @selected(old('measurement_unit') === 'square_meters')>Square Meters</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="price" class="form-label">Price (LKR)</label>
                <input type="number" name="price" id="price" class="form-control" step="100" required>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="currency" class="form-label">Currency</label>
                <input type="text" name="currency" id="currency" class="form-control" value="LKR" maxlength="3">
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="property_type" class="form-label">Property Type</label>
                <input type="text" name="property_type" id="property_type" class="form-control" placeholder="e.g. Residential Land">
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="title" class="form-label">Title (SEO)</label>
                <input type="text" name="title" class="form-control">
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea name="description" id="description" class="form-control" rows="3" required></textarea>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="road_access" class="form-label">Road Access</label>
                <input type="checkbox" name="road_access" id="road_access" class="form-check-input">
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="water_available" class="form-label">Water Available</label>
                <input type="checkbox" name="water_available" id="water_available" class="form-check-input">
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="electricity_available" class="form-label">Electricity Available</label>
                <input type="checkbox" name="electricity_available" id="electricity_available" class="form-check-input">
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ownership_verification_status" class="form-label">Ownership Status</label>
                <select name="ownership_verification_status" id="ownership_verification_status" class="form-select">
                    <option value="pending">Pending</option>
                    <option value="verified">Verified</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="publication_status" class="form-label">Publication Status</label>
                <select name="publication_status" id="publication_status" class="form-select">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                    <option value="pending">Pending Approval</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="availability_status" class="form-label">Availability Status</label>
                <select name="availability_status" id="availability_status" class="form-select">
                    <option value="available">Available</option>
                    <option value="rented">Rented</option>
                    <option value="reserved">Reserved</option>
                    <option value="sold">Sold</option>
                    <option value="unavailable">Unavailable</option>
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="mb-3">
                <label for="images" class="form-label">Property Images</label>
                <input type="file" name="images[]" multiple class="form-control">
                <small class="text-muted">Select multiple images (JPG, PNG). Max 2MB each.</small>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="features" class="form-label">Features</label>
                <div id="features-container">
                    <div class="feature-row mb-2">
                        <input type="text" name="features[0]" class="form-control form-control-sm" placeholder="Feature name">
                        <input type="text" name="features_value[0]" class="form-control form-control-sm ms-2" placeholder="Feature value">
                        <button type="button" class="btn btn-link btn-sm text-danger remove-feature" title="Remove">×</button>
                    </div>
                </div>
                <button type="button" class="btn btn-link text-primary add-feature" title="Add feature">Add Feature</button>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="amenities" class="form-label">Amenities</label>
                <select name="amenities[]" id="amenities" class="form-select" multiple>
                    {{-- Amenities will be loaded via AJAX or shown as checkboxes --}}
                </select>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-2"></i> Create Property
            </button>
            <a href="{{ route('admin.properties.index') }}" class="btn btn-link">Cancel</a>
        </div>
    </div>
</form>

@endsection