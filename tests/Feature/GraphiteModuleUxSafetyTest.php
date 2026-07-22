<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

class GraphiteModuleUxSafetyTest extends TestCase
{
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

        $this->assertSame(3, substr_count($view, 'class="serial-tool-setting"'));
        $this->assertStringContainsString('grid-template-columns: repeat(3, minmax(220px, 1fr));', $styles);
        $this->assertStringContainsString('grid-template-rows: 24px 44px;', $styles);
        $this->assertStringContainsString('height: 44px;', $styles);
    }
}
