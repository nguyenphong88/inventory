<?php

namespace Tests\Unit;

use App\Services\Barcode39;
use InvalidArgumentException;
use Tests\TestCase;

class BarcodeLabelRenderingTest extends TestCase
{
    public function test_barcode_uses_dense_code_128b_with_ten_module_quiet_zones(): void
    {
        $svg = (new Barcode39())->svg('ABC-123');

        $this->assertStringContainsString('viewBox="0 0 132 62"', $svg);
        $this->assertStringContainsString('<rect x="10"', $svg);
        $this->assertStringContainsString('preserveAspectRatio="none"', $svg);
        $this->assertStringContainsString('shape-rendering="crispEdges"', $svg);
        $this->assertStringContainsString('<title>Code 128: ABC-123</title>', $svg);
    }

    public function test_barcode_rejects_characters_outside_code_128b(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Barcode39())->svg("ABC\n123");
    }
}
