<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryDocument;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaleEditSerialHistoryIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'inventory.accounting_enabled' => false,
            'inventory.shipping_enabled' => false,
            'inventory.vat_enabled' => false,
            'inventory.used_goods_enabled' => true,
        ]);
    }

    public function test_sale_without_warranty_can_atomically_change_product_and_serial(): void
    {
        $fixture = $this->fixture();
        $document = $this->createSale($fixture);
        $oldItemId = $document->items()->where('product_id', $fixture['product_a'])->value('id');

        $updated = $this->service()->updateDocument($document, $this->payload($fixture, [
            $this->line($fixture['product_c'], $fixture['serial_c']),
            $this->line($fixture['product_b'], $fixture['serial_b']),
        ]), $fixture['user_id']);

        $this->assertDatabaseMissing('document_items', ['id' => $oldItemId]);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_a_id'],
            'sale_document_item_id' => null,
            'status' => 'available',
            'sold_at' => null,
        ]);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_c_id'],
            'status' => 'sold',
        ]);
        $this->assertSame(2, $updated->items()->count());
        $this->assertSame(-1, (int) DB::table('stock_movements')
            ->where('document_id', $document->id)
            ->where('product_id', $fixture['product_c'])
            ->value('quantity_delta'));
    }

    public function test_sale_without_warranty_can_change_serial_and_remove_a_line_without_false_stock(): void
    {
        $fixture = $this->fixture();
        $document = $this->createSale($fixture);

        $this->service()->updateDocument($document, $this->payload($fixture, [
            $this->line($fixture['product_a'], $fixture['serial_a_2']),
        ]), $fixture['user_id']);

        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_a_id'],
            'sale_document_item_id' => null,
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_a_2_id'],
            'status' => 'sold',
        ]);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_b_id'],
            'sale_document_item_id' => null,
            'status' => 'available',
        ]);
        $this->assertSame(1, DB::table('document_items')->where('document_id', $document->id)->count());
        $this->assertSame(1, DB::table('stock_movements')->where('document_id', $document->id)->count());
    }

    public function test_warranty_case_blocks_product_serial_and_line_history_changes(): void
    {
        foreach (['product', 'serial', 'remove_line'] as $change) {
            $fixture = $this->fixture();
            $document = $this->createSale($fixture);
            $this->attachWarrantyCase($fixture, $document);

            $lines = match ($change) {
                'product' => [
                    $this->line($fixture['product_c'], $fixture['serial_c']),
                    $this->line($fixture['product_b'], $fixture['serial_b']),
                ],
                'serial' => [
                    $this->line($fixture['product_a'], $fixture['serial_a_2']),
                    $this->line($fixture['product_b'], $fixture['serial_b']),
                ],
                default => [$this->line($fixture['product_b'], $fixture['serial_b'])],
            };

            $this->expectWarrantyLock(fn () => $this->service()->updateDocument(
                $document,
                $this->payload($fixture, $lines),
                $fixture['user_id'],
            ));

            $this->assertDatabaseHas('serial_numbers', [
                'id' => $fixture['serial_a_id'],
                'sale_document_item_id' => $document->items()->where('product_id', $fixture['product_a'])->value('id'),
                'status' => 'sold',
            ]);
            $this->assertSame(2, DB::table('document_items')->where('document_id', $document->id)->count());
        }
    }

    public function test_warranty_case_allows_header_metadata_update_when_every_line_is_unchanged(): void
    {
        $fixture = $this->fixture();
        $document = $this->createSale($fixture);
        $caseId = $this->attachWarrantyCase($fixture, $document);
        $itemIds = $document->items()->orderBy('id')->pluck('id')->all();
        $soldAt = DB::table('serial_numbers')->where('id', $fixture['serial_a_id'])->value('sold_at');
        $movementIds = DB::table('stock_movements')->where('document_id', $document->id)->orderBy('id')->pluck('id')->all();
        $payload = $this->payload($fixture, [
            $this->line($fixture['product_a'], $fixture['serial_a']),
            $this->line($fixture['product_b'], $fixture['serial_b']),
        ]);
        $payload['note'] = 'Cập nhật ghi chú, không thay đổi hàng hóa.';
        $payload['reference'] = 'META-ONLY-001';
        $payload['payment_status'] = 'unpaid';

        $updated = $this->service()->updateDocument($document, $payload, $fixture['user_id']);

        $this->assertSame($payload['note'], $updated->note);
        $this->assertSame('META-ONLY-001', $updated->reference);
        $this->assertSame('unpaid', $updated->payment_status);
        $this->assertSame($itemIds, $updated->items()->orderBy('id')->pluck('id')->all());
        $this->assertSame($movementIds, DB::table('stock_movements')->where('document_id', $document->id)->orderBy('id')->pluck('id')->all());
        $this->assertSame($soldAt, DB::table('serial_numbers')->where('id', $fixture['serial_a_id'])->value('sold_at'));
        $this->assertDatabaseHas('warranty_cases', [
            'id' => $caseId,
            'serial_number_id' => $fixture['serial_a_id'],
            'sale_document_id' => $document->id,
        ]);
    }

    public function test_warranty_case_blocks_reducing_quantity_and_releasing_one_serial(): void
    {
        $fixture = $this->fixture();
        $document = $this->service()->createDocument($this->payload($fixture, [[
            'product_id' => $fixture['product_a'],
            'quantity' => 2,
            'serials' => [$fixture['serial_a'], $fixture['serial_a_2']],
            'condition' => 'new',
            'unit_price' => 125000,
        ]]), $fixture['user_id']);
        $this->attachWarrantyCase($fixture, $document);

        $this->expectWarrantyLock(fn () => $this->service()->updateDocument(
            $document,
            $this->payload($fixture, [$this->line($fixture['product_a'], $fixture['serial_a'])]),
            $fixture['user_id'],
        ));

        $this->assertDatabaseHas('serial_numbers', ['id' => $fixture['serial_a_id'], 'status' => 'sold']);
        $this->assertDatabaseHas('serial_numbers', ['id' => $fixture['serial_a_2_id'], 'status' => 'sold']);
        $this->assertSame(2, (int) $document->items()->value('quantity'));
    }

    public function test_warranty_item_after_the_legacy_first_item_protects_its_sale_history(): void
    {
        $fixture = $this->fixture();
        $document = $this->createSale($fixture);
        $caseId = $this->attachWarrantyCase($fixture, $document);

        DB::table('warranty_cases')->where('id', $caseId)->update([
            'serial_number_id' => $fixture['serial_c_id'],
            'product_id' => $fixture['product_c'],
            'sale_document_id' => null,
            'serial_text' => $fixture['serial_c'],
        ]);
        DB::table('warranty_case_items')->insert([
            'warranty_case_id' => $caseId,
            'position' => 1,
            'serial_number_id' => $fixture['serial_b_id'],
            'product_id' => $fixture['product_b'],
            'sale_document_id' => $document->id,
            'serial_text' => $fixture['serial_b'],
            'eligibility' => 'eligible',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectWarrantyLock(fn () => $this->service()->updateDocument(
            $document,
            $this->payload($fixture, [
                $this->line($fixture['product_a'], $fixture['serial_a']),
                $this->line($fixture['product_c'], $fixture['serial_c']),
            ]),
            $fixture['user_id'],
        ));
        $this->expectWarrantyLock(fn () => $this->service()->deleteDocument($document));

        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_b_id'],
            'status' => 'sold',
        ]);
        $this->assertDatabaseHas('documents', ['id' => $document->id]);
    }

    public function test_warranty_case_blocks_sale_deletion_and_keeps_all_history(): void
    {
        $fixture = $this->fixture();
        $document = $this->createSale($fixture);
        $caseId = $this->attachWarrantyCase($fixture, $document);
        $this->assertSame($document->id, (int) DB::table('warranty_cases')->where('id', $caseId)->value('sale_document_id'));

        $this->expectWarrantyLock(fn () => $this->service()->deleteDocument($document));

        $this->assertDatabaseHas('documents', ['id' => $document->id]);
        $this->assertDatabaseHas('warranty_cases', [
            'id' => $caseId,
            'serial_number_id' => $fixture['serial_a_id'],
            'sale_document_id' => $document->id,
        ]);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_a_id'],
            'status' => 'sold',
        ]);
    }

    public function test_http_validation_keeps_sale_form_input_when_warranty_history_is_locked(): void
    {
        $fixture = $this->fixture();
        $document = $this->createSale($fixture);
        $this->attachWarrantyCase($fixture, $document);
        $user = User::query()->findOrFail($fixture['user_id']);
        $payload = $this->payload($fixture, [
            $this->line($fixture['product_a'], $fixture['serial_a_2']),
            $this->line($fixture['product_b'], $fixture['serial_b']),
        ]);
        $payload['document_date'] = now()->format('d/m/Y');

        $editPath = "/documents/sale/{$document->id}/edit";
        $updatePath = "/documents/sale/{$document->id}";
        $response = $this->actingAs($user)
            ->from($editPath)
            ->put($updatePath, $payload);

        $response
            ->assertRedirect($editPath)
            ->assertSessionHasErrors('document')
            ->assertSessionHasInput('items.0.serials.0', $fixture['serial_a_2']);
    }

    private function expectWarrantyLock(callable $action): void
    {
        try {
            $action();
            $this->fail('A sale linked to a warranty case must be immutable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('document', $exception->errors());
            $this->assertStringContainsString('YCBH-LOCK-', $exception->errors()['document'][0]);
        }
    }

    private function createSale(array $fixture): InventoryDocument
    {
        return $this->service()->createDocument($this->payload($fixture, [
            $this->line($fixture['product_a'], $fixture['serial_a']),
            $this->line($fixture['product_b'], $fixture['serial_b']),
        ]), $fixture['user_id']);
    }

    private function attachWarrantyCase(array $fixture, InventoryDocument $document): int
    {
        return DB::table('warranty_cases')->insertGetId([
            'code' => 'YCBH-LOCK-'.uniqid(),
            'serial_number_id' => $fixture['serial_a_id'],
            'product_id' => $fixture['product_a'],
            'customer_id' => $fixture['partner_id'],
            'original_customer_id' => $fixture['partner_id'],
            'sale_document_id' => $document->id,
            'created_by' => $fixture['user_id'],
            'service_type' => 'warranty',
            'eligibility' => 'eligible',
            'status' => 'received',
            'customer_name' => 'Khách bảo hành',
            'customer_phone' => '0900000000',
            'serial_text' => $fixture['serial_a'],
            'received_date' => now()->toDateString(),
            'symptoms' => 'Không khởi động.',
            'service_estimate' => 0,
            'service_cost' => 0,
            'refund_amount' => 0,
            'provider_compensation_amount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function fixture(): array
    {
        $now = now();
        $warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');
        $userId = DB::table('users')->insertGetId([
            'name' => 'Sale History User',
            'email' => 'sale-history-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Sale History Unit '.uniqid(),
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'customer',
            'type' => 'individual',
            'name' => 'Sale History Customer',
            'phone' => '0900000000',
            'address' => 'Test address',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $fixture = [
            'warehouse_id' => $warehouseId,
            'user_id' => $userId,
            'partner_id' => $partnerId,
        ];
        foreach (['a', 'b', 'c'] as $suffix) {
            $fixture["product_$suffix"] = DB::table('products')->insertGetId([
                'unit_id' => $unitId,
                'name' => 'Sale History Product '.strtoupper($suffix).' '.uniqid(),
                'sku' => 'HISTORY-'.strtoupper($suffix).'-'.uniqid(),
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        foreach ([
            'a' => $fixture['product_a'],
            'a_2' => $fixture['product_a'],
            'b' => $fixture['product_b'],
            'c' => $fixture['product_c'],
        ] as $suffix => $productId) {
            $serial = 'HISTORY-'.strtoupper($suffix).'-'.uniqid();
            $fixture["serial_$suffix"] = $serial;
            $fixture["serial_{$suffix}_id"] = DB::table('serial_numbers')->insertGetId([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'serial' => $serial,
                'condition' => 'new',
                'status' => 'available',
                'received_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $fixture;
    }

    private function payload(array $fixture, array $items): array
    {
        return [
            'type' => 'sale',
            'partner_id' => $fixture['partner_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'document_date' => now()->toDateString(),
            'payment_method' => 'paid',
            'payment_status' => 'paid',
            'shipping_cost' => 0,
            'items' => $items,
        ];
    }

    private function line(int $productId, string $serial): array
    {
        return [
            'product_id' => $productId,
            'quantity' => 1,
            'serials' => [$serial],
            'condition' => 'new',
            'unit_price' => 125000,
        ];
    }

    private function service(): InventoryService
    {
        return app(InventoryService::class);
    }
}
