<?php

namespace Tests\Feature\Inventory;

use Tests\TestCase;

class DocumentSerialCameraVisibilityTest extends TestCase
{
    public function test_serial_camera_controls_are_hidden_on_desktop_and_visible_on_mobile(): void
    {
        $css = file_get_contents(public_path('css/documents-v2.css'));

        $this->assertIsString($css);
        $this->assertMatchesRegularExpression(
            '/\.serial-camera-tools\s*\{\s*display:\s*none;/',
            $css
        );
        $this->assertMatchesRegularExpression(
            '/@media \(max-width: 700px\)\s*\{.*?\.serial-camera-tools\s*\{\s*display:\s*flex;/s',
            $css
        );
    }
}
