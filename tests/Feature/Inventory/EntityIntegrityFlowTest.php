<?php

namespace Tests\Feature\Inventory;

use App\Http\Middleware\EnsureCurrentSession;
use App\Models\InventoryDocument;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\WarrantyCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EntityIntegrityFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureCurrentSession::class);
        config([
            'inventory.warranty_management_enabled' => true,
            'inventory.vat_enabled' => false,
        ]);
    }

    public function test_product_with_any_serial_cannot_be_deleted(): void
    {
        $fixture = $this->fixture();
        $serialId = DB::table('serial_numbers')->insertGetId([
            'product_id' => $fixture['product']->id,
            'warehouse_id' => $fixture['warehouse_id'],
            'serial' => 'ENTITY-AVAILABLE-'.uniqid(),
            'condition' => 'new',
            'status' => 'available',
            'received_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($fixture['user'])
            ->delete(route('products.destroy', $fixture['product']))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('products', ['id' => $fixture['product']->id]);
        $this->assertDatabaseHas('serial_numbers', ['id' => $serialId]);
    }

    public function test_product_with_stock_history_cannot_be_deleted_even_without_serial(): void
    {
        $fixture = $this->fixture();
        DB::table('stock_movements')->insert([
            'product_id' => $fixture['product']->id,
            'warehouse_id' => $fixture['warehouse_id'],
            'user_id' => $fixture['user']->id,
            'type' => 'opening',
            'condition' => 'new',
            'quantity_delta' => 2,
            'unit_cost' => 100000,
            'reference' => 'ENTITY-OPENING',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($fixture['user'])
            ->delete(route('products.destroy', $fixture['product']))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('products', ['id' => $fixture['product']->id]);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $fixture['product']->id]);
    }

    public function test_completely_unused_product_can_be_deleted(): void
    {
        $fixture = $this->fixture();

        $this->actingAs($fixture['user'])
            ->delete(route('products.destroy', $fixture['product']))
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseMissing('products', ['id' => $fixture['product']->id]);
    }

    public function test_product_referenced_only_by_warranty_history_cannot_be_deleted(): void
    {
        $fixture = $this->fixture();
        $case = $this->warrantyCase($fixture);
        DB::table('warranty_case_items')->insert([
            'warranty_case_id' => $case->id,
            'position' => 1,
            'product_id' => $fixture['product']->id,
            'product_category_id' => $fixture['category']->id,
            'serial_text' => $case->serial_text,
            'eligibility' => 'not_sold_here',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($fixture['user'])
            ->delete(route('products.destroy', $fixture['product']))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('products', ['id' => $fixture['product']->id]);
        $this->assertDatabaseHas('warranty_cases', ['id' => $case->id]);
    }

    public function test_category_delete_is_blocked_by_products_children_or_warranty_history(): void
    {
        $fixture = $this->fixture();
        $childParent = $this->category('Nhóm có nhóm con');
        $child = $this->category('Nhóm con', $childParent->id);
        $historyCategory = $this->category('Nhóm có lịch sử bảo hành');
        $unusedCategory = $this->category('Nhóm chưa sử dụng');
        $case = $this->warrantyCase($fixture);
        DB::table('warranty_case_items')->insert([
            'warranty_case_id' => $case->id,
            'position' => 1,
            'product_id' => $fixture['product']->id,
            'product_category_id' => $historyCategory->id,
            'serial_text' => 'ENTITY-EXTERNAL-'.uniqid(),
            'eligibility' => 'not_sold_here',
            'symptoms' => 'Không lên nguồn',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([$fixture['category'], $childParent, $historyCategory] as $category) {
            $this->actingAs($fixture['user'])
                ->delete(route('master.destroy', ['categories', $category->id]))
                ->assertSessionHasErrors('delete');
            $this->assertDatabaseHas('product_categories', ['id' => $category->id]);
        }

        $this->assertDatabaseHas('product_categories', ['id' => $child->id]);
        $this->actingAs($fixture['user'])
            ->delete(route('master.destroy', ['categories', $unusedCategory->id]))
            ->assertSessionDoesntHaveErrors();
        $this->assertDatabaseMissing('product_categories', ['id' => $unusedCategory->id]);
    }

    public function test_product_and_category_changes_are_reflected_in_document_and_warranty_views(): void
    {
        $fixture = $this->fixture();
        $oldProductName = $fixture['product']->name;
        $oldCategoryName = $fixture['category']->name;
        $initialParent = $this->category('Thiết bị ban đầu');
        $newParent = $this->category('Thiết bị chuyên nghiệp');
        $newCategory = $this->category('Máy trạm', $initialParent->id);
        [$purchase, $sale, $case] = $this->history($fixture);

        $this->actingAs($fixture['user'])->put(route('products.update', $fixture['product']), [
            'name' => 'Sản phẩm đã chuẩn hóa',
            'sku' => $fixture['product']->sku,
            'product_category_id' => $newCategory->id,
            'unit_id' => $fixture['unit_id'],
            'description' => 'Đổi tên và chuyển nhóm có kiểm soát.',
        ])->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('warranty_case_items', [
            'warranty_case_id' => $case->id,
            'product_id' => $fixture['product']->id,
            'product_category_id' => $newCategory->id,
        ]);

        $this->actingAs($fixture['user'])->put(route('master.update', ['categories', $newCategory->id]), [
            'name' => 'Máy trạm cao cấp',
            'parent_id' => $newParent->id,
            'vat_tax_id' => null,
        ])->assertSessionDoesntHaveErrors();

        $expectedName = 'Sản phẩm đã chuẩn hóa';
        $expectedCategory = $newCategory->fresh()->load('parent')->display_name;
        $inventoryReportUrl = route('reports.index', ['type' => 'inventory']);
        $urls = [
            route('documents.show', ['purchase', $purchase]),
            route('documents.print', ['purchase', $purchase]),
            route('documents.show', ['sale', $sale]),
            route('documents.print', ['sale', $sale]),
            route('warranty-cases.show', $case),
            route('warranty-cases.print', [$case, 'intake']),
            $inventoryReportUrl,
            route('reports.print', ['inventory']),
        ];
        foreach ($urls as $url) {
            $response = $this->actingAs($fixture['user'])->get($url)
                ->assertOk()
                ->assertSee($expectedName)
                ->assertSee($expectedCategory)
                ->assertDontSee($oldProductName);

            if ($url !== $inventoryReportUrl) {
                $response->assertDontSee($oldCategoryName);
            }
        }
    }

    public function test_category_cannot_be_moved_below_itself_or_a_descendant(): void
    {
        $fixture = $this->fixture();
        $child = $this->category('Nhóm con chống vòng lặp', $fixture['category']->id);

        $this->actingAs($fixture['user'])->put(route('master.update', ['categories', $fixture['category']->id]), [
            'name' => $fixture['category']->name,
            'parent_id' => $child->id,
            'vat_tax_id' => null,
        ])->assertSessionHasErrors('parent_id');

        $this->assertNull($fixture['category']->fresh()->parent_id);
    }

    private function fixture(): array
    {
        $suffix = uniqid();
        $user = User::query()->create([
            'name' => 'Entity Integrity User',
            'email' => "entity-integrity-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
        $category = $this->category("Nhóm cũ $suffix");
        $unitId = DB::table('units')->insertGetId([
            'name' => "Đơn vị $suffix",
            'serial_factor' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Kho $suffix",
            'location' => 'Kho kiểm thử',
            'is_default' => false,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'unit_id' => $unitId,
            'name' => "Sản phẩm cũ $suffix",
            'sku' => "ENTITY-$suffix",
            'active' => true,
        ]);

        return compact('user', 'category', 'product', 'unitId', 'warehouseId') + [
            'unit_id' => $unitId,
            'warehouse_id' => $warehouseId,
        ];
    }

    private function category(string $name, ?int $parentId = null): ProductCategory
    {
        return ProductCategory::query()->create([
            'name' => $name.' '.uniqid(),
            'parent_id' => $parentId,
            'vat_rate' => 0,
        ]);
    }

    private function warrantyCase(array $fixture): WarrantyCase
    {
        return WarrantyCase::query()->create([
            'code' => 'ENTITY-WARRANTY-'.uniqid(),
            'product_id' => $fixture['product']->id,
            'created_by' => $fixture['user']->id,
            'service_type' => 'repair_service',
            'eligibility' => 'not_sold_here',
            'status' => 'received',
            'customer_name' => 'Khách kiểm thử',
            'customer_phone' => '0900000000',
            'serial_text' => 'ENTITY-CASE-'.uniqid(),
            'received_date' => now()->toDateString(),
            'symptoms' => 'Không lên nguồn',
        ]);
    }

    private function history(array $fixture): array
    {
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'both',
            'type' => 'individual',
            'name' => 'Đối tác kiểm thử '.uniqid(),
            'phone' => '0911111111',
            'address' => 'Địa chỉ kiểm thử',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $documents = [];
        foreach (['purchase', 'sale'] as $type) {
            $documentId = DB::table('documents')->insertGetId([
                'partner_id' => $partnerId,
                'created_by' => $fixture['user']->id,
                'warehouse_id' => $fixture['warehouse_id'],
                'type' => $type,
                'code' => 'ENTITY-'.strtoupper($type).'-'.uniqid(),
                'document_date' => now()->toDateString(),
                'payment_method' => 'paid',
                'payment_status' => 'paid',
                'subtotal' => 100000,
                'tax_total' => 0,
                'grand_total' => 100000,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('document_items')->insert([
                'document_id' => $documentId,
                'product_id' => $fixture['product']->id,
                'quantity' => 1,
                'gross_unit_price' => 100000,
                'net_unit_price' => 100000,
                'vat_rate' => 0,
                'tax_amount' => 0,
                'line_total' => 100000,
                'condition' => 'new',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $documents[$type] = InventoryDocument::query()->findOrFail($documentId);
        }
        $case = $this->warrantyCase($fixture);
        DB::table('warranty_case_items')->insert([
            'warranty_case_id' => $case->id,
            'position' => 1,
            'product_id' => $fixture['product']->id,
            'product_category_id' => $fixture['category']->id,
            'serial_text' => $case->serial_text,
            'eligibility' => 'not_sold_here',
            'symptoms' => 'Không lên nguồn',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$documents['purchase'], $documents['sale'], $case];
    }
}
