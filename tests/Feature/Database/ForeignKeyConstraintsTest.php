<?php

namespace Tests\Feature\Database;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ForeignKeyConstraintsTest extends MySqlDatabaseTestCase
{
    public function test_property_images_cannot_reference_a_missing_property(): void
    {
        $this->expectException(QueryException::class);

        DB::table('property_images')->insert([
            'property_id' => 999999999,
            'disk' => 'public',
            'path' => 'orphan.jpg',
            'is_primary' => false,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
