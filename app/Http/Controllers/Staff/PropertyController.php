<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    public function index()
    {
        $properties = Property::whereNotNull('assigned_staff_id')
            ->where('assigned_staff_id', auth()->id())
            ->with(['category', 'city', 'images'])
            ->latest('created_at')
            ->paginate(20);

        return view('staff.properties.index', [
            'properties' => $properties,
        ]);
    }

    public function create()
    {
        $categories = PropertyCategory::where('is_active', true)->get();
        $cities = City::where('is_active', true)->get();

        return view('staff.properties.create', [
            'categories' => $categories,
            'cities' => $cities,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'reference_number' => ['required', 'string', 'unique:properties,reference_number', 'max:40'],
            'property_category_id' => 'required|exists:property_categories,id',
            'city_id' => 'required|exists:cities,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'address' => 'required|string|max:500',
            'land_size' => 'required|numeric|min:0',
            'measurement_unit' => 'required|string|in:perches,acres,square feet,square meters',
            'price' => 'required|numeric|min:0',
            'currency' => 'sometimes|string|max:3|default:LKR',
            'property_type' => 'required|string|max:30',
            'listing_type' => ['required', Rule::in(sale, rental)],
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'road_access' => 'nullable|boolean',
            'water_available' => 'nullable|boolean',
            'electricity_available' => 'nullable|boolean',
            'ownership_verification_status' => 'sometimes|string|max:20|in:pending,verified,rejected',
            'publication_status' => 'sometimes|string|max:20|in:draft,published,pending',
            'availability_status' => 'sometimes|string|max:20|in:available,rented,maintenance',
            'images.*' => 'image|mimes:jpeg,png,jpg|max:2048',
            'features.*' => 'string|max:100',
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
            'assigned_staff_id' => auth()->id(),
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

        return redirect()
            ->route('staff.properties.index')
            ->with('success', 'Property created and assigned to you successfully.');
    }

    public function show(Property $property)
    {
        // Staff can only view their own assigned properties
        if ($property->assigned_staff_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this property.');
        }

        $property->load(['category', 'city', 'images', 'features', 'amenities', 'documents']);

        return view('staff.properties.show', [
            'property' => $property,
        ]);
    }

    public function edit(Property $property)
    {
        // Staff can only edit their own assigned properties
        if ($property->assigned_staff_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this property.');
        }

        $categories = PropertyCategory::where('is_active', true)->get();

        return view('staff.properties.edit', [
            'property' => $property,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, Property $property)
    {
        // Staff can only edit their own assigned properties
        if ($property->assigned_staff_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this property.');
        }

        $validated = $request->validate([
            'reference_number' => ['required', 'string', 'unique:properties,reference_number,'.$property->id, 'max:40'],
            'property_category_id' => 'required|exists:property_categories,id',
            'city_id' => 'required|exists:cities,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'address' => 'required|string|max:500',
            'land_size' => 'required|numeric|min:0',
            'measurement_unit' => 'required|string|in:perches,acres,square feet,square meters',
            'price' => 'required|numeric|min:0',
            'currency' => 'sometimes|string|max:3|default:LKR',
            'property_type' => 'required|string|max:30',
            'listing_type' => ['required', Rule::in(sale, rental)],
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'road_access' => 'nullable|boolean',
            'water_available' => 'nullable|boolean',
            'electricity_available' => 'nullable|boolean',
            'ownership_verification_status' => 'sometimes|string|max:20|in:pending,verified,rejected',
            'publication_status' => 'sometimes|string|max:20|in:draft,published,pending',
            'availability_status' => 'sometimes|string|max:20|in:available,rented,maintenance',
            'images.*' => 'image|mimes:jpeg,png,jpg|max:2048',
            'features.*' => 'string|max:100',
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
            $property->features()->delete();
            foreach ($request->features as $index => $featureName) {
                $property->features()->create([
                    'name' => $featureName,
                    'value' => $request->input('features_value_'.$index) ?? '',
                ]);
            }
        }

        return back()->with('success', 'Property updated successfully.');
    }

    public function submitForApproval(Property $property)
    {
        // Staff can submit their property for admin approval
        if ($property->assigned_staff_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this property.');
        }

        if ($property->publication_status === 'published') {
            return back()->with('error', 'This property is already published.');
        }

        $property->publication_status = 'pending';
        $property->save();

        return back()->with('success', 'Property submitted for admin approval successfully.');
    }

    public function publish(Property $property)
    {
        // Staff cannot publish - only admin can
        if ($property->assigned_staff_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        return back()->with('error', 'Only administrators can publish properties. Submit your property for approval instead.');
    }
}
