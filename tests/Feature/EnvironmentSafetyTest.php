<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnvironmentSafetyTest extends TestCase
{
    public function test_suite_uses_isolated_mysql_database(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('inventory_testing', DB::connection()->getDatabaseName());
    }
}
