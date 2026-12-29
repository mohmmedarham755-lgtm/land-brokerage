<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        putenv('DB_CONNECTION=mysql');
        putenv('DB_DATABASE=land_brokerage_test');
        putenv('DB_URL=');

        $_ENV['DB_CONNECTION'] = 'mysql';
        $_ENV['DB_DATABASE'] = 'land_brokerage_test';
        $_ENV['DB_URL'] = '';
        $_SERVER['DB_CONNECTION'] = 'mysql';
        $_SERVER['DB_DATABASE'] = 'land_brokerage_test';
        $_SERVER['DB_URL'] = '';

        parent::setUp();
    }
}
