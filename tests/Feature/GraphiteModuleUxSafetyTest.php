<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

class GraphiteModuleUxSafetyTest extends TestCase
{
    public function test_primary_modules_opt_in_to_graphite_v2_and_mobile_card_layouts(): void
    {
        $views = [
            'dashboard/index.blade.php' => 'graphite-dashboard',
            'products/index.blade.php' => 'graphite-products',
            'partners/index.blade.php' => 'graphite-partners',
            'prices/index.blade.php' => 'graphite-prices',
            'shipping/index.blade.php' => 'graphite-shipping',
            'accounting/index.blade.php' => 'graphite-accounting',
            'settings/edit.blade.php' => 'graphite-settings',
        ];

        foreach ($views as $path => $class) {
            $this->assertStringContainsString($class, file_get_contents(__DIR__.'/../../resources/views/'.$path));
        }

        $styles = file_get_contents(__DIR__.'/../../public/css/graphite-modules.css');
        $this->assertStringContainsString('@media (max-width: 700px)', $styles);
        $this->assertStringContainsString('.graphite-dashboard', $styles);
        $this->assertStringContainsString('.graphite-catalog', $styles);
        $this->assertStringContainsString('.graphite-shipping', $styles);
        $this->assertStringContainsString('.graphite-accounting', $styles);
    }

    public function test_warranty_quick_customer_action_has_aligned_primary_control(): void
    {
        $view = file_get_contents(__DIR__.'/../../resources/views/warranty-cases/form.blade.php');
        $styles = file_get_contents(__DIR__.'/../../public/css/graphite-modules.css');

        $this->assertStringContainsString('class="warranty-quick-customer-action"', $view);
        $this->assertStringContainsString('class="primary" id="open-quick-customer"', $view);
        $this->assertStringContainsString('grid-template-rows: 24px 44px;', $styles);
        $this->assertStringContainsString('.warranty-quick-customer-action #open-quick-customer', $styles);
        $this->assertStringContainsString('background: var(--gm-accent);', $styles);
    }

    public function test_serial_tool_settings_share_label_and_control_rows(): void
    {
        $view = file_get_contents(__DIR__.'/../../resources/views/serials/index.blade.php');
        $styles = file_get_contents(__DIR__.'/../../public/css/graphite-modules.css');

        $this->assertSame(4, substr_count($view, 'class="serial-tool-setting"'));
        $this->assertStringContainsString('grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));', $styles);
        $this->assertStringContainsString('grid-template-rows: 24px 44px;', $styles);
        $this->assertStringContainsString('height: 44px;', $styles);
    }

    public function test_mobile_edit_and_delete_actions_share_the_same_height(): void
    {
        $styles = file_get_contents(__DIR__.'/../../public/css/graphite-catalog-v2.css');

        $this->assertStringContainsString('.graphite-master-data .master-mobile-actions > form,', $styles);
        $this->assertStringContainsString('.graphite-partners .partner-mobile-actions > form {', $styles);
        $this->assertStringContainsString('.graphite-partners .partner-mobile-actions .partner-icon-button {', $styles);
        $this->assertStringContainsString('min-height: 44px;', $styles);
        $this->assertStringContainsString('height: 44px;', $styles);
    }
}
