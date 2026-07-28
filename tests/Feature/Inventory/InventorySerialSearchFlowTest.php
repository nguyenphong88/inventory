<?php

namespace Tests\Feature\Inventory;

use App\Http\Controllers\InventoryController;
use App\Models\SerialNumber;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

if (! class_exists(InventoryController::class, false)) {
    require_once dirname(__DIR__, 3).'/app/Http/Controllers/InventoryController.php';
}

class InventorySerialSearchFlowTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    private int $warehouseId;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inventory.warehouses_enabled' => true]);
        view()->getFinder()->setPaths([dirname(__DIR__, 3).'/resources/views']);
        $this->warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');
        $this->unitId = DB::table('units')->insertGetId([
            'name' => 'Đơn vị kiểm tra tồn kho '.uniqid(),
            'serial_factor' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->user = User::query()->create([
            'name' => 'Người kiểm tra tồn kho',
            'email' => 'inventory-search-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
        $this->actingAs($this->user);
        view()->share('errors', new ViewErrorBag);
    }

    public function test_product_name_and_sku_search_keep_working(): void
    {
        $nameProductId = $this->createProduct('Máy tính tìm theo tên', 'SKU-NAME-'.uniqid());
        $skuProductId = $this->createProduct('Sản phẩm tìm theo SKU', 'SPECIAL-SKU-'.uniqid());

        $nameResults = $this->inventoryIndex(['q' => 'Máy tính tìm theo tên'])->getData()['products'];
        $this->assertTrue($nameResults->contains('id', $nameProductId));

        $sku = (string) DB::table('products')->where('id', $skuProductId)->value('sku');
        $skuResults = $this->inventoryIndex(['q' => $sku])->getData()['products'];
        $this->assertTrue($skuResults->contains('id', $skuProductId));

        $this->assertNotSame($nameProductId, $skuProductId);
    }

    public function test_category_filter_uses_selected_subtree_for_products_and_totals(): void
    {
        $suffix = uniqid();
        $rootId = $this->createCategory('CPU '.$suffix);
        $levelOneId = $this->createCategory('CPU L1 '.$suffix, $rootId);
        $levelTwoId = $this->createCategory('CPU L2 '.$suffix, $levelOneId);
        $siblingId = $this->createCategory('Outside sibling '.$suffix);

        $rootProduct = $this->createProduct('CPU root '.$suffix, 'CPU-ROOT-'.$suffix, $rootId);
        $levelOneProduct = $this->createProduct('CPU L1 '.$suffix, 'CPU-L1-'.$suffix, $levelOneId);
        $levelTwoProduct = $this->createProduct('CPU L2 '.$suffix, 'CPU-L2-'.$suffix, $levelTwoId);
        $siblingProduct = $this->createProduct('Outside '.$suffix, 'OUTSIDE-'.$suffix, $siblingId);

        $rootData = $this->inventoryIndex(['category_id' => $rootId])->getData();
        $this->assertEqualsCanonicalizing(
            [$rootProduct, $levelOneProduct, $levelTwoProduct],
            $rootData['products']->getCollection()->pluck('id')->all(),
        );
        $this->assertFalse($rootData['products']->getCollection()->contains('id', $siblingProduct));
        $this->assertSame(3, $rootData['products']->total());
        $this->assertSame(3, $rootData['categoryTotals']->total());

        $levelOneData = $this->inventoryIndex(['category_id' => $levelOneId])->getData();
        $this->assertEqualsCanonicalizing(
            [$levelOneProduct, $levelTwoProduct],
            $levelOneData['products']->getCollection()->pluck('id')->all(),
        );
        $this->assertSame(2, $levelOneData['products']->total());
        $this->assertSame(2, $levelOneData['categoryTotals']->total());

        $levelTwoData = $this->inventoryIndex(['category_id' => $levelTwoId])->getData();
        $this->assertSame([$levelTwoProduct], $levelTwoData['products']->getCollection()->pluck('id')->all());
        $this->assertSame(1, $levelTwoData['products']->total());
        $this->assertSame(1, $levelTwoData['categoryTotals']->total());
    }

    public function test_category_total_cards_preserve_filters_and_show_active_state(): void
    {
        $suffix = uniqid();
        $rootId = $this->createCategory('Card root '.$suffix);
        $childId = $this->createCategory('Card child '.$suffix, $rootId);
        $rootProductId = $this->createProduct('Card root product '.$suffix, 'CARD-ROOT-'.$suffix, $rootId);
        $this->createProduct('Card child product '.$suffix, 'CARD-CHILD-'.$suffix, $childId);

        $response = $this->inventoryIndex([
            'q' => $suffix,
            'category_id' => $rootId,
            'stock_status' => 'out',
            'per_page' => 50,
            'category_per_page' => 12,
            'selected_product_id' => $rootProductId,
        ]);
        $html = $response->render();

        $this->assertStringContainsString('data-category-id="'.$rootId.'"', $html);
        $this->assertMatchesRegularExpression(
            '/class="inventory-category-card is-active"[^>]+data-category-id="'.$rootId.'"[^>]+aria-current="page"/',
            $html,
        );
        $this->assertSame(
            [$rootId, $childId],
            $response->getData()['categoryTotals']->getCollection()->pluck('category_id')->sort()->values()->all(),
        );
        $this->assertSame(1, preg_match(
            '/<a\s+class="inventory-category-card[^"]*"\s+href="([^"]+)"\s+data-category-id="'.$childId.'"/',
            $html,
            $matches,
        ));
        parse_str((string) parse_url(html_entity_decode($matches[1]), PHP_URL_QUERY), $query);
        $this->assertSame($suffix, $query['q']);
        $this->assertSame((string) $this->warehouseId, (string) $query['warehouse_id']);
        $this->assertSame('out', $query['stock_status']);
        $this->assertSame('50', (string) $query['per_page']);
        $this->assertSame('12', (string) $query['category_per_page']);
        $this->assertSame((string) $childId, (string) $query['category_id']);
        $this->assertArrayNotHasKey('selected_product_id', $query);
    }

    public function test_partial_serial_search_is_paginated_and_escapes_highlighted_output(): void
    {
        $productId = $this->createProduct('Sản phẩm chứa serial', 'SERIAL-PRODUCT-'.uniqid());
        $now = now();
        $rows = [];
        for ($index = 0; $index < 22; $index++) {
            $rows[] = [
                'product_id' => $productId,
                'warehouse_id' => $this->warehouseId,
                'serial' => $index === 0 ? 'AB!<script>alert(1)</script>' : sprintf('AB-MATCH-%02d-%s', $index, uniqid()),
                'condition' => 'new',
                'status' => 'available',
                'received_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('serial_numbers')->insert($rows);

        $response = $this->inventoryIndex(['q' => 'AB']);
        $xssHtml = $this->inventoryIndex(['q' => 'script'])->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $xssHtml);
        $this->assertStringContainsString('&lt;<mark>script</mark>&gt;alert(1)&lt;/script&gt;', $xssHtml);
        $this->assertSame(22, $response->getData()['serialMatches']->total());
        $this->assertCount(20, $response->getData()['serialMatches']->items());
    }

    public function test_exact_serial_search_redirects_to_serial_detail(): void
    {
        $productId = $this->createProduct('Sản phẩm serial chính xác', 'EXACT-PRODUCT-'.uniqid());
        $serialId = $this->createSerial($productId, 'EXACT-SERIAL-'.uniqid());
        $serial = (string) DB::table('serial_numbers')->where('id', $serialId)->value('serial');

        $response = $this->inventoryIndex(['q' => $serial]);

        $this->assertSame(route('inventory.serial.show', $serialId), $response->getTargetUrl());
    }

    public function test_inventory_master_detail_uses_requested_product_and_scoped_preview_data(): void
    {
        $firstProductId = $this->createProduct('Sản phẩm danh sách '.uniqid(), 'MASTER-FIRST-'.uniqid());
        $selectedProductId = $this->createProduct('Sản phẩm được chọn '.uniqid(), 'MASTER-SELECTED-'.uniqid());
        $selectedSerialId = $this->createSerial($selectedProductId, 'MASTER-SERIAL-'.uniqid());

        $response = $this->inventoryIndex(['selected_product_id' => $selectedProductId]);
        $data = $response->getData();
        $html = $response->render();

        $this->assertSame($selectedProductId, $data['selectedProduct']->id);
        $this->assertTrue($data['selectedSerials']->contains('id', $selectedSerialId));
        $this->assertFalse($data['selectedSerials']->contains('product_id', $firstProductId));
        $this->assertStringContainsString('inventory-workspace', $html);
        $this->assertStringContainsString('/css/inventory-v2.css?v=', $html);
        $this->assertStringContainsString('data-inventory-panel="serials"', $html);
        $this->assertStringContainsString(route('inventory.show', [$selectedProductId, 'warehouse_id' => $this->warehouseId]), $html);
    }

    public function test_serial_detail_shows_product_warehouse_and_stock_flow(): void
    {
        $productId = $this->createProduct('Sản phẩm chi tiết serial', 'DETAIL-PRODUCT-'.uniqid());
        $serialId = $this->createSerial($productId, 'DETAIL-SERIAL-'.uniqid());

        $html = app(InventoryController::class)
            ->serialShow(SerialNumber::query()->findOrFail($serialId))
            ->render();

        $this->assertStringContainsString('Sản phẩm chi tiết serial', $html);
        $this->assertStringContainsString('Nhập', $html);
        $this->assertStringContainsString('Xuất', $html);
        $this->assertStringContainsString('Tồn', $html);
        $this->assertStringContainsString('/css/inventory-v2.css?v=', $html);
        $this->assertStringContainsString(__('ui.inventory_page.purchase_warranty'), $html);
        $this->assertStringContainsString(__('ui.inventory_page.purchase_warranty_none'), $html);
    }

    private function createCategory(string $name, ?int $parentId = null): int
    {
        return DB::table('product_categories')->insertGetId([
            'parent_id' => $parentId,
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createProduct(string $name, string $sku, ?int $categoryId = null): int
    {
        return DB::table('products')->insertGetId([
            'product_category_id' => $categoryId,
            'unit_id' => $this->unitId,
            'name' => $name,
            'sku' => $sku,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createSerial(int $productId, string $serial): int
    {
        return DB::table('serial_numbers')->insertGetId([
            'product_id' => $productId,
            'warehouse_id' => $this->warehouseId,
            'serial' => $serial,
            'condition' => 'new',
            'status' => 'available',
            'received_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function inventoryIndex(array $query): mixed
    {
        $request = Request::create('/inventory', 'GET', $query + ['warehouse_id' => $this->warehouseId]);
        $request->setUserResolver(fn (): User => $this->user);
        app()->instance('request', $request);

        return app(InventoryController::class)->index($request);
    }
}
