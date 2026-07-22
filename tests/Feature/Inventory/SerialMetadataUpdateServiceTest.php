<?php

namespace Tests\Feature\Inventory;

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

    public function test_sold_serial_metadata_update_is_audited_without_changing_identity_or_stock_links(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $serial = $this->serial($this->product(), 'sold');
        $identity = $serial->only(['serial', 'product_id', 'warehouse_id', 'status', 'source_document_item_id', 'sale_document_item_id']);

        $count = app(SerialMetadataUpdateService::class)->updateSingle($serial, [
            'purchase_warranty_months' => 12,
            'purchase_warranty_started_at' => '2026-01-15',
            'manufacturer_warranty_provider' => 'Hãng A',
            'manufacturer_warranty_until' => '2027-01-15',
            'notes' => 'Giữ nguyên lịch sử bán.',
            'serial' => 'MUST-NOT-CHANGE',
        ], 'Bổ sung metadata sau bán');

        $this->assertSame(1, $count);
        $serial->refresh();
        $this->assertSame($identity, $serial->only(array_keys($identity)));
        $this->assertSame(12, $serial->purchase_warranty_months);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'serial.metadata_updated',
            'subject_id' => $serial->id,
            'reason' => 'Bổ sung metadata sau bán',
        ]);
        $audit = DB::table('activity_logs')->where('subject_id', $serial->id)->where('action', 'serial.metadata_updated')->sole();
        $this->assertNotNull($audit->created_at);
        $this->assertNull(json_decode($audit->before, true)['purchase_warranty_months']);
        $this->assertSame(12, json_decode($audit->after, true)['purchase_warranty_months']);
    }

    public function test_available_or_unreceived_serial_is_rejected_without_audit(): void
    {
        $this->actingAs($this->user());
        foreach ([$this->serial($this->product(), 'available'), $this->serial($this->product(), 'sold', null)] as $serial) {
            try {
                app(SerialMetadataUpdateService::class)->updateSingle($serial, ['notes' => 'Không được lưu'], 'Kiểm tra');
                $this->fail('Serial không hợp lệ đã được cập nhật.');
            } catch (ValidationException) {
                $this->assertNull($serial->fresh()->notes);
            }
        }
        $this->assertDatabaseMissing('activity_logs', ['action' => 'serial.metadata_updated']);
    }

    public function test_selected_bulk_rolls_back_when_one_serial_belongs_to_another_product(): void
    {
        $this->actingAs($this->user());
        $product = $this->product();
        $valid = $this->serial($product, 'sold');
        $other = $this->serial($this->product(), 'sold');

        try {
            app(SerialMetadataUpdateService::class)->updateBulk($product, 'selected', [$valid->id, $other->id], ['notes' => 'Không được lưu'], 'Kiểm tra rollback');
            $this->fail('Batch khác sản phẩm đã được cập nhật.');
        } catch (ValidationException) {
            $this->assertNull($valid->fresh()->notes);
        }
        $this->assertDatabaseMissing('activity_logs', ['action' => 'serial.metadata_updated']);
    }

    public function test_all_sold_updates_every_eligible_serial_of_product_only(): void
    {
        $this->actingAs($this->user());
        $product = $this->product();
        $first = $this->serial($product, 'sold');
        $second = $this->serial($product, 'sold');
        $available = $this->serial($product, 'available');

        $count = app(SerialMetadataUpdateService::class)->updateBulk($product, 'all_sold', [], ['notes' => 'Cập nhật chung'], 'Bổ sung ghi chú');

        $this->assertSame(2, $count);
        $this->assertSame('Cập nhật chung', $first->fresh()->notes);
        $this->assertSame('Cập nhật chung', $second->fresh()->notes);
        $this->assertNull($available->fresh()->notes);
    }

    public function test_all_sold_rejects_more_than_two_hundred_without_partial_update(): void
    {
        $this->actingAs($this->user());
        $product = $this->product();
        $warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');
        $now = now();
        $rows = [];
        for ($index = 0; $index <= SerialMetadataUpdateService::MAX_BATCH; $index++) {
            $rows[] = ['product_id' => $product->id, 'warehouse_id' => $warehouseId, 'serial' => 'LIMIT-'.uniqid().'-'.$index, 'condition' => 'new', 'status' => 'sold', 'received_at' => $now, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('serial_numbers')->insert($rows);

        $this->expectException(ValidationException::class);
        try {
            app(SerialMetadataUpdateService::class)->updateBulk($product, 'all_sold', [], ['notes' => 'Không được lưu'], 'Kiểm tra giới hạn');
        } finally {
            $this->assertSame(0, SerialNumber::query()->where('product_id', $product->id)->whereNotNull('notes')->count());
        }
    }

    public function test_metadata_endpoints_require_inventory_edit_permission(): void
    {
        $serial = $this->serial($this->product(), 'sold');
        $employee = $this->user();
        $employee->update(['role' => 'employee']);

        $this->actingAs($employee)
            ->patch(route('inventory.serial.metadata.update', $serial), ['notes' => 'Không được lưu', 'reason' => 'Không có quyền'])
            ->assertForbidden();
        $this->get(route('inventory.serial.metadata.index'))->assertForbidden();

        $this->assertNull($serial->fresh()->notes);
    }

    public function test_endpoint_rejects_immutable_fields_and_accepts_safe_metadata(): void
    {
        $this->actingAs($this->user());
        $serial = $this->serial($this->product(), 'sold');
        $original = $serial->serial;

        $this->from(route('inventory.serial.show', $serial))
            ->patch(route('inventory.serial.metadata.update', $serial), ['serial' => 'CHANGED', 'notes' => 'Ghi chú', 'reason' => 'Kiểm tra trường khóa'])
            ->assertRedirect()
            ->assertSessionHasErrors('serial');
        $this->assertSame($original, $serial->fresh()->serial);

        $this->patch(route('inventory.serial.metadata.update', $serial), ['notes' => 'Ghi chú hợp lệ', 'reason' => 'Bổ sung ghi chú'])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('Ghi chú hợp lệ', $serial->fresh()->notes);
    }

    public function test_serial_detail_shows_single_form_and_audit_history_to_editor(): void
    {
        $this->actingAs($this->user());
        $serial = $this->serial($this->product(), 'sold');
        app(SerialMetadataUpdateService::class)->updateSingle($serial, ['notes' => 'Nội dung lịch sử'], 'Lý do hiển thị');

        $this->get(route('inventory.serial.show', $serial))
            ->assertOk()
            ->assertSee(__('serial_metadata.single_heading'))
            ->assertSee('Lý do hiển thị')
            ->assertSee('Nội dung lịch sử');
    }

    public function test_bulk_controls_are_hidden_without_inventory_edit_permission(): void
    {
        $product = $this->product();
        $this->serial($product, 'sold');
        $employee = $this->user();
        $employee->update(['role' => 'employee']);
        DB::table('user_permissions')->insert(['user_id' => $employee->id, 'module' => 'inventory', 'action' => 'view', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($employee)
            ->get(route('inventory.show', [$product, 'warehouse_id' => DB::table('warehouses')->where('is_default', true)->value('id')]))
            ->assertOk()
            ->assertDontSee(__('serial_metadata.open_page'))
            ->assertDontSee('serial-metadata-bulk', false);
    }

    public function test_metadata_page_filters_by_serial_product_name_and_sku(): void
    {
        $this->actingAs($this->user());
        $firstProduct = $this->product();
        $firstProduct->update(['name' => 'Máy lọc chuyên dụng', 'sku' => 'FILTER-SKU-ONE']);
        $first = $this->serial($firstProduct, 'sold');
        $first->update(['serial' => 'FILTER-SERIAL-ONE']);
        $secondProduct = $this->product();
        $second = $this->serial($secondProduct, 'sold');

        $this->get(route('inventory.serial.metadata.index', ['q' => 'FILTER-SERIAL-ONE']))->assertOk()->assertSee($first->serial)->assertDontSee($second->serial);
        $this->get(route('inventory.serial.metadata.index', ['q' => 'Máy lọc']))->assertOk()->assertSee($first->serial)->assertDontSee($second->serial);
        $this->get(route('inventory.serial.metadata.index', ['q' => 'FILTER-SKU-ONE']))->assertOk()->assertSee($first->serial)->assertDontSee($second->serial);
        $this->get(route('inventory.serial.metadata.index', ['product_id' => $secondProduct->id]))->assertOk()->assertSee($second->serial)->assertDontSee($first->serial);
    }

    public function test_serial_prefilter_selects_product_and_inventory_page_only_links_to_new_page(): void
    {
        $this->actingAs($this->user());
        $product = $this->product();
        $serial = $this->serial($product, 'sold');

        $this->get(route('inventory.serial.metadata.index', ['serial_id' => $serial->id]))
            ->assertOk()->assertSee($serial->serial)->assertSee(route('inventory.serial.metadata.bulk-update', $product), false)
            ->assertSee(route('inventory.serial.metadata.index'), false)
            ->assertSee('data-toggle-field', false)->assertSee('data-field-control hidden', false);
        $this->get(route('inventory.show', [$product, 'warehouse_id' => $serial->warehouse_id]))
            ->assertOk()->assertSee(route('inventory.serial.metadata.index', ['product_id' => $product->id]), false)->assertDontSee('serial-metadata-bulk', false);
    }

    public function test_metadata_page_paginates_sold_received_serials_only(): void
    {
        $this->actingAs($this->user());
        $product = $this->product();
        for ($index = 0; $index < 21; $index++) {
            $this->serial($product, 'sold');
        }
        $this->serial($product, 'available');
        $this->serial($product, 'sold', null);

        $this->get(route('inventory.serial.metadata.index', ['product_id' => $product->id]))
            ->assertOk()
            ->assertViewHas('serials', fn ($serials) => $serials->total() === 21 && $serials->count() === 20);
    }

    public function test_bulk_endpoint_updates_only_selected_fields_and_requires_reason(): void
    {
        $this->actingAs($this->user());
        $product = $this->product();
        $serial = $this->serial($product, 'sold');
        $serial->update(['manufacturer_warranty_provider' => 'Hãng cũ']);

        $this->patch(route('inventory.serial.metadata.bulk-update', $product), [
            'mode' => 'selected', 'serial_ids' => [$serial->id], 'apply_fields' => ['notes'], 'notes' => 'Ghi chú chọn lọc',
        ])->assertSessionHasErrors('reason');
        $this->assertNull($serial->fresh()->notes);

        $this->patch(route('inventory.serial.metadata.bulk-update', $product), [
            'mode' => 'selected', 'serial_ids' => [$serial->id], 'apply_fields' => ['notes'], 'notes' => 'Ghi chú chọn lọc',
            'manufacturer_warranty_provider' => 'Không được áp dụng', 'reason' => 'Chỉ cập nhật ghi chú',
        ])->assertSessionHas('success');
        $serial->refresh();
        $this->assertSame('Ghi chú chọn lọc', $serial->notes);
        $this->assertSame('Hãng cũ', $serial->manufacturer_warranty_provider);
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

    private function serial(Product $product, string $status, ?string $receivedAt = '2026-01-15'): SerialNumber
    {
        $warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');

        return SerialNumber::query()->create(['product_id' => $product->id, 'warehouse_id' => $warehouseId, 'serial' => 'SERIAL-'.uniqid(), 'condition' => 'new', 'status' => $status, 'received_at' => $receivedAt]);
    }
}
