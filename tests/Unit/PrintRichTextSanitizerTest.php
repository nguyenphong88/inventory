<?php

namespace Tests\Unit;

use App\Services\PrintRichTextSanitizer;
use PHPUnit\Framework\TestCase;

class PrintRichTextSanitizerTest extends TestCase
{
    public function test_it_keeps_supported_formatting_and_removes_executable_markup(): void
    {
        $html = '<p onclick="alert(1)">Điều khoản <strong>quan trọng</strong></p>'
            .'<script>alert(2)</script><a href="javascript:alert(3)">liên kết</a>'
            .'<ul class="unsafe"><li style="color:red">Mục 1</li></ul>';

        $sanitized = (new PrintRichTextSanitizer())->sanitize($html);

        $this->assertSame(
            '<p>Điều khoản <strong>quan trọng</strong></p>liên kết<ul><li>Mục 1</li></ul>',
            $sanitized,
        );
        $this->assertStringNotContainsString('onclick', $sanitized);
        $this->assertStringNotContainsString('javascript:', $sanitized);
    }
}
