<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PrintTemplateSettingsFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_trade_template_saves_sanitized_additional_content_and_toggle(): void
    {
        $user = $this->superAdmin();
        $payload = $this->tradePayload([
            'show_additional_content' => '1',
            'print_additional_content_html' => '<p onclick="alert(1)">Điều khoản <strong>bảo hành</strong></p><img src=x onerror=alert(2)>',
        ]);

        $this->actingAs($user)
            ->put(route('templates.update'), $payload)
            ->assertSessionHasNoErrors();

        $this->assertSame('1', DB::table('settings')->where('key', 'show_additional_content')->value('value'));
        $this->assertSame(
            '<p>Điều khoản <strong>bảo hành</strong></p>',
            DB::table('settings')->where('key', 'print_additional_content_html')->value('value'),
        );
    }

    public function test_warranty_template_saves_service_title_and_sanitized_additional_content(): void
    {
        $user = $this->superAdmin();

        $this->actingAs($user)
            ->put(route('warranty-templates.update'), [
                'title_warranty_intake' => 'Phiếu nhận',
                'title_warranty_return' => 'Phiếu trả',
                'title_warranty_rejection' => 'Từ chối bảo hành',
                'title_service_rejection' => 'Từ chối xử lý dịch vụ',
                'warranty_intake_note' => 'Ghi chú nhận',
                'warranty_return_note' => 'Ghi chú trả',
                'warranty_rejection_note' => 'Ghi chú từ chối',
                'show_warranty_additional_content' => '1',
                'warranty_additional_content_html' => '<ul class="x"><li style="color:red">Điều khoản dịch vụ</li></ul><script>alert(1)</script>',
                'warranty_print_font_family' => 'dejavu_sans',
            ])
            ->assertSessionHasNoErrors();

        $settings = DB::table('settings')
            ->whereIn('key', ['title_service_rejection', 'show_warranty_additional_content', 'warranty_additional_content_html'])
            ->pluck('value', 'key');

        $this->assertSame('Từ chối xử lý dịch vụ', $settings['title_service_rejection']);
        $this->assertSame('1', $settings['show_warranty_additional_content']);
        $this->assertSame('<ul><li>Điều khoản dịch vụ</li></ul>', $settings['warranty_additional_content_html']);
    }

    public function test_template_pages_include_scrollable_document_preview_and_additional_content_controls(): void
    {
        $user = $this->superAdmin();

        $this->actingAs($user)
            ->get(route('templates.edit'))
            ->assertOk()
            ->assertSee('name="show_additional_content"', false)
            ->assertSee('id="additional-content-editor"', false)
            ->assertSee('class="panel preview-panel"', false);

        $this->actingAs($user)
            ->get(route('warranty-templates.edit'))
            ->assertOk()
            ->assertSee('name="show_warranty_additional_content"', false)
            ->assertSee('id="warranty-additional-content-editor"', false)
            ->assertSee('value="service_rejection"', false);

        $css = file_get_contents(public_path('css/app.css'));
        $this->assertStringContainsString('.template-editor .preview-panel{overflow-x:auto}', $css);
        $this->assertStringContainsString('.template-editor .print-preview-sheet{width:680px;min-width:680px', $css);
    }

    public function test_trade_template_editor_sanitizes_legacy_header_html_before_rendering(): void
    {
        $user = $this->superAdmin();
        DB::table('settings')->updateOrInsert(
            ['key' => 'print_header_html'],
            [
                'value' => '<span onmouseover="alert(1)">Safe</span><script>alert(2)</script>',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        $this->actingAs($user)
            ->get(route('templates.edit'))
            ->assertOk()
            ->assertSee('<span>Safe</span>', false)
            ->assertDontSee('onmouseover=', false)
            ->assertDontSee('<script>alert(2)</script>', false);
    }

    public function test_print_views_place_sanitized_additional_content_between_notes_and_signatures(): void
    {
        foreach ([
            [resource_path('views/documents/print.blade.php'), "settings['show_notes']", '@if($hasAdditionalContent)', "settings['show_signatures']"],
            [resource_path('views/warranty-cases/print.blade.php'), '<div class="note">', "settings['show_warranty_additional_content']", '<table class="signatures">'],
        ] as [$viewPath, $noteMarker, $additionalMarker, $signatureMarker]) {
            $view = file_get_contents($viewPath);
            $notePosition = strpos($view, $noteMarker);
            $additionalPosition = strpos($view, $additionalMarker);
            $signaturePosition = strpos($view, $signatureMarker);

            $this->assertNotFalse($notePosition);
            $this->assertNotFalse($additionalPosition);
            $this->assertNotFalse($signaturePosition);
            $this->assertGreaterThan($notePosition, $additionalPosition);
            $this->assertGreaterThan($additionalPosition, $signaturePosition);
            $this->assertStringContainsString('PrintRichTextSanitizer::class', $view);
        }

        $features = file_get_contents(public_path('css/features.css'));
        $this->assertStringContainsString(
            '.shipment-row>label:not(.check){display:grid;grid-template-rows:minmax(2.5em,auto) auto',
            $features,
        );
    }

    public function test_trade_print_uses_a_flowing_sheet_when_additional_content_is_enabled(): void
    {
        $view = file_get_contents(resource_path('views/documents/print.blade.php'));

        $this->assertStringContainsString(
            '<div class="sheet sheet-flow">',
            $view,
        );
        $this->assertStringContainsString(
            '.sheet.sheet-flow{display:flex;flex-direction:column;height:auto;max-height:none;min-height:{{ $sheetHeightCss }}mm;overflow:visible;page-break-inside:auto;break-inside:auto}',
            $view,
        );
        $this->assertStringContainsString(
            '.sheet-flow .footer{position:static;margin-top:auto;padding-top:2mm}',
            $view,
        );
        $this->assertStringContainsString(
            '.sheet.sheet-flow{height:auto;max-height:none;min-height:{{ $sheetHeightCss }}mm;overflow:visible}',
            $view,
        );
    }

    private function superAdmin(): User
    {
        $suffix = uniqid();

        return User::query()->create([
            'name' => 'Print Template Admin',
            'email' => "print-template-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
    }

    private function tradePayload(array $overrides = []): array
    {
        return array_merge([
            'print_template' => '2',
            'print_header_html' => '<strong>Cửa hàng</strong>',
            'print_additional_content_html' => '',
            'store_footer' => '',
            'logo_width' => 100,
            'logo_height' => 80,
            'print_margin' => 8,
            'print_font_size' => 10.5,
            'print_font_family' => 'dejavu_sans',
            'creator_label' => 'Người lập phiếu',
            'receiver_label' => 'Người nhận',
            'title_purchase' => 'PHIẾU MUA HÀNG',
            'title_sale' => 'PHIẾU BÁN HÀNG',
            'title_quotation' => 'BÁO GIÁ',
            'title_align' => 'center',
            'title_font_size' => 20,
            'show_col_product' => '1',
            'show_col_category' => '1',
            'show_col_total' => '1',
            'meta_left_width' => 50,
            'meta_right_width' => 50,
            'col_width_product' => 18,
            'col_width_category' => 12,
            'col_width_warranty' => 10,
            'col_width_serial' => 18,
            'col_width_unit' => 8,
            'col_width_quantity' => 7,
            'col_width_unit_price' => 12,
            'col_width_total' => 15,
        ], $overrides);
    }
}
