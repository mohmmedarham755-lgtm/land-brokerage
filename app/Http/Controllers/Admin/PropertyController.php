<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AvailabilityStatus;
use App\Enums\ListingType;
use App\Enums\MeasurementUnit;
use App\Enums\PropertyType;
use App\Enums\PublicationStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    public function index()
    {
        $properties = Property::with(['category', 'city', 'assignedStaff', 'images'])
            ->latest('created_at')
            ->paginate(20);

        return view('admin.properties.index', [
            'properties' => $properties,
        ]);
    }

    public function create()
    {
        $categories = PropertyCategory::where('is_active', true)->get();
        $cities = City::where('is_active', true)->get();
        $staff = User::where('role', 'staff')->get();

        return view('admin.properties.create', [
            'categories' => $categories,
            'cities' => $cities,
            'staff' => $staff,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'reference_number' => 'required|string|unique:properties,reference_number|max:40',
            'property_category_id' => 'required|exists:property_categories,id',
            'city_id' => 'required|exists:cities,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'address' => 'required|string|max:500',
            'land_size' => 'required|numeric|min:0',
            'measurement_unit' => ['required', Rule::enum(MeasurementUnit::class)],
            'price' => 'required|numeric|min:0',
            'currency' => 'sometimes|string|max:3|default:LKR',
            'property_type' => ['required', Rule::enum(PropertyType::class)],
            'listing_type' => ['required', Rule::enum(ListingType::class)],
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'road_access' => 'nullable|boolean',
            'water_available' => 'nullable|boolean',
            'electricity_available' => 'nullable|boolean',
            'ownership_verification_status' => ['sometimes', Rule::enum(VerificationStatus::class)],
            'publication_status' => ['sometimes', Rule::enum(PublicationStatus::class)],
            'availability_status' => ['sometimes', Rule::enum(AvailabilityStatus::class)],
            'assigned_staff_id' => 'nullable|exists:users,id',
            'created_by' => 'sometimes|exists:users,id',
            'published_at' => 'nullable|date',
            'images.*' => 'image|mimes:jpeg,png,jpg|max:2048',
            'features.*' => 'string|max:100',
            'amenities.*' => 'exists:amenities,id',
        ]);

        $property = Property::create([
            'reference_number' => $validated['reference_number'],
            'property_category_id' => $validated['property_category_id'],
            'city_id' => $validated['city_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'address' => $validated['address'],
            'land_size' => $validated['land_size'],
            'measurement_unit' => $validated['measurement_unit'],
            'price' => $validated['price'],
            'currency' => $validated['currency'] ?? 'LKR',
            'property_type' => $validated['property_type'],
            'listing_type' => $validated['listing_type'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'road_access' => $validated['road_access'] ?? false,
            'water_available' => $validated['water_available'] ?? false,
            'electricity_available' => $validated['electricity_available'] ?? false,
            'ownership_verification_status' => $validated['ownership_verification_status'] ?? 'pending',
            'publication_status' => $validated['publication_status'] ?? 'draft',
            'availability_status' => $validated['availability_status'] ?? 'available',
            'assigned_staff_id' => $validated['assigned_staff_id'] ?? null,
            'created_by' => auth()->id(),
            'published_at' => null,
        ]);

        // Handle images
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('properties', 'public');
                $altText = $request->input('image_alt_'.$index) ?? $property->title;

                $property->images()->create([
                    'disk' => 'public',
                    'path' => $path,
                    'alt_text' => $altText,
                    'is_primary' => $index === 0,
                    'sort_order' => $index,
                ]);
            }
        }

        // Handle features
        if ($request->has('features')) {
            foreach ($request->features as $index => $featureName) {
                $property->features()->create([
                    'name' => $featureName,
                    'value' => $request->input('features_value_'.$index) ?? '',
                ]);
            }
        }

        // Handle amenities
        if ($request->has('amenities')) {
            $property->amenities()->attach($request->amenities);
        }

        // Handle documents
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $document) {
                $path = $document->store('property_documents', 'private');
                $property->documents()->create([
                    'document_type' => $request->input('document_type') ?? 'deed',
                    'disk' => 'private',
                    'path' => $path,
                    'original_name' => $document->getClientOriginalName(),
                    'uploaded_by' => auth()->id(),
                ]);
            }
        }

        return redirect()
            ->route('admin.properties.index')
            ->with('success', 'Property created successfully.');
    }

    public function show(Property $property)
    {
        $property->load(['category', 'city', 'assignedStaff', 'images', 'features', 'amenities', 'documents', 'inquiries']);

        return view('admin.properties.show', [
            'property' => $property,
        ]);
    }

    public function edit(Property $property)
    {
        $categories = PropertyCategory::where('is_active', true)->get();
        $cities = City::where('is_active', true)->get();
        $staff = User::where('role', 'staff')->get();

        return view('admin.properties.edit', [
            'property' => $property,
            'categories' => $categories,
            'cities' => $cities,
            'staff' => $staff,
        ]);
    }

    public function update(Request $request, Property $property)
    {
        $validated = $request->validate([
            'reference_number' => ['required', 'string', 'unique:properties,reference_number,'.$property->id, 'max:40'],
            'property_category_id' => 'required|exists:property_categories,id',
            'city_id' => 'required|exists:cities,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'address' => 'required|string|max:500',
            'land_size' => 'required|numeric|min:0',
            'measurement_unit' => ['required', Rule::enum(MeasurementUnit::class)],
            'price' => 'required|numeric|min:0',
            'currency' => 'sometimes|string|max:3|default:LKR',
            'property_type' => ['required', Rule::enum(PropertyType::class)],
            'listing_type' => ['required', Rule::enum(ListingType::class)],
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'road_access' => 'nullable|boolean',
            'water_available' => 'nullable|boolean',
            'electricity_available' => 'nullable|boolean',
            'ownership_verification_status' => ['sometimes', Rule::enum(VerificationStatus::class)],
            'publication_status' => ['sometimes', Rule::enum(PublicationStatus::class)],
            'availability_status' => ['sometimes', Rule::enum(AvailabilityStatus::class)],
            'assigned_staff_id' => 'nullable|exists:users,id',
            'published_at' => 'nullable|date',
            'images.*' => 'image|mimes:jpeg,png,jpg|max:2048',
            'features.*' => 'string|max:100',
            'amenities.*' => 'exists:amenities,id',
        ]);

        $property->update([
            'reference_number' => $validated['reference_number'],
            'property_category_id' => $validated['property_category_id'],
            'city_id' => $validated['city_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'address' => $validated['address'],
            'land_size' => $validated['land_size'],
            'measurement_unit' => $validated['measurement_unit'],
            'price' => $validated['price'],
            'currency' => $validated['currency'] ?? 'LKR',
            'property_type' => $validated['property_type'],
            'listing_type' => $validated['listing_type'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'road_access' => $validated['road_access'] ?? false,
            'water_available' => $validated['water_available'] ?? false,
            'electricity_available' => $validated['electricity_available'] ?? false,
            'ownership_verification_status' => $validated['ownership_verification_status'] ?? 'pending',
            'publication_status' => $validated['publication_status'] ?? 'draft',
            'availability_status' => $validated['availability_status'] ?? 'available',
            'assigned_staff_id' => $validated['assigned_staff_id'] ?? null,
            'published_at' => $validated['published_at'] ?? null,
        ]);

        // Handle images
        if ($request->hasFile('images')) {
            // Remove old primary if replacing
            if ($property->images()->count() > 0) {
                $primaryImage = $property->images()->where('is_primary', true)->first();
                if ($primaryImage) {
                    // Don't delete the file, just unmark primary
                }
            }

            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('properties', 'public');
                $altText = $request->input('image_alt_'.$index) ?? $property->title;

                $property->images()->create([
                    'disk' => 'public',
                    'path' => $path,
                    'alt_text' => $altText,
                    'is_primary' => $index === 0,
                    'sort_order' => $property->images()->count(),
                ]);
            }
        }

        // Handle features update
        if ($request->has('features')) {
            $property->features()->delete();
            foreach ($request->features as $index => $featureName) {
                $property->features()->create([
                    'name' => $featureName,
                    'value' => $request->input('features_value_'.$index) ?? '',
                ]);
            }
        }

        // Handle amenities
        if ($request->has('amenities')) {
            $property->amenities()->sync($request->amenities);
        }

        // Handle documents
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $document) {
                $path = $document->store('property_documents', 'private');
                $property->documents()->create([
                    'document_type' => $request->input('document_type') ?? 'deed',
                    'disk' => 'private',
                    'path' => $path,
                    'original_name' => $document->getClientOriginalName(),
                    'uploaded_by' => auth()->id(),
                ]);
            }
        }

        return redirect()
            ->route('admin.properties.edit', $property)
            ->with('success', 'Property updated successfully.');
    }

    public function publish(Property $property)
    {
        // Only admin can publish
        if ($property->publication_status->value !== 'draft') {
            return back()->with('error', 'Property is not in draft status.');
        }

        $property->publication_status = 'published';
        $property->published_at = now();
        $property->save();

        return back()->with('success', 'Property published successfully.');
    }

    public function unpublish(Property $property)
    {
        $property->publication_status = 'draft';
        $property->published_at = null;
        $property->save();

        return back()->with('success', 'Property unpublished successfully.');
    }

    public function approve(Property $property)
    {
        // Admin approval - change from pending to published
        if ($property->publication_status->value !== 'pending') {
            return back()->with('error', 'Property is not in pending approval status.');
        }

        $property->publication_status = 'published';
        $property->published_at = now();
        $property->save();

        return back()->with('success', 'Property approved and published successfully.');
    }

    public function archive(Property $property)
    {
        $property->delete();

        return back()->with('success', 'Property archived successfully.');
    }
}
