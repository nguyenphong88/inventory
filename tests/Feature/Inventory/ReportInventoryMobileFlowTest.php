<?php

namespace Tests\Feature\Inventory;

use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportInventoryMobileFlowTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProvider('reportTypes')]
    public function test_shared_report_types_render_mobile_card_contract(string $type): void
    {
        if ($type === 'cashflow') {
            config(['inventory.accounting_enabled' => true]);
        }

        $response = $this->actingAs($this->user($type))
            ->get(route('reports.index', ['type' => $type]));

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/class="[^"]*\breport-page\b[^"]*"/',
            $response->getContent(),
        );
        $response->assertSee('class="report-responsive-table"', false);

        $template = file_get_contents(resource_path('views/reports/index.blade.php'));
        $this->assertIsString($template);
        $this->assertStringContainsString('data-label=', $template);

        $css = file_get_contents(public_path('css/app.css'));
        $this->assertIsString($css);
        $this->assertStringContainsString('.report-page .report-responsive-table td::before', $css);
        $this->assertStringContainsString('@media(max-width:700px)', $css);
    }

    public function test_cashflow_report_is_hidden_and_rejected_when_accounting_is_disabled(): void
    {
        config(['inventory.accounting_enabled' => false]);
        $user = $this->user('accounting-disabled');

        $inventory = $this->actingAs($user)->get(route('reports.index', ['type' => 'inventory']));
        $inventory->assertOk();
        $inventory->assertDontSee(route('reports.index', ['type' => 'cashflow']), false);

        $this->actingAs($user)
            ->get(route('reports.index', ['type' => 'cashflow']))
            ->assertNotFound();
    }

    public function test_inventory_detail_uses_requested_page_size(): void
    {
        $response = $this->actingAs($this->user('pagination'))
            ->get(route('reports.index', ['type' => 'inventory', 'per_page' => 10]));

        $response->assertOk();
        $response->assertViewHas('data', function (array $data): bool {
            return $data['items'] instanceof \Illuminate\Pagination\LengthAwarePaginator
                && $data['items']->perPage() === 10
                && $data['items']->count() <= 10;
        });
        $response->assertSee('name="per_page"', false);
    }

    public function test_inventory_category_filter_uses_selected_subtree_only(): void
    {
        $suffix = uniqid();
        $root = ProductCategory::query()->create(['name' => 'Report Root '.$suffix]);
        $levelOne = ProductCategory::query()->create(['name' => 'Report Level One '.$suffix, 'parent_id' => $root->id]);
        $levelTwo = ProductCategory::query()->create(['name' => 'Report Level Two '.$suffix, 'parent_id' => $levelOne->id]);
        $sibling = ProductCategory::query()->create(['name' => 'Report Sibling '.$suffix, 'parent_id' => $root->id]);

        $unitId = DB::table('units')->insertGetId([
            'name' => 'Report Unit '.$suffix,
            'serial_factor' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $names = [
            'root' => 'Report Product Root '.$suffix,
            'level_one' => 'Report Product Level One '.$suffix,
            'level_two' => 'Report Product Level Two '.$suffix,
            'sibling' => 'Report Product Sibling '.$suffix,
        ];
        foreach ([
            $root->id => $names['root'],
            $levelOne->id => $names['level_one'],
            $levelTwo->id => $names['level_two'],
            $sibling->id => $names['sibling'],
        ] as $categoryId => $name) {
            DB::table('products')->insert([
                'product_category_id' => $categoryId,
                'unit_id' => $unitId,
                'name' => $name,
                'sku' => 'REPORT-'.md5($name),
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $user = $this->user('category');
        $rootResponse = $this->actingAs($user)->get(route('reports.index', [
            'type' => 'inventory',
            'category_id' => $root->id,
        ]));
        $rootResponse->assertOk();
        $rootResponse->assertSee(
            route('reports.index', ['type' => 'inventory', 'category_id' => $levelOne->id])
        );
        foreach ($names as $name) {
            $rootResponse->assertSee($name);
        }

        $branchResponse = $this->actingAs($user)->get(route('reports.index', [
            'type' => 'inventory',
            'category_id' => $levelOne->id,
        ]));
        $branchResponse->assertOk();
        $branchResponse->assertSee($names['level_one']);
        $branchResponse->assertSee($names['level_two']);
        $branchResponse->assertDontSee($names['root']);
        $branchResponse->assertDontSee($names['sibling']);
    }

    public static function reportTypes(): array
    {
        return [
            'inventory' => ['inventory'],
            'cashflow' => ['cashflow'],
            'warranty' => ['warranty'],
        ];
    }

    private function user(string $suffix): User
    {
        return User::query()->create([
            'name' => 'Report Mobile User',
            'email' => 'report-mobile-'.$suffix.'-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
    }
}
