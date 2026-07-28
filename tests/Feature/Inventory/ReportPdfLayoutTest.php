<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportPdfLayoutTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProvider('reportTypes')]
    public function test_report_pdf_types_render_as_a4_pdf(string $type): void
    {
        if ($type === 'cashflow') {
            config(['inventory.accounting_enabled' => true]);
        }

        $user = User::query()->create([
            'name' => 'Report PDF User',
            'email' => 'report-pdf-'.$type.'-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('reports.pdf', ['type' => $type]));

        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_shared_report_template_does_not_expand_past_the_printable_page(): void
    {
        $template = file_get_contents(resource_path('views/reports/print.blade.php'));

        $this->assertIsString($template);
        $this->assertStringContainsString('@page { size: A4 portrait; margin: 10mm; }', $template);
        $this->assertStringContainsString('.page { margin: 0; padding: 0; }', $template);
        $this->assertStringNotContainsString('padding: 5mm; border: 1px solid #222', $template);
    }

    public static function reportTypes(): array
    {
        return [
            'inventory' => ['inventory'],
            'cashflow' => ['cashflow'],
            'warranty' => ['warranty'],
        ];
    }
}
