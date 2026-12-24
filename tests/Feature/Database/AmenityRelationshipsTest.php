<?php

namespace Tests\Feature\Database;

use App\Models\Amenity;
use Illuminate\Support\Str;
use Tests\Feature\Database\Concerns\CreatesDatabaseRecords;

class AmenityRelationshipsTest extends MySqlDatabaseTestCase
{
    use CreatesDatabaseRecords;

    public function test_property_amenities_support_translations_and_many_to_many_relationships(): void
    {
        $property = $this->createProperty();
        $amenity = Amenity::query()->create([
            'slug' => 'road-access-'.Str::lower(Str::random(8)),
            'group' => 'utilities',
        ]);
        $amenity->translations()->createMany([
            ['locale' => 'en', 'name' => 'Road access'],
            ['locale' => 'ta', 'name' => 'சாலை அணுகல்'],
            ['locale' => 'si', 'name' => 'මාර්ග ප්‍රවේශය'],
        ]);
        $property->amenities()->attach($amenity);

        $this->assertSame($amenity->id, $property->amenities->sole()->id);
        $this->assertSame(
            'சாலை அணுகல்',
            $property->amenities->sole()->translations->firstWhere('locale', 'ta')->name,
        );
        $this->assertSame($property->id, $amenity->properties->sole()->id);
    }
}
