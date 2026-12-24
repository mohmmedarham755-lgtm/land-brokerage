<?php

namespace Database\Seeders;

use App\Models\PropertyCategory;
use Illuminate\Database\Seeder;

class PropertyCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'residential-land' => 'Residential land',
            'commercial-land' => 'Commercial land',
            'agricultural-land' => 'Agricultural land',
            'house' => 'House',
            'apartment' => 'Apartment',
            'commercial-property' => 'Commercial property',
        ] as $slug => $name) {
            PropertyCategory::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'is_active' => true,
                ],
            );
        }
    }
}
