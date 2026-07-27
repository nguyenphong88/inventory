<?php

namespace Tests\Feature\Inventory;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class InventoryReturnFormLayoutTest extends TestCase
{
    public function test_return_form_keeps_serial_controls_compact_and_text_horizontally_readable(): void
    {
        $source = file_get_contents(resource_path('views/inventory-returns/form.blade.php'));

        $this->assertIsString($source);
        $this->assertStringContainsString('class="return-item-summary"', $source);
        $this->assertStringContainsString('grid-template-columns:18px minmax(0,1fr)', $source);
        $this->assertStringContainsString('.return-serial-grid input[type=checkbox]{width:16px;height:16px;min-width:16px', $source);
        $this->assertStringContainsString('word-break:normal;overflow-wrap:break-word', $source);
        $this->assertStringNotContainsString('overflow-wrap:anywhere', $source);

        $compiled = Blade::compileString($source);
        $this->assertStringContainsString('name="items[', $compiled);
        $this->assertStringContainsString('[serial_number_ids][]"', $compiled);
    }
}
