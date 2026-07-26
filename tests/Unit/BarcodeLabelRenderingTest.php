<?php

namespace Tests\Unit;

use App\Services\Barcode39;
use InvalidArgumentException;
use Tests\TestCase;

class BarcodeLabelRenderingTest extends TestCase
{
    public function test_barcode_uses_dense_code_128b_with_integer_modules_and_quiet_zones(): void
    {
        $svg = (new Barcode39())->svg('ABC-123');

        $this->assertStringContainsString('width="136" height="62" viewBox="0 0 136 62"', $svg);
        $this->assertStringContainsString('<rect x="12"', $svg);
        $this->assertStringContainsString('preserveAspectRatio="xMidYMid meet"', $svg);
        $this->assertStringNotContainsString('preserveAspectRatio="none"', $svg);
        $this->assertStringContainsString('shape-rendering="crispEdges"', $svg);
        $this->assertStringContainsString('<title>Code 128: ABC-123</title>', $svg);
        $this->assertStringContainsString('<rect width="136" height="62" fill="#fff"/>', $svg);

        preg_match_all('/<rect x="(\d+)" y="2" width="(\d+)" height="58"\/>/', $svg, $bars, PREG_SET_ORDER);
        $this->assertNotEmpty($bars);
        $lastBar = $bars[array_key_last($bars)];
        $this->assertSame(124, (int) $lastBar[1] + (int) $lastBar[2]);
    }

    public function test_barcode_rejects_characters_outside_code_128b(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Barcode39())->svg("ABC\n123");
    }

    public function test_barcode_compacts_numeric_runs_without_changing_serial_value(): void
    {
        $serial = '266925-260726-TCWV';
        $svg = (new Barcode39())->svg($serial);

        $this->assertStringContainsString('width="235" height="62" viewBox="0 0 235 62"', $svg);
        $this->assertStringContainsString('<title>Code 128: '.$serial.'</title>', $svg);
        $this->assertStringContainsString('aria-label="Code 128: '.$serial.'"', $svg);
    }
}
