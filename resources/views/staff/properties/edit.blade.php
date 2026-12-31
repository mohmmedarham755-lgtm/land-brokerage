@extends('staff.layouts.app')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <h2 class="page-title">
            <i class="fas fa-edit text-warning me-2"></i> Edit Property: {{ $property->title }}
        </h2>
    </div>
</div>

<form action="{{ route('staff.properties.update', ['locale' => app()->getLocale(), 'property' => $property]) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="reference_number" class="form-label">Reference Number</label>
            <input type="text" name="reference_number" id="reference_number" class="form-control" value="{{ old('reference_number', $property->reference_number) }}" required>
            @error('reference_number') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="property_category_id" class="form-label">Property Category</label>
            <select name="property_category_id" id="property_category_id" class="form-select" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('property_category_id', $property->property_category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('property_category_id') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="city_id" class="form-label">City</label>
            <select name="city_id" id="city_id" class="form-select" required>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}" @selected(old('city_id', $property->city_id) == $city->id)>{{ $city->name }}</option>
                @endforeach
            </select>
            @error('city_id') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="property_type" class="form-label">Property Type</label>
            <select name="property_type" id="property_type" class="form-select" required>
                @foreach (\App\Enums\PropertyType::cases() as $propertyType)
                    <option value="{{ $propertyType->value }}" @selected(old('property_type', $property->property_type->value ?? $property->property_type) === $propertyType->value)>{{ ucfirst($propertyType->value) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="title" class="form-label">Title</label>
            <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $property->title) }}" required>
            @error('title') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="listing_type" class="form-label">Listing Type</label>
            <select name="listing_type" id="listing_type" class="form-select" required>
                @foreach (\App\Enums\ListingType::cases() as $listingType)
                    <option value="{{ $listingType->value }}" @selected(old('listing_type', $property->listing_type->value ?? $property->listing_type) === $listingType->value)>{{ ucfirst($listingType->value) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="address" class="form-label">Address</label>
            <input type="text" name="address" id="address" class="form-control" value="{{ old('address', $property->address) }}" required>
        </div>
        <div class="col-md-6 mb-3">
            <label for="land_size" class="form-label">Land Size</label>
            <input type="number" name="land_size" id="land_size" class="form-control" value="{{ old('land_size', $property->land_size) }}" step="0.0001" required>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="measurement_unit" class="form-label">Measurement Unit</label>
            <select name="measurement_unit" id="measurement_unit" class="form-select" required>
                @foreach (\App\Enums\MeasurementUnit::cases() as $unit)
                    <option value="{{ $unit->value }}" @selected(old('measurement_unit', $property->measurement_unit->value ?? $property->measurement_unit) === $unit->value)>{{ str_replace('_', ' ', ucfirst($unit->value)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label for="price" class="form-label">Price (LKR)</label>
            <input type="number" name="price" id="price" class="form-control" value="{{ old('price', $property->price) }}" step="0.01" required>
        </div>
    </div>

    <div class="mb-3">
        <label for="description" class="form-label">Description</label>
        <textarea name="description" id="description" class="form-control" rows="4" required>{{ old('description', $property->description) }}</textarea>
        @error('description') <div class="text-danger small">{{ $message }}</div> @enderror
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label">Road Access</label>
            <input type="checkbox" name="road_access" value="1" class="form-check-input" @checked(old('road_access', $property->road_access))>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Water Available</label>
            <input type="checkbox" name="water_available" value="1" class="form-check-input" @checked(old('water_available', $property->water_available))>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Electricity Available</label>
            <input type="checkbox" name="electricity_available" value="1" class="form-check-input" @checked(old('electricity_available', $property->electricity_available))>
        </div>
    </div>

    <div class="mb-3">
        <label for="amenities" class="form-label">Amenities</label>
        <select name="amenities[]" id="amenities" class="form-select" multiple>
            @foreach ($amenities as $amenity)
                <option value="{{ $amenity->id }}" @selected(in_array($amenity->id, old('amenities', $property->amenities->pluck('id')->all())))>{{ $amenity->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="mb-3">
        <label for="images" class="form-label">Add Property Images</label>
        <input type="file" name="images[]" id="images" class="form-control" multiple>
        <small class="text-muted">JPG or PNG, maximum 2 MB each.</small>
    </div>

    <button type="submit" class="btn btn-primary">Save Changes</button>
    <a href="{{ route('staff.properties.show', ['locale' => app()->getLocale(), 'property' => $property]) }}" class="btn btn-link">Cancel</a>
</form>
@endsection
