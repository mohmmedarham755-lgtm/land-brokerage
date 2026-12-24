<?php

namespace Tests\Feature\Database\Concerns;

use App\Models\City;
use App\Models\CustomerProfile;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Province;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesDatabaseRecords
{
    protected function createProperty(): Property
    {
        $province = Province::query()->create([
            'name' => 'Western '.Str::uuid(),
            'slug' => Str::uuid()->toString(),
        ]);
        $district = District::query()->create([
            'province_id' => $province->id,
            'name' => 'Colombo',
            'slug' => Str::uuid()->toString(),
        ]);
        $city = City::query()->create([
            'district_id' => $district->id,
            'name' => 'Colombo '.Str::uuid(),
        ]);
        $category = PropertyCategory::query()->create([
            'slug' => Str::uuid()->toString(),
            'name' => 'Residential land',
        ]);

        return Property::query()->create([
            'reference_number' => Str::upper(Str::random(12)),
            'property_category_id' => $category->id,
            'city_id' => $city->id,
            'title' => 'Test property',
            'description' => 'Property description',
            'address' => 'Colombo',
            'land_size' => '12.5000',
            'measurement_unit' => 'perches',
            'price' => '2500000.00',
            'currency' => 'LKR',
            'property_type' => 'land',
            'listing_type' => 'sale',
        ]);
    }

    protected function createCustomerProfile(): CustomerProfile
    {
        $user = User::factory()->create();

        return CustomerProfile::query()->create([
            'user_id' => $user->id,
            'phone' => '+94770000000',
            'preferred_locale' => 'en',
        ]);
    }
}
