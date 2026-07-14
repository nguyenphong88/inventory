<?php

namespace Tests\Feature\Inventory;

use App\Http\Controllers\ProductImportController;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductImportFlowTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Product Import Test User',
            'email' => 'product-import-'.uniqid().'@example.test',
            'password' => 'password',
            'role' => 'super_admin',
            'active' => true,
        ]);
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_rows_with_the_same_sku_are_grouped_with_distinct_serials_and_correct_stock(): void
    {
        $suffix = uniqid();
        $sku = 'IMPORT-GROUP-'.$suffix;

        $this->import([
            ['Grouped product', $sku, 'CPU / CPU AMD', 'Piece', 1, 'IMPORT-SERIAL-A-'.$suffix],
            ['Grouped product', $sku, 'CPU / CPU AMD', 'Piece', '', 'IMPORT-SERIAL-B-'.$suffix],
        ]);

        $product = Product::query()->where('sku', $sku)->firstOrFail();

        $this->assertSame(1, Product::query()->where('sku', $sku)->count());
        $this->assertSame(2, $product->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'opening',
            'quantity_delta' => 2,
        ]);
        $this->assertEqualsCanonicalizing(
            ['IMPORT-SERIAL-A-'.$suffix, 'IMPORT-SERIAL-B-'.$suffix],
            SerialNumber::query()->where('product_id', $product->id)->pluck('serial')->all(),
        );
    }

    public function test_rows_without_stock_or_serial_create_product_but_do_not_create_false_stock(): void
    {
        $sku = 'IMPORT-NO-STOCK-'.uniqid();

        $this->import([
            ['Catalog only product', $sku, 'Catalog group', 'Piece', '', ''],
            ['Catalog only product', $sku, 'Catalog group', 'Piece', '', ''],
        ]);

        $product = Product::query()->where('sku', $sku)->firstOrFail();

        $this->assertSame(0, $product->stock_quantity);
        $this->assertDatabaseMissing('stock_movements', ['product_id' => $product->id]);
        $this->assertDatabaseMissing('serial_numbers', ['product_id' => $product->id]);
    }

    public function test_duplicate_serial_in_import_file_is_rejected_without_creating_data(): void
    {
        $suffix = uniqid();
        $sku = 'IMPORT-DUPLICATE-'.$suffix;
        $serial = 'IMPORT-DUPLICATE-SERIAL-'.$suffix;

        $exception = $this->captureValidationException(fn () => $this->import([
            ['Duplicate serial product', $sku, 'Duplicate category', 'Piece', 1, $serial],
            ['Duplicate serial product', $sku, 'Duplicate category', 'Piece', '', $serial],
        ]));

        $this->assertArrayHasKey('import', $exception->errors());
        $this->assertNotNull(session('import_path'));
        $this->assertDatabaseMissing('products', ['sku' => $sku]);
        $this->assertDatabaseMissing('serial_numbers', ['serial' => $serial]);
    }

    public function test_aggregated_opening_quantity_cannot_exceed_two_hundred(): void
    {
        $sku = 'IMPORT-LIMIT-'.uniqid();

        $exception = $this->captureValidationException(fn () => $this->import([
            ['Limited product', $sku, 'Limit category', 'Piece', 120, ''],
            ['Limited product', $sku, 'Limit category', 'Piece', 81, ''],
        ]));

        $this->assertArrayHasKey('import', $exception->errors());
        $this->assertDatabaseMissing('products', ['sku' => $sku]);
        $this->assertDatabaseMissing('stock_movements', ['reference' => 'IMPORT-LIMIT-'.$sku]);
    }

    public function test_import_rejects_price_above_nine_hundred_ninety_nine_million(): void
    {
        $sku = 'IMPORT-PRICE-LIMIT-'.uniqid();

        $exception = $this->captureValidationException(fn () => $this->import([
            ['Limited price product', $sku, 'Limit category', 'Piece', 1, '', 1000000000, 999999999],
        ]));

        $this->assertArrayHasKey('import', $exception->errors());
        $this->assertStringContainsString('999.999.999', $exception->errors()['import'][0]);
        $this->assertDatabaseMissing('products', ['sku' => $sku]);
    }

    public function test_failure_in_later_group_rolls_back_all_preceding_import_changes(): void
    {
        $suffix = uniqid();
        $existingSerial = 'IMPORT-EXISTING-'.$suffix;
        $existingProduct = $this->existingProduct('Existing product '.$suffix, 'EXISTING-'.$suffix);
        SerialNumber::query()->create([
            'product_id' => $existingProduct->id,
            'warehouse_id' => DB::table('warehouses')->where('is_default', true)->value('id'),
            'serial' => $existingSerial,
            'condition' => 'new',
            'status' => 'available',
            'received_at' => now(),
        ]);

        $firstSku = 'IMPORT-ROLLBACK-A-'.$suffix;
        $secondSku = 'IMPORT-ROLLBACK-B-'.$suffix;

        $exception = $this->captureValidationException(fn () => $this->import([
            ['Rollback first product', $firstSku, 'Rollback / First', 'Piece', 1, 'IMPORT-ROLLBACK-NEW-'.$suffix],
            ['Rollback second product', $secondSku, 'Rollback / Second', 'Piece', 1, $existingSerial],
        ]));

        $this->assertArrayHasKey('import', $exception->errors());
        $this->assertDatabaseMissing('products', ['sku' => $firstSku]);
        $this->assertDatabaseMissing('products', ['sku' => $secondSku]);
        $this->assertDatabaseMissing('serial_numbers', ['serial' => 'IMPORT-ROLLBACK-NEW-'.$suffix]);
        $this->assertSame(1, SerialNumber::query()->where('serial', $existingSerial)->count());
        $this->assertDatabaseMissing('product_categories', ['name' => 'Rollback']);
    }

    public function test_category_path_creates_a_valid_tree_and_assigns_product_to_leaf(): void
    {
        $suffix = uniqid();
        $rootName = 'CPU '.$suffix;
        $childName = 'CPU Intel '.$suffix;
        $leafName = 'Socket 1200 '.$suffix;
        $sku = 'IMPORT-TREE-'.$suffix;

        $this->import([
            ['Tree product', $sku, "$rootName / $childName / $leafName", 'Piece', '', ''],
        ]);

        $root = ProductCategory::query()->where('name', $rootName)->firstOrFail();
        $child = ProductCategory::query()->where('name', $childName)->firstOrFail();
        $leaf = ProductCategory::query()->where('name', $leafName)->firstOrFail();
        $product = Product::query()->where('sku', $sku)->firstOrFail();

        $this->assertNull($root->parent_id);
        $this->assertSame($root->id, $child->parent_id);
        $this->assertSame($child->id, $leaf->parent_id);
        $this->assertSame($leaf->id, $product->product_category_id);
        $this->assertSame("$rootName / $childName / $leafName", $leaf->display_name);
    }

    /**
     * @param list<array{0:string,1:string,2:string,3:string,4:int|string,5:string}> $rows
     */
    private function import(array $rows): void
    {
        $path = $this->writeCsv($rows);
        session(['import_path' => $this->relativePublicPath($path)]);

        $request = Request::create('/products-import', 'POST', [
            'name_col' => 0,
            'sku_col' => 1,
            'category_col' => 2,
            'unit_col' => 3,
            'stock_col' => 4,
            'serial_col' => 5,
            'buy_col' => 6,
            'sale_col' => 7,
            'default_condition' => 'new',
        ]);
        $request->setLaravelSession(app('session.store'));
        $request->setUserResolver(fn (): User => $this->user);

        app(ProductImportController::class)->store($request);
    }

    /**
     * @param list<array{0:string,1:string,2:string,3:string,4:int|string,5:string}> $rows
     */
    private function writeCsv(array $rows): string
    {
        $directory = public_path('uploads/imports');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $path = $directory.DIRECTORY_SEPARATOR.'product-import-test-'.uniqid().'.csv';
        $handle = fopen($path, 'wb');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['Name', 'SKU', 'Category', 'Unit', 'Stock', 'Serial', 'Buy price', 'Sale price']);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        fclose($handle);

        $this->temporaryFiles[] = $path;

        return $path;
    }

    private function relativePublicPath(string $path): string
    {
        return str_replace('\\', '/', substr($path, strlen(public_path()) + 1));
    }

    private function captureValidationException(callable $callback): ValidationException
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            return $exception;
        }

        $this->fail('Expected a validation exception.');
    }

    private function existingProduct(string $name, string $sku): Product
    {
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Existing unit '.uniqid(),
            'serial_factor' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Product::query()->create([
            'name' => $name,
            'sku' => $sku,
            'unit_id' => $unitId,
        ]);
    }
}
