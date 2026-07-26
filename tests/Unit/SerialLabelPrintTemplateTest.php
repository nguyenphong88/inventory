<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\SerialBatch;
use Tests\TestCase;

class SerialLabelPrintTemplateTest extends TestCase
{
    public function test_qr_labels_keep_the_standard_four_module_quiet_zone(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/SerialToolController.php'));

        $this->assertStringContainsString('new RendererStyle(256, 4)', $controller);
        $this->assertStringNotContainsString('new RendererStyle(180, 1)', $controller);
        $this->assertStringContainsString("\$request->query('type', \$batch->label_type)", $controller);
        $this->assertStringContainsString("\$labelType === 'qr'", $controller);
    }

    public function test_print_preview_uses_the_selected_physical_label_size_and_code_type(): void
    {
        $this->app->setLocale('vi');

        $batch = new SerialBatch([
            'label_type' => 'qr',
            'label_size' => 'small',
            'serials' => ['SERIAL-001'],
        ]);
        $batch->setRelation('product', new Product([
            'name' => 'NVMe kiểm thử',
            'sku' => 'NVME-TEST',
        ]));

        $html = view('serials.print', [
            'batch' => $batch,
            'labelSize' => 'small',
            'labelType' => 'qr',
            'labels' => [[
                'serial' => 'SERIAL-001',
                'svg' => '<svg viewBox="0 0 256 256"></svg>',
            ]],
        ])->render();

        $this->assertStringContainsString('<body class="label-size-small">', $html);
        $this->assertStringContainsString('<div class="label label-qr">', $html);
        $this->assertStringContainsString('.label-barcode svg {', $html);
        $this->assertStringContainsString('width: 100%;', $html);
        $this->assertStringContainsString('height: auto;', $html);
        $this->assertStringContainsString('width: 100mm;', $html);
        $this->assertStringContainsString('grid-template-columns: 100mm;', $html);
        $this->assertStringContainsString('<select id="label-type" name="type"', $html);
        $this->assertStringContainsString(
            '<option value="qr" selected>'.__('ui.serial_tools.label_qr').'</option>',
            $html
        );
        $this->assertStringContainsString('width: 45mm;', $html);
        $this->assertStringContainsString('height: 20mm;', $html);
        $this->assertStringContainsString('max-width: none;', $html);
        $this->assertStringNotContainsString('height: 7mm;', $html);
        $this->assertStringNotContainsString('height: 14mm;', $html);
        $this->assertStringNotContainsString('width: 41mm;', $html);
        $this->assertStringNotContainsString('width: 56mm;', $html);
        $this->assertStringNotContainsString('width: 76mm;', $html);
        $this->assertStringContainsString(
            '<option value="small" selected>'.__('ui.serial_tools.label_size_small_short').'</option>',
            $html
        );
    }
}
