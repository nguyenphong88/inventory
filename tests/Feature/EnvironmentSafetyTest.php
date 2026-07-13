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

    public function test_current_release_changelog_does_not_contain_mojibake(): void
    {
        $version = (string) config('inventory.version');
        $changelog = implode(' ', config('inventory.changelog', [])[$version] ?? []);

        $this->assertNotSame('', $changelog, 'Phiên bản hiện tại phải có nội dung changelog.');

        foreach (['Ã', 'Â', 'Ä', 'Æ', 'áº', 'á»', '�'] as $invalidSequence) {
            $this->assertStringNotContainsString($invalidSequence, $changelog);
        }
    }
}
