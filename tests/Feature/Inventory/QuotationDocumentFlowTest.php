<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryDocument;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class QuotationDocumentFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'inventory.accounting_enabled' => true,
            'inventory.shipping_enabled' => false,
            'inventory.used_goods_enabled' => true,
            'inventory.vat_enabled' => true,
        ]);
        app()->setLocale('vi');
    }

    public function test_creating_quotation_does_not_require_stock_or_serials_and_has_no_inventory_side_effects(): void
    {
        $fixture = $this->fixture();
        $before = $this->sideEffectCounts();

        $document = $this->service()->createDocument(
            $this->quotationPayload($fixture),
            $fixture['user_id'],
        );

        $this->assertSame('quotation', $document->type);
        $this->assertSame(2, $document->items()->count());
        $this->assertSame($before, $this->sideEffectCounts());
        $this->assertDatabaseMissing('stock_movements', ['document_id' => $document->getKey()]);
        $this->assertDatabaseMissing('accounting_transactions', ['document_id' => $document->getKey()]);
    }

    public function test_document_form_exposes_vietnamese_quantity_and_price_limits(): void
    {
        $fixture = $this->fixture();

        $this->actingAs(User::query()->findOrFail($fixture['user_id']))
            ->get(route('documents.create', 'quotation'))
            ->assertOk()
            ->assertSee('max="200" step="1"', false)
            ->assertSee('data-max-money="999999999"', false)
            ->assertSee('data-max-message="'.__('ui.documents.validation_item_quantity_max').'"', false)
            ->assertSee('data-max-message="'.__('ui.documents.validation_item_price_max').'"', false);
    }

    public function test_quotation_form_uses_the_v2_item_toolbar_and_safe_mobile_add_button(): void
    {
        $fixture = $this->fixture();
        $user = User::query()->findOrFail($fixture['user_id']);

        $this->actingAs($user)
            ->get(route('documents.create', 'quotation'))
            ->assertOk()
            ->assertSee('class="section-heading document-items-toolbar"', false)
            ->assertDontSee('id="add-item-mobile"', false)
            ->assertSee('class="primary document-floating-add-item is-toolbar-visible" id="floating-add-item"', false)
            ->assertSee("floatingAddItem.classList.toggle('is-toolbar-visible'", false);
    }

    public function test_document_value_limits_use_vietnamese_errors_and_preserve_input(): void
    {
        $fixture = $this->fixture();
        $user = User::query()->findOrFail($fixture['user_id']);
        $itemMessage = fn (string $message): string => __('ui.documents.item_error_context', [
            'line' => 1,
            'product' => DB::table('products')->where('id', $fixture['product_id'])->value('name'),
        ]).': '.$message;

        $this->actingAs($user)
            ->from(route('documents.create', 'quotation'))
            ->post(route('documents.store', 'quotation'), $this->quotationRequestPayload($fixture, 0, 125000))
            ->assertSessionHasErrors(['items.0.quantity' => $itemMessage(__('ui.documents.validation_item_quantity_min'))])
            ->assertSessionHas('_old_input.items.0.quantity', 0)
            ->assertSessionHas('_old_input.items.0.unit_price', 125000);

        $this->actingAs($user)
            ->from(route('documents.create', 'quotation'))
            ->post(route('documents.store', 'quotation'), $this->quotationRequestPayload($fixture, 201, 125000))
            ->assertSessionHasErrors(['items.0.quantity' => $itemMessage(__('ui.documents.validation_item_quantity_max'))])
            ->assertSessionHas('_old_input.items.0.quantity', 201)
            ->assertSessionHas('_old_input.items.0.unit_price', 125000);

        $this->actingAs($user)
            ->from(route('documents.create', 'quotation'))
            ->post(route('documents.store', 'quotation'), $this->quotationRequestPayload($fixture, 1, -1))
            ->assertSessionHasErrors(['items.0.unit_price' => $itemMessage(__('ui.documents.validation_item_price_min'))])
            ->assertSessionHas('_old_input.items.0.quantity', 1)
            ->assertSessionHas('_old_input.items.0.unit_price', -1);

        $this->actingAs($user)
            ->from(route('documents.create', 'quotation'))
            ->post(route('documents.store', 'quotation'), $this->quotationRequestPayload($fixture, 1, 1000000000))
            ->assertSessionHasErrors(['items.0.unit_price' => $itemMessage(__('ui.documents.validation_item_price_max'))])
            ->assertSessionHas('_old_input.items.0.quantity', 1)
            ->assertSessionHas('_old_input.items.0.unit_price', 1000000000);
    }

    public function test_document_value_boundaries_are_accepted(): void
    {
        $fixture = $this->fixture();
        $user = User::query()->findOrFail($fixture['user_id']);

        foreach ([[1, 0], [200, 1], [1, 999999999]] as [$quantity, $unitPrice]) {
            $this->actingAs($user)
                ->post(route('documents.store', 'quotation'), $this->quotationRequestPayload($fixture, $quantity, $unitPrice))
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('document_items', ['quantity' => 200, 'gross_unit_price' => 1]);
        $this->assertDatabaseHas('document_items', ['quantity' => 1, 'gross_unit_price' => 999999999]);
    }

    public function test_quotation_calculates_vat_for_new_items_and_ignores_vat_for_used_items(): void
    {
        $fixture = $this->fixture();

        $document = $this->service()->createDocument(
            $this->quotationPayload($fixture),
            $fixture['user_id'],
        );
        $items = $document->items()->orderBy('id')->get();

        $this->assertSame(100000, $items[0]->net_unit_price);
        $this->assertSame(10000, $items[0]->tax_amount);
        $this->assertSame(110000, $items[0]->line_total);
        $this->assertSame(10.0, (float) $items[0]->vat_rate);
        $this->assertSame($fixture['vat_tax_id'], $items[0]->vat_tax_id);

        $this->assertSame(50000, $items[1]->net_unit_price);
        $this->assertSame(0, $items[1]->tax_amount);
        $this->assertSame(50000, $items[1]->line_total);
        $this->assertSame(0.0, (float) $items[1]->vat_rate);
        $this->assertNull($items[1]->vat_tax_id);

        $this->assertSame(150000, $document->subtotal);
        $this->assertSame(10000, $document->tax_total);
        $this->assertSame(160000, $document->grand_total);
    }

    public function test_quotation_keeps_valid_until_and_header_fields(): void
    {
        $fixture = $this->fixture();
        $payload = $this->quotationPayload($fixture) + [];
        $payload['valid_until'] = now()->addDays(14)->toDateString();
        $payload['reference'] = 'QUOTE-REFERENCE-001';
        $payload['note'] = 'Quotation header note';

        $document = $this->service()->createDocument($payload, $fixture['user_id']);

        $this->assertSame($payload['valid_until'], $document->valid_until?->toDateString());
        $this->assertSame($payload['document_date'], $document->document_date?->toDateString());
        $this->assertSame($payload['reference'], $document->reference);
        $this->assertSame($payload['note'], $document->note);
        $this->assertSame($fixture['partner_id'], $document->partner_id);
        $this->assertStringStartsWith('BG', $document->code);
    }

    public function test_updating_quotation_replaces_items_and_header_atomically(): void
    {
        $fixture = $this->fixture();
        $document = $this->service()->createDocument(
            $this->quotationPayload($fixture),
            $fixture['user_id'],
        );
        $oldItemIds = $document->items()->pluck('id')->all();
        $before = $this->sideEffectCounts();
        $payload = $this->quotationPayload($fixture);
        $payload['valid_until'] = now()->addDays(30)->toDateString();
        $payload['note'] = 'Updated quotation';
        $payload['items'] = [[
            'product_id' => $fixture['product_id'],
            'quantity' => 3,
            'unit_price' => 220000,
            'condition' => 'new',
            'vat_tax_id' => $fixture['vat_tax_id'],
        ]];

        $updated = $this->service()->updateDocument($document, $payload, $fixture['user_id']);
        $item = $updated->items()->sole();

        foreach ($oldItemIds as $oldItemId) {
            $this->assertDatabaseMissing('document_items', ['id' => $oldItemId]);
        }
        $this->assertSame(3, $item->quantity);
        $this->assertSame(660000, $item->line_total);
        $this->assertSame('Updated quotation', $updated->note);
        $this->assertSame($payload['valid_until'], $updated->valid_until?->toDateString());
        $this->assertSame($before, $this->sideEffectCounts());
    }

    public function test_deleting_quotation_cascades_items_without_inventory_side_effects(): void
    {
        $fixture = $this->fixture();
        $document = $this->service()->createDocument(
            $this->quotationPayload($fixture),
            $fixture['user_id'],
        );
        $documentId = $document->getKey();
        $itemIds = $document->items()->pluck('id')->all();
        $before = $this->sideEffectCounts();

        $this->service()->deleteDocument($document);

        $this->assertDatabaseMissing('documents', ['id' => $documentId]);
        foreach ($itemIds as $itemId) {
            $this->assertDatabaseMissing('document_items', ['id' => $itemId]);
        }
        $this->assertSame($before, $this->sideEffectCounts());
    }

    public function test_document_total_limit_failure_rolls_back_document_and_all_items(): void
    {
        $fixture = $this->fixture();
        $beforeDocuments = DB::table('documents')->count();
        $beforeItems = DB::table('document_items')->count();
        $before = $this->sideEffectCounts();
        $payload = $this->quotationPayload($fixture);
        $payload['items'] = [
            [
                'product_id' => $fixture['product_id'],
                'quantity' => 1,
                'unit_price' => 600000000000,
                'condition' => 'used',
            ],
            [
                'product_id' => $fixture['product_id'],
                'quantity' => 1,
                'unit_price' => 600000000000,
                'condition' => 'used',
            ],
        ];

        try {
            $this->service()->createDocument($payload, $fixture['user_id']);
            $this->fail('Quotation creation should fail when its total exceeds the money limit.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('document', $exception->errors());
        }

        $this->assertSame($beforeDocuments, DB::table('documents')->count());
        $this->assertSame($beforeItems, DB::table('document_items')->count());
        $this->assertSame($before, $this->sideEffectCounts());
    }

    private function quotationPayload(array $fixture): array
    {
        return [
            'type' => 'quotation',
            'partner_id' => $fixture['partner_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'document_date' => now()->toDateString(),
            'valid_until' => now()->addDays(7)->toDateString(),
            'payment_method' => 'paid',
            'payment_status' => 'unpaid',
            'shipping_cost' => 0,
            'items' => [
                [
                    'product_id' => $fixture['product_id'],
                    'quantity' => 1,
                    'unit_price' => 110000,
                    'condition' => 'new',
                    'vat_tax_id' => $fixture['vat_tax_id'],
                ],
                [
                    'product_id' => $fixture['product_id'],
                    'quantity' => 1,
                    'unit_price' => 50000,
                    'condition' => 'used',
                    'vat_tax_id' => $fixture['vat_tax_id'],
                ],
            ],
        ];
    }

    private function quotationRequestPayload(array $fixture, int $quantity, int $unitPrice): array
    {
        return [
            '_items_expected_count' => 1,
            '_shipments_expected_count' => 0,
            'partner_id' => $fixture['partner_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'document_date' => now()->format('d/m/Y'),
            'payment_method' => 'paid',
            'validity_days' => 7,
            'items' => [[
                'product_id' => $fixture['product_id'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'condition' => 'used',
            ]],
        ];
    }

    private function fixture(): array
    {
        $now = now();
        $suffix = uniqid();
        $userId = DB::table('users')->insertGetId([
            'name' => 'Quotation Flow User',
            'email' => "quotation-flow-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Quotation Warehouse $suffix",
            'location' => 'Test location',
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $vatTaxId = DB::table('vat_taxes')->insertGetId([
            'name' => "Quotation VAT $suffix",
            'rate' => 10,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $categoryId = DB::table('product_categories')->insertGetId([
            'name' => "Quotation Category $suffix",
            'vat_rate' => 10,
            'vat_tax_id' => $vatTaxId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Quotation Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'product_category_id' => $categoryId,
            'unit_id' => $unitId,
            'name' => "Quotation Product $suffix",
            'sku' => "QUOTE-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'customer',
            'type' => 'company',
            'name' => "Quotation Customer $suffix",
            'phone' => '0900000000',
            'address' => 'Test address',
            'tax_code' => "QUOTE-TAX-$suffix",
            'representative' => 'Test representative',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'user_id' => $userId,
            'warehouse_id' => $warehouseId,
            'vat_tax_id' => $vatTaxId,
            'product_id' => $productId,
            'partner_id' => $partnerId,
        ];
    }

    private function sideEffectCounts(): array
    {
        return [
            'serial_numbers' => DB::table('serial_numbers')->count(),
            'stock_movements' => DB::table('stock_movements')->count(),
            'product_prices' => DB::table('product_prices')->count(),
            'accounting_transactions' => DB::table('accounting_transactions')->count(),
        ];
    }

    private function service(): InventoryService
    {
        return app(InventoryService::class);
    }
}
