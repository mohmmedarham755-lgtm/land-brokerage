<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Province;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validator = Validator::make($request->only([
            'listing_type',
            'category',
            'province',
            'district',
            'city',
            'min_price',
            'max_price',
        ]), [
            'listing_type' => ['nullable', Rule::in(['sale', 'rental'])],
            'category' => ['nullable', 'integer', 'exists:property_categories,id'],
            'province' => ['nullable', 'integer', 'exists:provinces,id'],
            'district' => ['nullable', 'integer', 'exists:districts,id'],
            'city' => ['nullable', 'integer', 'exists:cities,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $provinceId = $request->integer('province');
            $districtId = $request->integer('district');
            $cityId = $request->integer('city');
            $minPrice = $request->input('min_price');
            $maxPrice = $request->input('max_price');

            $hasLocationError = false;

            if ($districtId) {
                $district = District::query()->with('province')->find($districtId);
                if ($provinceId && (! $district || (int) $district->province_id !== $provinceId)) {
                    $validator->errors()->add('district', __('ui.location_validation'));
                    $hasLocationError = true;
                }
            }

            if ($cityId) {
                $city = City::query()->with('district')->find($cityId);
                if ($districtId && (! $city || (int) $city->district_id !== $districtId)) {
                    $validator->errors()->add('city', __('ui.location_validation'));
                    $hasLocationError = true;
                }
                if ($provinceId && $city) {
                    $district = $city->district;
                    if (! $district || (int) $district->province_id !== $provinceId) {
                        $validator->errors()->add('city', __('ui.location_validation'));
                        $hasLocationError = true;
                    }
                }
            }

            if (is_numeric($minPrice) && is_numeric($maxPrice) && (float) $minPrice > (float) $maxPrice) {
                $validator->errors()->add('min_price', __('ui.price_validation'));
            }

            if ($hasLocationError) {
                $validator->errors()->add('search', __('ui.search_validation'));
            }
        });

        $filtersApplied = $request->query();
        $hasSearch = count(array_filter($filtersApplied, fn ($value): bool => $value !== null && $value !== '')) > 0;
        $properties = collect();

        if (! $validator->fails() && $hasSearch) {
            $query = Property::query()
                ->where('publication_status', 'published')
                ->where('availability_status', 'available')
                ->with([
                    'category',
                    'city.district.province',
                    'translations',
                    'images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('sort_order'),
                ]);

            if ($request->filled('listing_type')) {
                $query->where('listing_type', $request->string('listing_type')->toString());
            }
            if ($request->filled('category')) {
                $query->where('property_category_id', $request->integer('category'));
            }
            if ($request->filled('province')) {
                $provinceId = $request->integer('province');
                $query->whereHas('city.district', fn ($district) => $district->where('province_id', $provinceId));
            }
            if ($request->filled('district')) {
                $districtId = $request->integer('district');
                $query->whereHas('city', fn ($city) => $city->where('district_id', $districtId));
            }
            if ($request->filled('city')) {
                $query->where('city_id', $request->integer('city'));
            }
            if ($request->filled('min_price')) {
                $query->where('price', '>=', $request->input('min_price'));
            }
            if ($request->filled('max_price')) {
                $query->where('price', '<=', $request->input('max_price'));
            }

            $properties = $query->latest('published_at')->limit(12)->get();
        }

        $categories = PropertyCategory::query()
            ->where('is_active', true)
            ->withCount([
                'properties as published_available_count' => fn ($query) => $query
                    ->where('publication_status', 'published')
                    ->where('availability_status', 'available'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $provinces = Province::query()
            ->with(['districts.cities'])
            ->orderBy('name')
            ->get();

        return view('frontend.pages.home', [
            'properties' => $properties,
            'categories' => $categories,
            'provinces' => $provinces,
            'hasSearch' => $hasSearch,
            'searchErrors' => $validator->errors(),
        ]);
    }
}
