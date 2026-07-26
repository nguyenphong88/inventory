<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryDocument;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaleDocumentFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sale_form_uses_customer_warranty_label(): void
    {
        $fixture = $this->saleFixture('SALE-LABEL-'.uniqid());
        $this->assertSame('Bảo hành cửa hàng dành cho khách mua', trans('ui.documents.sale_warranty_label', [], 'vi'));

        $this->actingAs(User::query()->findOrFail($fixture['user_id']))
            ->get(route('documents.create', 'sale'))
            ->assertOk()
            ->assertSee('<span class="document-field-label">Store warranty for the customer</span><select data-name="warranty_id">', false)
            ->assertSee('class="document-advanced full-row"', false)
            ->assertSee('class="manufacturer-field" hidden', false)
            ->assertSee('class="condition-display" role="status" aria-live="polite" title="Choose serial to determine"', false)
            ->assertSee('type="text" id="document-date-display" value="'.now()->format('d/m/Y').'" inputmode="numeric"', false)
            ->assertSee('type="hidden" name="document_date" id="document-date" value="'.now()->toDateString().'"', false)
            ->assertSee('type="date" id="document-date-picker" value="'.now()->toDateString().'"', false)
            ->assertSee('<label class="check manufacturer-print-choice"><input type="checkbox" class="manufacturer-print-toggle"><span>Show remaining manufacturer/NPP warranty for each used-item serial on print/PDF</span></label>', false)
            ->assertSee('class="product-row-thumbnail is-fallback"', false)
            ->assertSee('data-image-fallback="1"', false)
            ->assertSee('class="document-items-columns"', false)
            ->assertSee('class="section-heading document-items-toolbar"', false)
            ->assertSee('class="document-summary-rail"', false)
            ->assertSee('class="document-action-bar"', false)
            ->assertDontSee('id="add-item-mobile"', false)
            ->assertSee('class="line-total-value"', false)
            ->assertSee('class="primary document-floating-add-item is-toolbar-visible" id="floating-add-item"', false)
            ->assertSee("floatingAddItem.classList.toggle('is-toolbar-visible'", false)
            ->assertDontSee("document.getElementById('document-total-box')", false);

        $css = file_get_contents(public_path('css/documents-v2.css'));
        $this->assertStringContainsString('margin-top: 7px;', $css);
        $this->assertStringContainsString('text-overflow: ellipsis;', $css);
        $this->assertStringContainsString('.document-v2 .document-header-grid input[type="date"]', $css);
        $this->assertStringContainsString('grid-template-columns: minmax(0, 1fr) auto;', $css);
        $this->assertStringContainsString('.serial-camera-panel video', $css);
        $this->assertStringContainsString('.serial-camera-tools > span.is-success', $css);
        $this->assertStringContainsString('.serial-camera-tools > span.is-error', $css);
        $this->assertStringContainsString('.serial-camera-controls', $css);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('inventory.accounting_enabled', false);
        Config::set('inventory.shipping_enabled', false);
        Config::set('inventory.vat_enabled', false);
        Config::set('inventory.used_goods_enabled', true);
    }

    public function test_sale_of_available_serial_creates_document_item_movement_and_marks_serial_sold(): void
    {
        $fixture = $this->saleFixture('FLOW-SERIAL-AVAILABLE');

        $document = $this->service()->createDocument(
            $this->salePayload($fixture, ['FLOW-SERIAL-AVAILABLE']),
            $fixture['user_id'],
        );

        $this->assertSame('sale', $document->type);
        $this->assertSame(1, $document->items()->count());
        $item = $document->items()->firstOrFail();

        $this->assertDatabaseHas('document_items', [
            'id' => $item->getKey(),
            'document_id' => $document->getKey(),
            'product_id' => $fixture['product_id'],
            'quantity' => 1,
            'line_total' => 125000,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'document_id' => $document->getKey(),
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'user_id' => $fixture['user_id'],
            'type' => 'sale',
            'quantity_delta' => -1,
        ]);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'sale_document_item_id' => $item->getKey(),
            'status' => 'sold',
        ]);
        $this->assertNotNull(DB::table('serial_numbers')->where('id', $fixture['serial_id'])->value('sold_at'));
    }

    public function test_deleting_sale_restores_serial_and_removes_document_item_and_movement(): void
    {
        $fixture = $this->saleFixture('FLOW-SERIAL-DELETE');
        $document = $this->service()->createDocument(
            $this->salePayload($fixture, ['FLOW-SERIAL-DELETE']),
            $fixture['user_id'],
        );
        $documentId = $document->getKey();
        $itemId = $document->items()->firstOrFail()->getKey();

        $this->service()->deleteDocument($document);

        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'sale_document_item_id' => null,
            'status' => 'available',
            'sold_at' => null,
        ]);
        $this->assertDatabaseMissing('stock_movements', ['document_id' => $documentId]);
        $this->assertDatabaseMissing('document_items', ['id' => $itemId]);
        $this->assertDatabaseMissing('documents', ['id' => $documentId]);
    }

    public function test_validation_failure_rolls_back_entire_sale_transaction(): void
    {
        $fixture = $this->saleFixture('FLOW-SERIAL-ROLLBACK');
        $before = [
            'documents' => DB::table('documents')->count(),
            'items' => DB::table('document_items')->count(),
            'movements' => DB::table('stock_movements')->count(),
            'prices' => DB::table('product_prices')->count(),
        ];

        try {
            $this->service()->createDocument(
                $this->salePayload($fixture, ['SERIAL-NOT-IN-STOCK']),
                $fixture['user_id'],
            );
            $this->fail('Sale creation should fail when the requested serial is unavailable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.serials', $exception->errors());
        }

        $this->assertSame($before['documents'], DB::table('documents')->count());
        $this->assertSame($before['items'], DB::table('document_items')->count());
        $this->assertSame($before['movements'], DB::table('stock_movements')->count());
        $this->assertSame($before['prices'], DB::table('product_prices')->count());
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'sale_document_item_id' => null,
            'status' => 'available',
            'sold_at' => null,
        ]);
    }

    public function test_sale_accepts_native_date_value_after_today(): void
    {
        $fixture = $this->saleFixture('SALE-NATIVE-DATE-001');
        $documentDate = now()->addDays(10)->toDateString();

        $this->actingAs(User::query()->findOrFail($fixture['user_id']))
            ->post(route('documents.store', 'sale'), [
                '_items_expected_count' => 1,
                '_shipments_expected_count' => 0,
                'partner_id' => $fixture['partner_id'],
                'salesperson_id' => $fixture['user_id'],
                'warehouse_id' => $fixture['warehouse_id'],
                'document_date' => $documentDate,
                'payment_method' => 'paid',
                'items' => [[
                    'product_id' => $fixture['product_id'],
                    'quantity' => 1,
                    'serials' => 'SALE-NATIVE-DATE-001',
                    'unit_price' => 125000,
                    'condition' => 'new',
                ]],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('documents', [
            'type' => 'sale',
            'partner_id' => $fixture['partner_id'],
            'document_date' => $documentDate,
        ]);
    }

    private function saleFixture(string $serial): array
    {
        $now = now();
        $warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');
        $userId = DB::table('users')->insertGetId([
            'name' => 'Sale Flow User',
            'email' => 'sale-flow-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Sale Flow Unit '.uniqid(),
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => 'Sale Flow Product '.uniqid(),
            'sku' => 'FLOW-'.uniqid(),
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'customer',
            'type' => 'individual',
            'name' => 'Sale Flow Customer',
            'phone' => '0900000000',
            'address' => 'Test address',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $serialId = DB::table('serial_numbers')->insertGetId([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'serial' => $serial,
            'condition' => 'new',
            'status' => 'available',
            'received_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return compact('warehouseId', 'userId', 'unitId', 'productId', 'partnerId', 'serialId') + [
            'warehouse_id' => $warehouseId,
            'user_id' => $userId,
            'product_id' => $productId,
            'partner_id' => $partnerId,
            'serial_id' => $serialId,
        ];
    }

    private function salePayload(array $fixture, array $serials): array
    {
        return [
            'type' => 'sale',
            'partner_id' => $fixture['partner_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'document_date' => now()->toDateString(),
            'payment_method' => 'paid',
            'payment_status' => 'paid',
            'shipping_cost' => 0,
            'items' => [[
                'product_id' => $fixture['product_id'],
                'quantity' => 1,
                'serials' => $serials,
                'condition' => 'new',
                'unit_price' => 125000,
            ]],
        ];
    }

    private function service(): InventoryService
    {
        return app(InventoryService::class);
    }
}
