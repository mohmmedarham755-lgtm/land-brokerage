<?php

namespace Tests\Feature\Database;

use Tests\Feature\Database\Concerns\CreatesDatabaseRecords;

class PropertyTranslationTest extends MySqlDatabaseTestCase
{
    use CreatesDatabaseRecords;

    public function test_property_translations_are_related_by_locale(): void
    {
        $property = $this->createProperty();
        $property->translations()->createMany([
            [
                'locale' => 'en',
                'title' => 'English title',
                'description' => 'English description',
            ],
            [
                'locale' => 'ta',
                'title' => 'தமிழ் தலைப்பு',
                'description' => 'தமிழ் விளக்கம்',
            ],
            [
                'locale' => 'si',
                'title' => 'සිංහල මාතෘකාව',
                'description' => 'සිංහල විස්තරය',
            ],
        ]);

        $this->assertSame(3, $property->translations()->count());
        $this->assertSame(
            'தமிழ் தலைப்பு',
            $property->translations()->where('locale', 'ta')->sole()->title,
        );
    }
}
