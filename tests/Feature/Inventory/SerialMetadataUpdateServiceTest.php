<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryDocument;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\User;
use App\Services\SerialMetadataUpdateService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SerialMetadataUpdateServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_available_purchase_serial_metadata_is_audited_without_changing_identity_or_links(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        [$purchase, $product, $serials] = $this->purchaseWithSerials(1);
        $serial = $serials->first();
        $identity = $serial->only(['serial', 'product_id', 'warehouse_id', 'status', 'source_document_item_id', 'sale_document_item_id']);

        $count = app(SerialMetadataUpdateService::class)->updateBulk($purchase, [$serial->id], ['notes' => 'Bổ sung ghi chú nguồn mua'], 'Thiếu thông tin lúc nhập');

        $this->assertSame(1, $count);
        $this->assertSame($identity, $serial->fresh()->only(array_keys($identity)));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'serial.metadata_updated', 'subject_id' => $serial->id, 'reason' => 'Thiếu thông tin lúc nhập']);
        $this->assertSame('purchase', $purchase->type);
        $this->assertSame($product->id, $serial->fresh()->product_id);
    }

    public function test_mixed_purchase_updates_only_nine_selected_available_serials_and_preserves_sold_serial(): void
    {
        $this->actingAs($this->user());
        [$purchase, $product, $serials] = $this->purchaseWithSerials(10);
        $sold = $serials->first();
        $sold->update(['status' => 'sold', 'sold_at' => now()]);
        $available = $serials->skip(1);
        $documentBefore = $purchase->fresh()->toArray();
        $itemsBefore = DB::table('document_items')->where('document_id', $purchase->id)->orderBy('id')->get()->toArray();
        $movementsBefore = DB::table('stock_movements')->where('document_id', $purchase->id)->orderBy('id')->get()->toArray();
        $accountingBefore = DB::table('accounting_transactions')->where('document_id', $purchase->id)->orderBy('id')->get()->toArray();

        $count = app(SerialMetadataUpdateService::class)->updateBulk($purchase, $available->pluck('id')->all(), ['notes' => 'Bổ sung cho hàng còn tồn'], 'Rà soát phiếu nhập');

        $this->assertSame(9, $count);
        $this->assertSame(9, SerialNumber::query()->whereKey($available->pluck('id'))->where('notes', 'Bổ sung cho hàng còn tồn')->count());
        $this->assertNull($sold->fresh()->notes);
        $this->assertSame('sold', $sold->fresh()->status);
        $this->assertSame($documentBefore, $purchase->fresh()->toArray());
        $this->assertEquals($itemsBefore, DB::table('document_items')->where('document_id', $purchase->id)->orderBy('id')->get()->toArray());
        $this->assertEquals($movementsBefore, DB::table('stock_movements')->where('document_id', $purchase->id)->orderBy('id')->get()->toArray());
        $this->assertEquals($accountingBefore, DB::table('accounting_transactions')->where('document_id', $purchase->id)->orderBy('id')->get()->toArray());
        $this->assertSame(10, SerialNumber::query()->where('product_id', $product->id)->count());
    }

    public function test_mixed_selection_with_sold_serial_is_rejected_atomically(): void
    {
        $this->actingAs($this->user());
        [$purchase, , $serials] = $this->purchaseWithSerials(2);
        $serials->first()->update(['status' => 'sold', 'sold_at' => now()]);

        try {
            app(SerialMetadataUpdateService::class)->updateBulk($purchase, $serials->pluck('id')->all(), ['notes' => 'Không được lưu'], 'Kiểm tra atomic');
            $this->fail('Batch có serial đã bán không bị từ chối.');
        } catch (ValidationException) {
            $this->assertSame(0, SerialNumber::query()->whereKey($serials->pluck('id'))->whereNotNull('notes')->count());
        }
        $this->assertDatabaseMissing('activity_logs', ['action' => 'serial.metadata_updated']);
    }

    public function test_serial_from_another_purchase_is_rejected_even_for_same_product(): void
    {
        $this->actingAs($this->user());
        [$purchase, $product, $serials] = $this->purchaseWithSerials(1);
        [, , $otherSerials] = $this->purchaseWithSerials(1, $product);

        $this->expectException(ValidationException::class);
        try {
            app(SerialMetadataUpdateService::class)->updateBulk($purchase, [$serials->first()->id, $otherSerials->first()->id], ['notes' => 'Không được lưu'], 'Sai phạm vi phiếu');
        } finally {
            $this->assertNull($serials->first()->fresh()->notes);
            $this->assertNull($otherSerials->first()->fresh()->notes);
        }
    }

    public function test_endpoint_rejects_identity_fields_and_sold_serial(): void
    {
        $this->actingAs($this->user());
        [$purchase, , $serials] = $this->purchaseWithSerials(1);
        $serial = $serials->first();
        $original = $serial->serial;

        $this->patch(route('inventory.serial.metadata.bulk-update', $purchase), ['serial_ids' => [$serial->id], 'serial' => 'CHANGED', 'notes' => 'Ghi chú', 'reason' => 'Kiểm tra trường khóa'])
            ->assertSessionHasErrors('serial');
        $serial->update(['status' => 'sold', 'sold_at' => now()]);
        $this->patch(route('inventory.serial.metadata.bulk-update', $purchase), ['serial_ids' => [$serial->id], 'notes' => 'Không được lưu', 'reason' => 'Serial đã bán'])
            ->assertSessionHasErrors('serial_ids');
        $this->assertSame($original, $serial->fresh()->serial);
        $this->assertNull($serial->fresh()->notes);
    }

    public function test_page_lists_only_available_serials_from_selected_purchase(): void
    {
        $this->actingAs($this->user());
        [$purchase, , $serials] = $this->purchaseWithSerials(2);
        $sold = $serials->first();
        $sold->update(['status' => 'sold', 'sold_at' => now()]);
        $available = $serials->last();

        $this->get(route('inventory.serial.metadata.index', ['purchase_id' => $purchase->id]))
            ->assertOk()->assertSee($available->serial)->assertDontSee($sold->serial)
            ->assertSee(route('inventory.serial.metadata.bulk-update', $purchase), false)
            ->assertSee(__('serial_metadata.safety_notice'));
    }

    public function test_metadata_endpoints_require_inventory_edit_permission(): void
    {
        [$purchase, , $serials] = $this->purchaseWithSerials(1);
        $employee = $this->user();
        $employee->update(['role' => 'employee']);

        $this->actingAs($employee)->get(route('inventory.serial.metadata.index'))->assertForbidden();
        $this->patch(route('inventory.serial.metadata.bulk-update', $purchase), ['serial_ids' => [$serials->first()->id], 'notes' => 'Không lưu', 'reason' => 'Không quyền'])->assertForbidden();
        $this->assertNull($serials->first()->fresh()->notes);
    }

    private function purchaseWithSerials(int $count, ?Product $product = null): array
    {
        $user = User::query()->where('role', 'super_admin')->first() ?: $this->user();
        $warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');
        $partnerId = DB::table('partners')->insertGetId(['role' => 'supplier', 'type' => 'company', 'name' => 'Nhà cung cấp '.uniqid(), 'phone' => '0900000000', 'address' => 'Địa chỉ', 'created_at' => now(), 'updated_at' => now()]);
        $purchase = InventoryDocument::query()->create(['partner_id' => $partnerId, 'created_by' => $user->id, 'warehouse_id' => $warehouseId, 'type' => 'purchase', 'code' => 'MH-'.uniqid(), 'document_date' => now(), 'payment_method' => 'paid', 'payment_status' => 'paid']);
        $product ??= $this->product();
        $item = $purchase->items()->create(['product_id' => $product->id, 'quantity' => $count, 'gross_unit_price' => 1000, 'net_unit_price' => 1000, 'vat_rate' => 0, 'tax_amount' => 0, 'line_total' => 1000 * $count, 'condition' => 'new']);
        DB::table('stock_movements')->insert(['product_id' => $product->id, 'warehouse_id' => $warehouseId, 'document_id' => $purchase->id, 'user_id' => $user->id, 'type' => 'purchase', 'quantity_delta' => $count, 'unit_cost' => 1000, 'reference' => $purchase->code, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('accounting_transactions')->insert(['account_id' => DB::table('accounting_accounts')->value('id'), 'document_id' => $purchase->id, 'partner_id' => $partnerId, 'created_by' => $user->id, 'direction' => 'payment', 'source' => 'document', 'category' => 'Chi mua hàng', 'transaction_date' => now()->toDateString(), 'amount' => 1000 * $count, 'reference' => $purchase->code, 'created_at' => now(), 'updated_at' => now()]);
        $serials = collect();
        for ($index = 0; $index < $count; $index++) {
            $serials->push(SerialNumber::query()->create(['product_id' => $product->id, 'warehouse_id' => $warehouseId, 'source_document_item_id' => $item->id, 'serial' => 'SERIAL-'.uniqid().'-'.$index, 'condition' => 'new', 'status' => 'available', 'received_at' => now()]));
        }

        return [$purchase, $product, $serials];
    }

    private function user(): User
    {
        return User::query()->create(['name' => 'Kiểm thử metadata', 'email' => 'serial-meta-'.uniqid().'@test.local', 'password' => bcrypt('password'), 'role' => 'super_admin', 'active' => true]);
    }

    private function product(): Product
    {
        $unitId = DB::table('units')->insertGetId(['name' => 'Đơn vị '.uniqid(), 'serial_factor' => 1, 'created_at' => now(), 'updated_at' => now()]);

        return Product::query()->create(['unit_id' => $unitId, 'name' => 'Sản phẩm '.uniqid(), 'sku' => 'META-'.uniqid(), 'active' => true]);
    }
}
