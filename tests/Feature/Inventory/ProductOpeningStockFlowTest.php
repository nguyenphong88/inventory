<?php

namespace Tests\Feature\Inventory;

use App\Http\Controllers\ProductController;
use App\Http\Middleware\EnsureCurrentSession;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductOpeningStockFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'inventory.warehouses_enabled' => true,
            'inventory.used_goods_enabled' => true,
        ]);
    }

    public function test_product_creation_requires_category_and_unit(): void
    {
        $fixture = $this->fixture();
        $name = 'Required Relations '.uniqid();

        try {
            $this->storeProduct($fixture['user'], [
                'name' => $name,
                'sku' => 'REQUIRED-'.uniqid(),
            ]);
            $this->fail('Product creation should require a category and unit.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product_category_id', $exception->errors());
            $this->assertArrayHasKey('unit_id', $exception->errors());
        }

        $this->assertDatabaseMissing('products', ['name' => $name]);
    }

    public function test_manual_sku_is_preserved_and_must_be_unique(): void
    {
        $fixture = $this->fixture();
        $sku = 'MANUAL-'.uniqid();
        $firstName = 'Manual SKU Product '.uniqid();

        $this->storeProduct($fixture['user'], $this->productPayload($fixture, $firstName, $sku));

        $this->assertDatabaseHas('products', ['name' => $firstName, 'sku' => $sku]);

        $duplicateName = 'Duplicate SKU Product '.uniqid();
        try {
            $this->storeProduct($fixture['user'], $this->productPayload($fixture, $duplicateName, $sku));
            $this->fail('Product creation should reject a duplicate manually entered SKU.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('sku', $exception->errors());
        }

        $this->assertDatabaseMissing('products', ['name' => $duplicateName]);
        $this->assertSame(1, DB::table('products')->where('sku', $sku)->count());
    }

    public function test_blank_sku_is_generated_and_is_unique(): void
    {
        $fixture = $this->fixture();
        $firstName = 'Generated SKU Product A '.uniqid();
        $secondName = 'Generated SKU Product B '.uniqid();

        $this->storeProduct($fixture['user'], $this->productPayload($fixture, $firstName, ''));
        $this->storeProduct($fixture['user'], $this->productPayload($fixture, $secondName, ''));

        $firstSku = (string) DB::table('products')->where('name', $firstName)->value('sku');
        $secondSku = (string) DB::table('products')->where('name', $secondName)->value('sku');

        $this->assertMatchesRegularExpression('/^SP-\d{8}-\d{4}$/', $firstSku);
        $this->assertMatchesRegularExpression('/^SP-\d{8}-\d{4}$/', $secondSku);
        $this->assertNotSame($firstSku, $secondSku);
        $this->assertSame(1, DB::table('products')->where('sku', $firstSku)->count());
        $this->assertSame(1, DB::table('products')->where('sku', $secondSku)->count());
    }

    public function test_legacy_product_opening_stock_rejects_quantity_above_two_hundred(): void
    {
        $fixture = $this->fixture();
        $name = 'Legacy opening limit '.uniqid();

        try {
            $this->storeProduct($fixture['user'], $this->productPayload($fixture, $name, 'LEGACY-LIMIT-'.uniqid()) + [
                'opening_stock' => 201,
            ]);
            $this->fail('Legacy opening stock should reject quantities above 200.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('opening_stock', $exception->errors());
            $this->assertStringContainsString('200', $exception->errors()['opening_stock'][0]);
        }

        $this->assertDatabaseMissing('products', ['name' => $name]);
    }

    public function test_opening_stock_can_be_recorded_without_serials(): void
    {
        $fixture = $this->fixture();
        $reference = 'OPENING-WITHOUT-SERIAL-'.uniqid();

        $this->storeOpeningStock($fixture['user'], [[
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'quantity' => 5,
            'unit_cost' => 125000,
            'condition' => 'new',
            'serials' => '',
            'note' => $reference,
        ]]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'user_id' => $fixture['user']->getKey(),
            'type' => 'opening',
            'condition' => 'new',
            'quantity_delta' => 5,
            'unit_cost' => 125000,
            'reference' => $reference,
        ]);
        $this->assertSame(0, DB::table('serial_numbers')->where('product_id', $fixture['product_id'])->count());
    }

    public function test_opening_stock_rejects_partial_serial_count_when_serials_are_provided(): void
    {
        $fixture = $this->fixture();

        try {
            $this->storeOpeningStock($fixture['user'], [[
                'product_id' => $fixture['product_id'],
                'warehouse_id' => $fixture['warehouse_id'],
                'quantity' => 2,
                'unit_cost' => 100,
                'condition' => 'new',
                'serials' => 'PARTIAL-SERIAL-'.uniqid(),
                'note' => 'OPENING-PARTIAL-'.uniqid(),
            ]]);
            $this->fail('Opening stock should reject a partial serial count.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('rows', $exception->errors());
        }
    }

    public function test_opening_stock_rejects_quantity_and_unit_cost_above_input_limits(): void
    {
        $fixture = $this->fixture();

        foreach ([
            ['quantity' => 201, 'unit_cost' => 999999999],
            ['quantity' => 1, 'unit_cost' => 1000000000],
        ] as $limits) {
            try {
                $this->storeOpeningStock($fixture['user'], [[
                    'product_id' => $fixture['product_id'],
                    'warehouse_id' => $fixture['warehouse_id'],
                    'condition' => 'new',
                    'serials' => '',
                    ...$limits,
                ]]);
                $this->fail('Opening stock should reject values above the input limits.');
            } catch (ValidationException $exception) {
                $field = $limits['quantity'] > 200 ? 'rows.0.quantity' : 'rows.0.unit_cost';
                $this->assertArrayHasKey($field, $exception->errors());
                $this->assertStringContainsString($field === 'rows.0.quantity' ? '200' : '999.999.999', $exception->errors()[$field][0]);
            }
        }
    }

    public function test_opening_stock_page_compiles_product_autocomplete_without_blade_parse_error(): void
    {
        $source = file_get_contents(resource_path('views/products/opening-stock.blade.php'));
        $compiled = app('blade.compiler')->compileString($source);

        $this->assertStringContainsString('opening-stock-form', $compiled);
        $this->assertStringContainsString('enhanceProductSearch', $compiled);
        $this->assertStringContainsString('product_search_placeholder', $compiled);
        $this->assertStringContainsString('opening-stock-row-header', $compiled);
        $this->assertStringContainsString('opening-stock-form-actions', $compiled);
        $this->assertStringContainsString('max="200"', $compiled);
        $this->assertStringContainsString('999999999', $compiled);

        $features = file_get_contents(public_path('css/features.css'));
        $app = file_get_contents(public_path('css/app.css'));
        foreach ([$features, $app] as $css) {
            $this->assertStringContainsString('.opening-stock-row-header', $css);
            $this->assertStringContainsString('@media(max-width:1100px){.opening-fast-entry{grid-template-columns:1fr}', $css);
            $this->assertStringContainsString('.opening-stock-form-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))', $css);
        }
    }

    public function test_opening_stock_serials_are_only_normalized_at_input_boundaries(): void
    {
        $source = file_get_contents(resource_path('views/products/opening-stock.blade.php'));

        $this->assertStringContainsString("split(/[\\r\\n,]+/)", $source);
        $this->assertStringContainsString("event.inputType==='insertLineBreak'||event.data===','", $source);
        $this->assertStringContainsString("serialField.addEventListener('blur'", $source);
        $this->assertStringContainsString("form.querySelectorAll('.opening-serials').forEach(normalizeSerials)", $source);
        $this->assertStringNotContainsString(
            "row.querySelector('.opening-serials').oninput=event=>{normalizeSerials(event.target)",
            $source,
        );
    }

    public function test_opening_stock_mobile_camera_reuses_the_shared_scanner(): void
    {
        $source = file_get_contents(resource_path('views/products/opening-stock.blade.php'));
        $compiled = app('blade.compiler')->compileString($source);
        $v2Css = file_get_contents(public_path('css/graphite-operations-v2.css'));

        $this->assertStringContainsString('opening-serial-camera', $compiled);
        $this->assertStringContainsString('Quét QR hoặc barcode bằng camera', $compiled);
        $this->assertStringContainsString('window.InventoryMobileCodeScanner?.attach({', $compiled);
        $this->assertStringContainsString("title:'Quét serial bằng camera'", $compiled);
        $this->assertStringContainsString('onScan:value=>addScannedSerial(row,value)', $compiled);
        $this->assertStringContainsString("status:'duplicate'", $compiled);
        $this->assertStringContainsString("status:'success'", $compiled);
        $this->assertStringContainsString('value.toLocaleLowerCase()', $compiled);
        $this->assertStringContainsString('keepOpen:true', $compiled);
        $this->assertStringNotContainsString("if(existing.has(value)){\n            beep();", $source);
        $this->assertStringContainsString('openingScanners.forEach(scanner=>scanner.stop())', $compiled);
        $this->assertStringContainsString('@media (max-width: 700px)', $v2Css);
        $this->assertMatchesRegularExpression(
            '/\.graphite-operations-v2 \.opening-serial-camera\s*\{\s*display:\s*none !important;/',
            $v2Css,
        );
        $this->assertMatchesRegularExpression(
            '/@media \(max-width:\s*700px\).*?\.graphite-operations-v2 \.opening-serial-camera\s*\{.*?display:\s*inline-grid !important;/s',
            $v2Css,
        );
        $this->assertStringNotContainsString('<style', $source);
        $this->assertStringNotContainsString('navigator.mediaDevices.getUserMedia', $source);
    }

    public function test_opening_stock_page_restores_rows_after_validation_error(): void
    {
        $this->withoutMiddleware(EnsureCurrentSession::class);
        URL::forceRootUrl('http://localhost');
        $fixture = $this->fixture();
        $oldRows = [[
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'quantity' => 0,
            'unit_cost' => 250000,
            'condition' => 'used',
            'serials' => "RESTORED-SERIAL-A\nRESTORED-SERIAL-B",
            'note' => 'Nội dung cần được giữ lại',
        ]];

        $this->actingAs($fixture['user'])
            ->from('/products-opening-stock')
            ->post('/products-opening-stock', ['rows' => $oldRows])
            ->assertRedirect('/products-opening-stock')
            ->assertSessionHasErrors('rows.0.quantity');

        $response = $this
            ->get('/products-opening-stock');

        $response->assertOk();
        $response->assertSee('const openingRows =', false);
        $response->assertSee('RESTORED-SERIAL-A', false);
        $response->assertSee(trim((string) json_encode('Nội dung cần được giữ lại'), '"'), false);
    }

    public function test_opening_stock_keeps_quantity_warehouse_condition_serials_and_movement_consistent(): void
    {
        $fixture = $this->fixture();
        $reference = 'OPENING-CONSISTENT-'.uniqid();
        $serialA = 'OPENING-SERIAL-A-'.uniqid();
        $serialB = 'OPENING-SERIAL-B-'.uniqid();

        $this->storeOpeningStock($fixture['user'], [[
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'quantity' => 2,
            'unit_cost' => 250000,
            'condition' => 'used',
            'serials' => $serialA."\n".$serialB,
            'note' => $reference,
        ]]);

        $movement = DB::table('stock_movements')->where('reference', $reference)->sole();
        $this->assertSame($fixture['product_id'], (int) $movement->product_id);
        $this->assertSame($fixture['warehouse_id'], (int) $movement->warehouse_id);
        $this->assertSame(2, (int) $movement->quantity_delta);
        $this->assertSame('used', $movement->condition);
        $this->assertSame(250000, (int) $movement->unit_cost);

        foreach ([$serialA, $serialB] as $serial) {
            $this->assertDatabaseHas('serial_numbers', [
                'product_id' => $fixture['product_id'],
                'warehouse_id' => $fixture['warehouse_id'],
                'serial' => $serial,
                'condition' => 'used',
                'status' => 'available',
            ]);
        }
        $this->assertSame(2, DB::table('serial_numbers')->whereIn('serial', [$serialA, $serialB])->count());
    }

    public function test_opening_stock_rejects_case_insensitive_duplicate_serials_across_rows(): void
    {
        $fixture = $this->fixture();
        $serial = 'REQUEST-DUPLICATE-'.uniqid();

        try {
            $this->storeOpeningStock($fixture['user'], [
                [
                    'product_id' => $fixture['product_id'],
                    'warehouse_id' => $fixture['warehouse_id'],
                    'quantity' => 1,
                    'condition' => 'new',
                    'serials' => strtolower($serial),
                ],
                [
                    'product_id' => $fixture['product_id'],
                    'warehouse_id' => $fixture['warehouse_id'],
                    'quantity' => 1,
                    'condition' => 'used',
                    'serials' => strtoupper($serial),
                ],
            ]);
            $this->fail('Opening stock should reject duplicate serials across request rows.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('rows', $exception->errors());
        }

        $this->assertSame(0, DB::table('serial_numbers')->whereRaw('LOWER(serial) = ?', [strtolower($serial)])->count());
    }

    public function test_opening_stock_rejects_duplicate_product_warehouse_and_condition_rows(): void
    {
        $fixture = $this->fixture();

        try {
            $this->storeOpeningStock($fixture['user'], [
                [
                    'product_id' => $fixture['product_id'],
                    'warehouse_id' => $fixture['warehouse_id'],
                    'quantity' => 1,
                    'condition' => 'new',
                    'serials' => '',
                ],
                [
                    'product_id' => $fixture['product_id'],
                    'warehouse_id' => $fixture['warehouse_id'],
                    'quantity' => 2,
                    'condition' => 'new',
                    'serials' => '',
                ],
            ]);
            $this->fail('Opening stock should reject duplicate composite rows.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('rows', $exception->errors());
        }

        $this->assertSame(0, DB::table('stock_movements')->where('product_id', $fixture['product_id'])->count());
    }

    public function test_opening_stock_allows_same_product_for_different_warehouse_or_condition(): void
    {
        $fixture = $this->fixture();
        $otherWarehouseId = $this->createWarehouse('Other Opening Warehouse '.uniqid());

        $this->storeOpeningStock($fixture['user'], [
            [
                'product_id' => $fixture['product_id'],
                'warehouse_id' => $fixture['warehouse_id'],
                'quantity' => 1,
                'condition' => 'new',
                'serials' => '',
            ],
            [
                'product_id' => $fixture['product_id'],
                'warehouse_id' => $fixture['warehouse_id'],
                'quantity' => 2,
                'condition' => 'used',
                'serials' => '',
            ],
            [
                'product_id' => $fixture['product_id'],
                'warehouse_id' => $otherWarehouseId,
                'quantity' => 3,
                'condition' => 'new',
                'serials' => '',
            ],
        ]);

        $this->assertSame(3, DB::table('stock_movements')->where('product_id', $fixture['product_id'])->count());
    }

    public function test_duplicate_opening_serial_rolls_back_all_rows_and_movements(): void
    {
        $fixture = $this->fixture();
        $otherProductId = $this->createProduct($fixture, 'Other Product '.uniqid(), 'OTHER-'.uniqid());
        $duplicate = 'GLOBAL-DUPLICATE-'.uniqid();
        $firstReference = 'OPENING-SHOULD-ROLLBACK-'.uniqid();
        $secondReference = 'OPENING-DUPLICATE-'.uniqid();

        DB::table('serial_numbers')->insert([
            'product_id' => $otherProductId,
            'warehouse_id' => $fixture['warehouse_id'],
            'serial' => $duplicate,
            'condition' => 'new',
            'status' => 'available',
            'received_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->storeOpeningStock($fixture['user'], [
                [
                    'product_id' => $fixture['product_id'],
                    'warehouse_id' => $fixture['warehouse_id'],
                    'quantity' => 1,
                    'unit_cost' => 100,
                    'condition' => 'new',
                    'serials' => 'ROLLBACK-SERIAL-'.uniqid(),
                    'note' => $firstReference,
                ],
                [
                    'product_id' => $fixture['product_id'],
                    'warehouse_id' => $fixture['warehouse_id'],
                    'quantity' => 1,
                    'unit_cost' => 200,
                    'condition' => 'new',
                    'serials' => $duplicate,
                    'note' => $secondReference,
                ],
            ]);
            $this->fail('Opening stock should reject a serial that already exists in the system.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('rows', $exception->errors());
        }

        $this->assertDatabaseMissing('stock_movements', ['reference' => $firstReference]);
        $this->assertDatabaseMissing('stock_movements', ['reference' => $secondReference]);
        $this->assertSame(1, DB::table('serial_numbers')->where('serial', $duplicate)->count());
        $this->assertSame(0, DB::table('serial_numbers')
            ->where('product_id', $fixture['product_id'])
            ->where('serial', $duplicate)
            ->count());
    }

    private function storeProduct(User $user, array $payload): void
    {
        $request = Request::create('/products', 'POST', $payload);
        $request->setUserResolver(fn (): User => $user);

        app(ProductController::class)->store($request);
    }

    private function storeOpeningStock(User $user, array $rows): void
    {
        $request = Request::create('/products-opening-stock', 'POST', ['rows' => $rows]);
        $request->setUserResolver(fn (): User => $user);

        app(ProductController::class)->storeOpeningStock($request);
    }

    private function productPayload(array $fixture, string $name, ?string $sku): array
    {
        return [
            'name' => $name,
            'sku' => $sku,
            'product_category_id' => $fixture['category_id'],
            'unit_id' => $fixture['unit_id'],
            'description' => 'Product opening stock regression test',
        ];
    }

    private function createProduct(array $fixture, string $name, string $sku): int
    {
        return DB::table('products')->insertGetId([
            'product_category_id' => $fixture['category_id'],
            'unit_id' => $fixture['unit_id'],
            'name' => $name,
            'sku' => $sku,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createWarehouse(string $name): int
    {
        return DB::table('warehouses')->insertGetId([
            'name' => $name,
            'location' => 'Opening stock test location',
            'is_default' => false,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function fixture(): array
    {
        $suffix = uniqid();
        $now = now();
        $user = User::query()->create([
            'name' => 'Product Opening Stock User',
            'email' => "product-opening-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
        $categoryId = DB::table('product_categories')->insertGetId([
            'name' => "Opening Category $suffix",
            'vat_rate' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Opening Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Opening Warehouse $suffix",
            'location' => 'Opening stock test location',
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $fixture = [
            'user' => $user,
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'warehouse_id' => $warehouseId,
        ];
        $fixture['product_id'] = $this->createProduct(
            $fixture,
            "Opening Product $suffix",
            "OPENING-$suffix",
        );

        return $fixture;
    }
}
