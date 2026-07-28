<?php

namespace Tests\Feature;

use Tests\TestCase;

class OperationsV2ConsistencyTest extends TestCase
{
    /**
     * @return list<string>
     */
    private function migratedLegacyViews(): array
    {
        return [
            'products/form.blade.php',
            'products/import.blade.php',
            'products/opening-stock.blade.php',
            'partners/form.blade.php',
            'master-data/form.blade.php',
            'vat-taxes/form.blade.php',
            'warehouses/index.blade.php',
            'warehouses/transfers.blade.php',
            'documents/index.blade.php',
            'documents/show.blade.php',
            'users/index.blade.php',
            'users/form.blade.php',
            'audit/activity.blade.php',
            'audit/logins.blade.php',
            'files/index.blade.php',
            'guide/index.blade.php',
            'templates/edit.blade.php',
        ];
    }

    public function test_all_migrated_legacy_screens_use_the_shared_v2_contract(): void
    {
        foreach ($this->migratedLegacyViews() as $relativePath) {
            $view = file_get_contents(resource_path('views/' . $relativePath));

            $this->assertIsString($view, "Không đọc được view {$relativePath}.");
            $this->assertStringContainsString(
                'graphite-operations-v2.css',
                $view,
                "{$relativePath} phải dùng stylesheet UI V2.",
            );
            $this->assertStringContainsString(
                '<x-v2.page',
                $view,
                "{$relativePath} phải dùng page contract UI V2.",
            );
            $this->assertStringNotContainsString(
                '<style',
                $view,
                "{$relativePath} không được nhúng CSS riêng theo màn hình.",
            );
            $this->assertStringNotContainsString(
                '@media',
                $view,
                "{$relativePath} không được tự định nghĩa breakpoint.",
            );
        }
    }

    public function test_accounting_reports_and_vat_pages_share_the_operations_v2_contract(): void
    {
        $accounting = file_get_contents(resource_path('views/accounting/index.blade.php'));
        $reports = file_get_contents(resource_path('views/reports/index.blade.php'));
        $taxReport = file_get_contents(resource_path('views/tax-reports/index.blade.php'));
        $vatTaxes = file_get_contents(resource_path('views/vat-taxes/index.blade.php'));

        foreach ([$accounting, $reports, $taxReport, $vatTaxes] as $view) {
            $this->assertStringContainsString('graphite-operations-v2.css', $view);
            $this->assertStringContainsString('graphite-operations-v2', $view);
        }

        $this->assertStringContainsString('<x-v2.page', $reports);
        $this->assertStringContainsString('<x-v2.filter-bar', $reports);
        $this->assertStringContainsString('<x-v2.field', $reports);
        $this->assertStringContainsString('<x-v2.panel', $reports);
        $this->assertStringContainsString('<x-v2.responsive-list', $reports);
        $this->assertStringContainsString('class="panel filters tax-report-filters"', $taxReport);
        $this->assertStringContainsString('class="panel mobile-table vat-tax-list"', $vatTaxes);
        $this->assertStringContainsString('data-label="{{ __(\'ui.vat_taxes.name\') }}"', $vatTaxes);
    }

    public function test_operations_v2_constrains_native_date_controls_on_touch_layouts(): void
    {
        $css = file_get_contents(public_path('css/graphite-operations-v2.css'));

        $this->assertStringContainsString('.graphite-operations-v2 input[type="date"]', $css);
        $this->assertStringContainsString('min-inline-size: 0', $css);
        $this->assertStringContainsString('.graphite-tax-reports .tax-report-filters', $css);
        $this->assertStringContainsString('.graphite-vat-taxes .vat-tax-list td.row-actions', $css);
    }

    public function test_shared_mobile_controls_do_not_trigger_safari_auto_zoom(): void
    {
        $css = file_get_contents(public_path('css/app.css'));
        $vi = require lang_path('vi/ui.php');
        $en = require lang_path('en/ui.php');

        $this->assertSame('Báo cáo', $vi['navigation']['reports']);
        $this->assertSame('Reports', $en['navigation']['reports']);
        $this->assertStringContainsString('@media(max-width:700px)', $css);
        $this->assertStringContainsString('input[type="search"]', $css);
        $this->assertStringContainsString('font-size:16px!important', $css);
    }

    public function test_specialist_listing_views_keep_responsive_css_in_shared_stylesheets(): void
    {
        foreach ([
            'products/index.blade.php',
            'master-data/index.blade.php',
            'inventory/index.blade.php',
        ] as $relativePath) {
            $view = file_get_contents(resource_path('views/' . $relativePath));

            $this->assertStringNotContainsString('<style', $view);
            $this->assertStringNotContainsString('@media', $view);
        }

        $catalogCss = file_get_contents(public_path('css/graphite-catalog-v2.css'));
        $inventoryCss = file_get_contents(public_path('css/inventory-v2.css'));

        $this->assertStringContainsString('.product-desktop-table table', $catalogCss);
        $this->assertStringContainsString('.master-mobile-list', $catalogCss);
        $this->assertStringContainsString('.compact-browser .compact-desktop-table', $inventoryCss);
        $this->assertStringContainsString('.compact-browser .compact-mobile-list', $inventoryCss);
        $this->assertStringContainsString('@media(max-width:700px)', $inventoryCss);
        $this->assertStringContainsString('@media(min-width:701px)', $inventoryCss);
    }
}
