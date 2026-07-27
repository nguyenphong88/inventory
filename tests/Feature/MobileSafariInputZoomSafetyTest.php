<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileSafariInputZoomSafetyTest extends TestCase
{
    public function test_touch_device_text_controls_prevent_safari_focus_zoom_without_disabling_user_zoom(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $css = file_get_contents(public_path('css/app.css'));

        $this->assertStringContainsString(
            'width=device-width,initial-scale=1,viewport-fit=cover',
            $layout
        );
        $this->assertStringNotContainsString('user-scalable=no', $layout);
        $this->assertStringNotContainsString('maximum-scale', $layout);

        $this->assertStringContainsString(
            '@media(max-width:1024px) and (hover:none) and (pointer:coarse)',
            $css
        );
        $this->assertStringContainsString('input[type="search"]', $css);
        $this->assertStringContainsString('select,', $css);
        $this->assertStringContainsString('textarea {', $css);
        $this->assertMatchesRegularExpression(
            '/@media\(max-width:1024px\) and \(hover:none\) and \(pointer:coarse\)\{.*?font-size:16px!important;/s',
            $css
        );
    }
}
