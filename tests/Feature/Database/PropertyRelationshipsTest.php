<?php

namespace Tests\Feature\Database;

use App\Models\User;
use Illuminate\Support\Str;
use Tests\Feature\Database\Concerns\CreatesDatabaseRecords;

class PropertyRelationshipsTest extends MySqlDatabaseTestCase
{
    use CreatesDatabaseRecords;

    public function test_properties_have_multiple_images(): void
    {
        $property = $this->createProperty();
        $firstImage = $property->images()->create([
            'path' => Str::uuid().'.jpg',
            'is_primary' => true,
        ]);
        $secondImage = $property->images()->create([
            'path' => Str::uuid().'.jpg',
        ]);

        $this->assertSame(2, $property->images()->count());
        $this->assertSame($property->id, $firstImage->property->id);
        $this->assertSame($property->id, $secondImage->property->id);
    }

    public function test_users_and_properties_have_a_many_to_many_favorites_relationship(): void
    {
        $property = $this->createProperty();
        $user = User::factory()->create();

        $user->favoriteProperties()->attach($property);

        $this->assertSame($property->id, $user->favoriteProperties->sole()->id);
        $this->assertSame($user->id, $property->favoritedBy->sole()->id);
    }
}
