<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SriLankaLocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            'Western' => ['Colombo' => 'Colombo', 'Gampaha' => 'Gampaha', 'Kalutara' => 'Kalutara'],
            'Central' => ['Kandy' => 'Kandy', 'Matale' => 'Matale', 'Nuwara Eliya' => 'Nuwara Eliya'],
            'Southern' => ['Galle' => 'Galle', 'Matara' => 'Matara', 'Hambantota' => 'Hambantota'],
            'Northern' => [
                'Jaffna' => 'Jaffna',
                'Kilinochchi' => 'Kilinochchi',
                'Mannar' => 'Mannar',
                'Mullaitivu' => 'Mullaitivu',
                'Vavuniya' => 'Vavuniya',
            ],
            'Eastern' => ['Batticaloa' => 'Batticaloa', 'Ampara' => 'Ampara', 'Trincomalee' => 'Trincomalee'],
            'North Western' => ['Kurunegala' => 'Kurunegala', 'Puttalam' => 'Puttalam'],
            'North Central' => ['Anuradhapura' => 'Anuradhapura', 'Polonnaruwa' => 'Kaduruwela'],
            'Uva' => ['Badulla' => 'Badulla', 'Monaragala' => 'Monaragala'],
            'Sabaragamuwa' => ['Ratnapura' => 'Ratnapura', 'Kegalle' => 'Kegalle'],
        ];

        DB::transaction(function () use ($locations): void {
            foreach ($locations as $provinceName => $districtNames) {
                $province = Province::query()->updateOrCreate(
                    ['slug' => str($provinceName)->slug()->toString()],
                    ['name' => $provinceName],
                );

                foreach ($districtNames as $districtName => $cityName) {
                    $district = District::query()->updateOrCreate(
                        [
                            'province_id' => $province->id,
                            'slug' => str($districtName)->slug()->toString(),
                        ],
                        ['name' => $districtName],
                    );

                    City::query()->firstOrCreate([
                        'district_id' => $district->id,
                        'name' => $cityName,
                    ]);
                }
            }
        });
    }
}
