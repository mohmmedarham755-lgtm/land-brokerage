<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

abstract class MySqlDatabaseTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('land_brokerage_test', DB::connection()->getDatabaseName());
        $this->assertNotSame('land_brokerage_db', DB::connection()->getDatabaseName());
    }
}
