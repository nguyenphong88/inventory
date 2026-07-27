<?php

namespace Tests\Feature;

use App\Http\Controllers\SystemController;
use App\Services\SystemDataResetService;
use Tests\TestCase;

class SystemInfoChangelogTest extends TestCase
{
    public function test_system_information_shows_six_most_recent_changelog_versions(): void
    {
        config()->set('inventory.changelog', collect(range(1, 8))
            ->mapWithKeys(fn (int $version): array => ['1.0.'.$version => ['Thay đổi '.$version]])
            ->all());

        $reset = new class extends SystemDataResetService
        {
            public function counts(): array
            {
                return [];
            }
        };

        $view = app(SystemController::class)->info($reset);
        $changelog = $view->getData()['changelog'];

        $this->assertCount(6, $changelog);
        $this->assertSame(
            ['1.0.1', '1.0.2', '1.0.3', '1.0.4', '1.0.5', '1.0.6'],
            array_keys($changelog)
        );
    }
}
