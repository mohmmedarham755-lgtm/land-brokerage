<?php

namespace Tests\Feature\Database;

use App\Models\WebsiteSetting;

class ReferenceDataSeederTest extends MySqlDatabaseTestCase
{
    public function test_reference_seeders_are_repeatable_without_creating_sample_users(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('permissions', 10);
        $this->assertDatabaseCount('provinces', 9);
        $this->assertDatabaseCount('districts', 25);
        $this->assertDatabaseCount('cities', 25);
        $this->assertDatabaseCount('property_categories', 6);
        $this->assertDatabaseCount('website_settings', 5);
        $this->assertDatabaseCount('users', 0);

        $this->assertSame(
            'LKR',
            WebsiteSetting::query()->where('key', 'site.currency')->sole()->value,
        );
    }
}
