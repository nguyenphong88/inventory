<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Models\UserPermission;
use App\Models\WarrantyCaseEvent;
use App\Services\WarrantyCaseService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class WarrantyCaseIntakeFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inventory.warranty_management_enabled' => true]);
    }

    public function test_warranty_intake_accepts_only_a_sold_serial_with_remaining_store_warranty(): void
    {
        $fixture = $this->fixture();

        $info = $this->service()->serialInfo($fixture['serial'], $fixture['category_id'], $fixture['product_id']);

        $this->assertTrue($info['found']);
        $this->assertTrue($info['eligible']);
        $this->assertSame($fixture['product_id'], $info['product_id']);
        $this->assertSame($fixture['sale_document_id'], $info['sale_document_id']);

        $case = $this->service()->create($this->payload($fixture), $fixture['user_id']);

        $this->assertSame('warranty', $case->service_type);
        $this->assertSame($fixture['serial_id'], $case->serial_number_id);
        $this->assertSame($fixture['sale_document_id'], $case->sale_document_id);
        $this->assertSame('received', $case->status);

        $expired = $this->fixture(soldAt: now()->subMonths(13), warrantyMonths: 12);

        try {
            $this->service()->create($this->payload($expired), $expired['user_id']);
            $this->fail('Warranty intake should reject an expired serial as eligible.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('eligibility', $exception->errors());
        }

        $this->assertDatabaseMissing('warranty_cases', ['serial_number_id' => $expired['serial_id']]);
    }

    public function test_warranty_intake_rejects_a_serial_that_has_not_been_sold(): void
    {
        $fixture = $this->fixture(serialStatus: 'available', attachSaleItem: false);

        try {
            $this->service()->create($this->payload($fixture), $fixture['user_id']);
            $this->fail('Warranty intake should require a serial sold by the store.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('serial_text', $exception->errors());
        }

        $this->assertDatabaseMissing('warranty_cases', ['serial_text' => $fixture['serial']]);
    }

    public function test_repair_service_accepts_an_external_serial_when_a_product_is_selected(): void
    {
        $fixture = $this->fixture();
        $rootCategoryId = DB::table('product_categories')->insertGetId(['name' => 'External Root '.uniqid(), 'vat_rate' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $parentCategoryId = DB::table('product_categories')->insertGetId(['name' => 'External Parent '.uniqid(), 'parent_id' => $rootCategoryId, 'vat_rate' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $siblingCategoryId = DB::table('product_categories')->insertGetId(['name' => 'External Sibling '.uniqid(), 'parent_id' => $rootCategoryId, 'vat_rate' => 0, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('product_categories')->where('id', $fixture['category_id'])->update(['parent_id' => $parentCategoryId]);
        $externalSerial = 'EXTERNAL-'.uniqid();
        $payload = $this->payload($fixture, [
            'service_type' => 'repair_service',
            'eligibility' => 'not_sold_here',
            'serial_text' => $externalSerial,
            'product_category_id' => $rootCategoryId,
        ]);

        $case = $this->service()->create($payload, $fixture['user_id']);

        $this->assertSame('repair_service', $case->service_type);
        $this->assertSame($externalSerial, $case->serial_text);
        $this->assertSame($fixture['product_id'], $case->product_id);
        $this->assertSame($fixture['category_id'], $case->items()->first()->product_category_id);
        $this->assertNull($case->serial_number_id);
        $this->assertNull($case->sale_document_id);

        $this->expectException(ValidationException::class);
        $this->service()->create([...$payload, 'serial_text' => 'SIBLING-'.uniqid(), 'product_category_id' => $siblingCategoryId], $fixture['user_id']);
    }

    public function test_parent_category_finds_and_accepts_serial_from_a_descendant_category(): void
    {
        $fixture = $this->fixture();
        $rootCategoryId = DB::table('product_categories')->insertGetId([
            'name' => 'Root Warranty Category '.uniqid(),
            'vat_rate' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $parentCategoryId = DB::table('product_categories')->insertGetId([
            'name' => 'Parent Warranty Category '.uniqid(),
            'parent_id' => $rootCategoryId,
            'vat_rate' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $siblingCategoryId = DB::table('product_categories')->insertGetId(['name' => 'Sibling Warranty Category '.uniqid(), 'parent_id' => $rootCategoryId, 'vat_rate' => 0, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('product_categories')->where('id', $fixture['category_id'])->update([
            'parent_id' => $parentCategoryId,
        ]);

        $info = $this->service()->serialInfo($fixture['serial'], $rootCategoryId);

        $this->assertTrue($info['found']);
        $this->assertSame($fixture['product_id'], $info['product_id']);
        $this->assertTrue($this->service()->serialInfo($fixture['serial'], $parentCategoryId)['found']);
        $this->assertTrue($this->service()->serialInfo($fixture['serial'], $fixture['category_id'])['found']);
        $this->assertFalse($this->service()->serialInfo($fixture['serial'], $siblingCategoryId)['found']);
        $this->actingAs(User::query()->findOrFail($fixture['user_id']))
            ->getJson(route('warranty-cases.serial', ['serial' => $fixture['serial'], 'category_id' => $parentCategoryId]))
            ->assertOk()
            ->assertJson(['found' => true, 'product_id' => $fixture['product_id']]);
        $this->getJson(route('warranty-cases.serial', ['serial' => $fixture['serial'], 'category_id' => $siblingCategoryId]))
            ->assertOk()
            ->assertJson(['found' => false, 'exists' => true]);
        $this->assertEqualsCanonicalizing(
            [$rootCategoryId, $parentCategoryId, $fixture['category_id'], $siblingCategoryId],
            \App\Models\ProductCategory::descendantIds($rootCategoryId)->all(),
        );

        $case = $this->service()->create($this->payload($fixture, [
            'product_category_id' => $rootCategoryId,
        ]), $fixture['user_id']);

        $this->assertSame($fixture['serial_id'], $case->serial_number_id);
        $this->assertSame($fixture['category_id'], $case->items()->first()->product_category_id);
    }

    public function test_duplicate_serial_cannot_be_created_for_another_selected_product(): void
    {
        $fixture = $this->fixture();
        $otherProductId = DB::table('products')->insertGetId([
            'product_category_id' => $fixture['category_id'],
            'unit_id' => $fixture['unit_id'],
            'name' => 'Duplicate Serial Product '.uniqid(),
            'sku' => 'DUPLICATE-'.uniqid(),
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        try {
            DB::table('serial_numbers')->insert([
                'product_id' => $otherProductId,
                'warehouse_id' => $fixture['warehouse_id'],
                'serial' => $fixture['serial'],
                'condition' => 'new',
                'status' => 'available',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('MySQL must reject a duplicate serial for another product.');
        } catch (QueryException $exception) {
            $this->assertSame(1062, (int) ($exception->errorInfo[1] ?? 0));
        }

        $info = $this->service()->serialInfo(
            $fixture['serial'],
            $fixture['category_id'],
            $fixture['product_id'],
        );

        $this->assertTrue($info['found']);
        $this->assertArrayNotHasKey('ambiguous', $info);
        $this->assertSame(1, DB::table('serial_numbers')->where('serial', $fixture['serial'])->count());
    }

    public function test_known_serial_cannot_be_received_as_an_external_repair_for_another_product(): void
    {
        $fixture = $this->fixture();
        $otherCategoryId = DB::table('product_categories')->insertGetId([
            'name' => 'External Repair Category '.uniqid(),
            'vat_rate' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherProductId = DB::table('products')->insertGetId([
            'product_category_id' => $otherCategoryId,
            'unit_id' => $fixture['unit_id'],
            'name' => 'External Repair Product '.uniqid(),
            'sku' => 'EXTERNAL-REPAIR-'.uniqid(),
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $payload = $this->payload($fixture, [
            'service_type' => 'repair_service',
            'eligibility' => 'not_sold_here',
            'product_category_id' => $otherCategoryId,
            'product_id' => $otherProductId,
        ]);

        try {
            $this->service()->create($payload, $fixture['user_id']);
            $this->fail('A known serial must not be treated as an external repair serial.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('serial_text', $exception->errors());
        }

        $this->assertDatabaseMissing('warranty_cases', ['serial_text' => $fixture['serial']]);
    }

    public function test_http_validation_keeps_intake_input_and_does_not_create_a_case(): void
    {
        $fixture = $this->fixture();
        $user = User::query()->findOrFail($fixture['user_id']);
        $payload = $this->payload($fixture, [
            'service_type' => 'repair_service',
            'eligibility' => 'not_sold_here',
            'serial_text' => 'EXTERNAL-VALIDATION-'.uniqid(),
            'product_id' => null,
            'attachments' => [UploadedFile::fake()->create('unsafe.php', 1, 'application/x-php')],
            'shipments' => [[
                'stage' => 'incoming',
                'status' => 'pending',
                'tracking_code' => 'TRACK-KEEP-001',
            ]],
        ]);

        $response = $this->actingAs($user)
            ->from('http://localhost/warranty-management/create')
            ->post('http://localhost/warranty-management', $payload);

        $response
            ->assertRedirect('http://localhost/warranty-management/create')
            ->assertSessionHasErrors('attachments.0')
            ->assertSessionHasInput('serial_text', $payload['serial_text'])
            ->assertSessionHasInput('customer_name', $payload['customer_name'])
            ->assertSessionHasInput('shipments.0.tracking_code', 'TRACK-KEEP-001');
        $this->assertDatabaseMissing('warranty_cases', ['serial_text' => $payload['serial_text']]);
    }

    public function test_warranty_creator_can_quick_create_only_an_external_repair_product_without_stock(): void
    {
        $fixture = $this->fixture();
        $user = User::query()->findOrFail($fixture['user_id']);
        $user->update(['role' => 'employee']);
        UserPermission::query()->create([
            'user_id' => $user->id,
            'module' => 'warranty_cases',
            'action' => 'create',
        ]);

        $this->actingAs($user)
            ->get('http://localhost/warranty-management/create')
            ->assertOk()
            ->assertSee('data-open-quick-product', false)
            ->assertDontSee('id="open-quick-customer"', false);

        $movementCount = DB::table('stock_movements')->count();
        $serialCount = DB::table('serial_numbers')->count();
        $name = 'External Repair Product '.uniqid();
        $sku = 'EXT-REPAIR-'.uniqid();

        $response = $this->actingAs($user)
            ->post('http://localhost/warranty-management/quick-product', [
                'name' => $name,
                'sku' => $sku,
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
                'serial_text' => 'EXTERNAL-QUICK-'.uniqid(),
                'eligibility' => 'not_sold_here',
                'service_type' => 'repair_service',
            ]);

        $response->assertCreated()
            ->assertJsonPath('name', $name)
            ->assertJsonPath('sku', $sku);
        $this->assertDatabaseHas('products', ['name'=>$name,'sku'=>$sku]);
        $this->assertSame($movementCount, DB::table('stock_movements')->count());
        $this->assertSame($serialCount, DB::table('serial_numbers')->count());

        $this->actingAs($user)
            ->postJson('http://localhost/warranty-management/quick-product', [
                'name' => 'Unsafe Existing Serial '.uniqid(),
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
                'serial_text' => $fixture['serial'],
                'eligibility' => 'not_sold_here',
                'service_type' => 'repair_service',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('context');

        $this->actingAs($user)
            ->postJson('http://localhost/warranty-management/quick-product', [
                'name' => 'Unsafe Warranty Context '.uniqid(),
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
                'serial_text' => 'EXTERNAL-WARRANTY-'.uniqid(),
                'eligibility' => 'eligible',
                'service_type' => 'warranty',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('context');
    }

    public function test_quick_external_product_dialog_targets_the_current_multi_item_row(): void
    {
        $source = file_get_contents(resource_path('views/warranty-cases/form.blade.php'));
        $compiled = app('blade.compiler')->compileString($source);

        $this->assertStringContainsString('data-open-quick-product hidden', $compiled);
        $this->assertStringContainsString('name="sku"', $compiled);
        $this->assertStringContainsString('name="serial_text"', $compiled);
        $this->assertStringContainsString('name="eligibility"', $compiled);
        $this->assertStringContainsString('name="service_type"', $compiled);
        $this->assertStringContainsString('row.dataset.externalSerial=serial.value.trim()', $source);
        $this->assertStringContainsString('quickProductTargetRow=row', $source);
        $this->assertStringContainsString('const target=quickProductTargetRow', $source);
        $this->assertStringContainsString('targetProduct.value=String(data.id)', $source);
        $this->assertStringContainsString('oldItems.forEach(addItem)', $source);
        $this->assertStringNotContainsString('const row=list.lastElementChild', $source);
    }

    public function test_intake_product_rows_share_thumbnail_and_optional_quick_image_contract(): void
    {
        $fixture = $this->fixture();

        $this->actingAs(User::query()->findOrFail($fixture['user_id']))
            ->get('http://localhost/warranty-management/create')
            ->assertOk()
            ->assertSee('data-item-thumbnail', false)
            ->assertSee('data-image-url=', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false)
            ->assertDontSee("asset('css/graphite-modules.css')", false);

        $view = file_get_contents(__DIR__.'/../../../resources/views/warranty-cases/form.blade.php');
        $this->assertStringContainsString('body:new FormData(quickForm)', $view);
        $this->assertStringContainsString('syncProductThumbnail(); reindex();', $view);
        $this->assertStringContainsString("data.image_url||defaultProductImage", $view);
        $this->assertStringContainsString("data.uses_default_image||data.image_fallback?'1':'0'", $view);
        $this->assertStringContainsString("thumbnailImage.style.opacity = usesFallback ? '0.5' : '1'", $view);
    }

    public function test_shared_chat_layout_reserves_action_space_and_yields_to_mobile_menu(): void
    {
        $layout = file_get_contents(__DIR__.'/../../../resources/views/layouts/app.blade.php');
        $chat = file_get_contents(__DIR__.'/../../../resources/views/chat/widget.blade.php');

        $this->assertStringContainsString("<body @class(['has-internal-chat'", $layout);
        $this->assertStringContainsString('body.has-internal-chat .main{padding-bottom:calc(84px + env(safe-area-inset-bottom))!important}', $chat);
        $this->assertStringContainsString('body.menu-open #internal-chat{visibility:hidden!important;opacity:0!important;pointer-events:none!important}', $chat);
    }

    public function test_an_open_case_for_the_same_serial_cannot_be_created_twice(): void
    {
        $fixture = $this->fixture();
        $first = $this->service()->create($this->payload($fixture), $fixture['user_id']);

        try {
            $this->service()->create($this->payload($fixture), $fixture['user_id']);
            $this->fail('A serial must not have two open warranty cases.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('serial_text', $exception->errors());
        }

        $this->assertSame(1, DB::table('warranty_cases')->where('serial_number_id', $fixture['serial_id'])->count());
        $this->assertDatabaseHas('warranty_cases', ['id' => $first->id, 'status' => 'received']);
    }

    public function test_selected_product_must_belong_to_the_selected_category(): void
    {
        $fixture = $this->fixture();
        $otherCategoryId = DB::table('product_categories')->insertGetId([
            'name' => 'Other Warranty Category '.uniqid(),
            'vat_rate' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $payload = $this->payload($fixture, [
            'service_type' => 'repair_service',
            'eligibility' => 'not_sold_here',
            'serial_text' => 'CATEGORY-MISMATCH-'.uniqid(),
            'product_category_id' => $otherCategoryId,
        ]);

        try {
            $this->service()->create($payload, $fixture['user_id']);
            $this->fail('A product outside the selected category should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product_id', $exception->errors());
        }

        $this->assertDatabaseMissing('warranty_cases', ['serial_text' => $payload['serial_text']]);
    }

    public function test_expected_return_days_calculates_date_and_case_event_are_atomic(): void
    {
        $fixture = $this->fixture();
        $payload = $this->payload($fixture, [
            'received_date' => '2026-07-12',
            'expected_return_days' => 9,
        ]);

        $case = $this->service()->create($payload, $fixture['user_id']);

        $this->assertSame('2026-07-21', $case->expected_return_date?->toDateString());
        $this->assertSame(9, $case->expected_return_days);
        $this->assertDatabaseHas('warranty_case_events', [
            'warranty_case_id' => $case->id,
            'user_id' => $fixture['user_id'],
            'from_status' => null,
            'to_status' => 'received',
            'action' => 'intake',
        ]);

        $rollbackFixture = $this->fixture();
        $caseCount = DB::table('warranty_cases')->count();
        $eventCount = DB::table('warranty_case_events')->count();
        $failIntakeEvent = true;
        WarrantyCaseEvent::creating(function () use (&$failIntakeEvent): void {
            if ($failIntakeEvent) {
                throw new RuntimeException('Forced intake event failure.');
            }
        });

        try {
            $this->service()->create($this->payload($rollbackFixture), $rollbackFixture['user_id']);
            $this->fail('The case must roll back when its intake event cannot be created.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Forced intake event failure.', $exception->getMessage());
        } finally {
            $failIntakeEvent = false;
        }

        $this->assertSame($caseCount, DB::table('warranty_cases')->count());
        $this->assertSame($eventCount, DB::table('warranty_case_events')->count());
        $this->assertDatabaseMissing('warranty_cases', ['serial_number_id' => $rollbackFixture['serial_id']]);
    }

    private function fixture(
        string $serialStatus = 'sold',
        bool $attachSaleItem = true,
        mixed $soldAt = null,
        int $warrantyMonths = 12,
    ): array {
        $now = now();
        $soldAt ??= now()->subMonth();
        $userId = DB::table('users')->insertGetId([
            'name' => 'Warranty Intake User',
            'email' => 'warranty-intake-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $categoryId = DB::table('product_categories')->insertGetId([
            'name' => 'Warranty Category '.uniqid(),
            'vat_rate' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Warranty Unit '.uniqid(),
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'product_category_id' => $categoryId,
            'unit_id' => $unitId,
            'name' => 'Warranty Product '.uniqid(),
            'sku' => 'WARRANTY-'.uniqid(),
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'customer',
            'type' => 'individual',
            'name' => 'Warranty Customer',
            'phone' => '0900000000',
            'address' => 'Warranty test address',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warrantyId = DB::table('warranties')->insertGetId([
            'name' => 'Warranty '.$warrantyMonths.' months '.uniqid(),
            'months' => $warrantyMonths,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');
        $saleDocumentId = DB::table('documents')->insertGetId([
            'partner_id' => $partnerId,
            'created_by' => $userId,
            'warehouse_id' => $warehouseId,
            'type' => 'sale',
            'code' => 'SALE-WARRANTY-'.uniqid(),
            'document_date' => $soldAt->toDateString(),
            'payment_method' => 'paid',
            'payment_status' => 'paid',
            'subtotal' => 100000,
            'tax_total' => 0,
            'grand_total' => 100000,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $saleItemId = DB::table('document_items')->insertGetId([
            'document_id' => $saleDocumentId,
            'product_id' => $productId,
            'warranty_id' => $warrantyId,
            'quantity' => 1,
            'gross_unit_price' => 100000,
            'net_unit_price' => 100000,
            'vat_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 100000,
            'condition' => 'new',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $serial = 'WARRANTY-SERIAL-'.uniqid();
        $serialId = DB::table('serial_numbers')->insertGetId([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'sale_document_item_id' => $attachSaleItem ? $saleItemId : null,
            'serial' => $serial,
            'condition' => 'new',
            'status' => $serialStatus,
            'received_at' => $now->copy()->subMonths(2),
            'sold_at' => $attachSaleItem ? $soldAt : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return compact(
            'userId',
            'categoryId',
            'unitId',
            'productId',
            'partnerId',
            'warrantyId',
            'warehouseId',
            'saleDocumentId',
            'saleItemId',
            'serial',
            'serialId',
        ) + [
            'user_id' => $userId,
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'product_id' => $productId,
            'partner_id' => $partnerId,
            'warehouse_id' => $warehouseId,
            'serial_id' => $serialId,
            'sale_document_id' => $saleDocumentId,
        ];
    }

    private function payload(array $fixture, array $overrides = []): array
    {
        return array_replace([
            'service_type' => 'warranty',
            'eligibility' => 'eligible',
            'serial_text' => $fixture['serial'],
            'product_category_id' => $fixture['category_id'],
            'product_id' => $fixture['product_id'],
            'customer_id' => $fixture['partner_id'],
            'customer_name' => 'Current Warranty Customer',
            'customer_phone' => '0911111111',
            'received_date' => now()->toDateString(),
            'expected_return_days' => 7,
            'symptoms' => 'Device does not power on.',
            'physical_condition' => 'No visible damage.',
            'accessories' => 'Power cable.',
            'shipping_cost' => 0,
            'service_estimate' => 0,
            'service_cost' => 0,
            'refund_amount' => 0,
        ], $overrides);
    }

    private function service(): WarrantyCaseService
    {
        return app(WarrantyCaseService::class);
    }

    public function test_one_case_accepts_multiple_items_with_independent_snapshots(): void
    {
        $first = $this->fixture();
        $second = $this->fixture();
        $payload = $this->payload($first, [
            'items' => [
                ['serial_text'=>$first['serial'],'product_category_id'=>$first['category_id'],'product_id'=>$first['product_id'],'eligibility'=>'eligible','symptoms'=>'Không lên nguồn','physical_condition'=>'Không móp','accessories'=>'Sạc'],
                ['serial_text'=>$second['serial'],'product_category_id'=>$second['category_id'],'product_id'=>$second['product_id'],'eligibility'=>'eligible','symptoms'=>'Mất hình','physical_condition'=>'Trầy nhẹ','accessories'=>'Không'],
            ],
        ]);

        $case = $this->service()->create($payload, $first['user_id']);

        $this->assertCount(2, $case->items);
        $this->assertSame(['Không lên nguồn', 'Mất hình'], $case->items->pluck('symptoms')->all());
        $this->assertSame([$first['serial_id'], $second['serial_id']], $case->items->pluck('serial_number_id')->all());
        $this->assertSame($first['serial_id'], $case->serial_number_id, 'Cột legacy phải mirror item đầu.');
    }

    public function test_legacy_single_item_payload_is_preserved_as_the_first_item(): void
    {
        $fixture = $this->fixture();
        $case = $this->service()->create($this->payload($fixture), $fixture['user_id']);
        $item = $case->items->sole();

        $this->assertSame($case->serial_number_id, $item->serial_number_id);
        $this->assertSame($case->product_id, $item->product_id);
        $this->assertSame($case->serial_text, $item->serial_text);
        $this->assertSame($case->eligibility, $item->eligibility);
        $this->assertSame($case->symptoms, $item->symptoms);
        $this->assertSame($case->physical_condition, $item->physical_condition);
        $this->assertSame($case->accessories, $item->accessories);
    }

    public function test_repair_case_can_mix_system_and_external_items_and_reject_duplicate_serials(): void
    {
        $fixture = $this->fixture();
        $external = 'EXT-'.uniqid();
        $items = [
            ['serial_text'=>$fixture['serial'],'product_category_id'=>$fixture['category_id'],'product_id'=>$fixture['product_id'],'eligibility'=>'eligible','symptoms'=>'Lỗi hệ thống'],
            ['serial_text'=>$external,'product_category_id'=>$fixture['category_id'],'product_id'=>$fixture['product_id'],'eligibility'=>'not_sold_here','symptoms'=>'Lỗi ngoài hệ thống'],
        ];
        $case = $this->service()->create($this->payload($fixture, ['service_type'=>'repair_service','items'=>$items]), $fixture['user_id']);
        $this->assertCount(2, $case->items);
        $this->assertNull($case->items->last()->serial_number_id);

        $duplicate = $this->payload($fixture, ['service_type'=>'repair_service','items'=>[$items[1], $items[1]]]);
        try {
            $this->service()->create($duplicate, $fixture['user_id']);
            $this->fail('Không được tạo phiếu có serial trùng trong cùng phiếu.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }
    }

    public function test_intake_wizard_keeps_one_stable_panel_and_submits_from_the_final_step(): void
    {
        $view = file_get_contents(resource_path('views/warranty-cases/form.blade.php'));
        $styles = file_get_contents(public_path('css/graphite-modules.css'));

        $this->assertStringContainsString('class="document-shell warranty-wizard-frame"', $view);
        $this->assertStringContainsString('id="warranty-intake" novalidate', $view);
        $this->assertStringContainsString('querySelectorAll(\':scope > [data-warranty-step]\')', $view);
        $this->assertStringContainsString('id="warranty-step-submit" hidden', $view);
        $this->assertStringContainsString('submit.hidden = current !== sections.length - 1;', $view);
        $this->assertStringContainsString('const firstInvalidBefore = limit =>', $view);
        $this->assertStringContainsString('const invalid = firstInvalidBefore(destination);', $view);
        $this->assertStringContainsString('revealInvalid(invalid);', $view);
        $this->assertStringContainsString('form.requestSubmit(submit);', $view);
        $this->assertStringContainsString('.graphite-warranty-intake .warranty-step-panel', $styles);
        $this->assertStringContainsString('grid-auto-flow: column;', $styles);
    }
}
