<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class V2AnonymousComponentContractTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function componentContractProvider(): array
    {
        return [
            'page' => ['page', 'v2-page', '$slot'],
            'panel' => ['panel', 'v2-panel', '$slot'],
            'filter bar' => ['filter-bar', 'v2-filter-bar', '$slot'],
            'field' => ['field', 'v2-field', '$slot'],
            'action group' => ['action-group', 'v2-action-group', '$slot'],
            'responsive list' => ['responsive-list', 'v2-responsive-list', '$slot'],
            'empty state' => ['empty-state', 'v2-empty-state', '$slot'],
            'pagination' => ['pagination', 'v2-pagination', '$paginator'],
        ];
    }

    #[DataProvider('componentContractProvider')]
    public function test_v2_anonymous_component_has_stable_root_contract(
        string $component,
        string $rootClass,
        string $contentContract,
    ): void {
        $path = resource_path("views/components/v2/{$component}.blade.php");

        $this->assertFileExists(
            $path,
            "Thiếu anonymous component <x-v2.{$component}>.",
        );

        $markup = file_get_contents($path);

        $this->assertIsString($markup);
        $this->assertStringContainsString(
            $rootClass,
            $markup,
            "<x-v2.{$component}> phải giữ class gốc {$rootClass}.",
        );
        $this->assertStringContainsString(
            '$attributes',
            $markup,
            "<x-v2.{$component}> phải cho phép truyền HTML attributes.",
        );
        $this->assertStringContainsString(
            $contentContract,
            $markup,
            "<x-v2.{$component}> phải hiển thị nội dung theo contract.",
        );
    }

    public function test_v2_components_do_not_embed_page_specific_responsive_css(): void
    {
        foreach (self::componentContractProvider() as [$component]) {
            $markup = file_get_contents(
                resource_path("views/components/v2/{$component}.blade.php"),
            );

            $this->assertStringNotContainsString(
                '<style',
                $markup,
                "<x-v2.{$component}> không được nhúng CSS riêng theo trang.",
            );
            $this->assertStringNotContainsString(
                '@media',
                $markup,
                "<x-v2.{$component}> không được tự định nghĩa breakpoint.",
            );
        }
    }
}
