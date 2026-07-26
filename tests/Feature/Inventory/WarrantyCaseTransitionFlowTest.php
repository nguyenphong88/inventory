<?php

namespace Tests\Feature\Inventory;

use App\Http\Controllers\WarrantyCaseController;
use App\Models\User;
use App\Models\WarrantyCase;
use App\Services\WarrantyCaseService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WarrantyCaseTransitionFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_warranty_and_repair_cases_use_separate_state_machines(): void
    {
        $fixture = $this->fixture();
        $service = app(WarrantyCaseService::class);

        $warranty = $this->makeCase($fixture, 'warranty', 'inspecting');
        $repair = $this->makeCase($fixture, 'repair_service', 'inspecting');

        $this->assertContains('sent_provider', $service->transitionsFor($warranty));
        $this->assertContains('awaiting_replacement', $service->transitionsFor($warranty));
        $this->assertNotContains('sent_provider', $service->transitionsFor($repair));
        $this->assertNotContains('awaiting_replacement', $service->transitionsFor($repair));
        $this->assertSame(['returned'], $service->transitionsFor(
            $this->makeCase($fixture, 'repair_service', 'ready_return'),
        ));
    }

    public function test_show_page_initializes_warranty_action_permissions_before_rendering(): void
    {
        config(['inventory.warranty_management_enabled' => true]);

        $fixture = $this->fixture();
        $case = $this->makeCase($fixture, 'warranty', 'inspecting');

        $this->actingAs($fixture['user']);
        view()->share('errors', new ViewErrorBag());

        $html = app(WarrantyCaseController::class)->show($case)->render();

        $this->assertStringContainsString(__('ui.warranty_show.print_intake'), $html);
        $this->assertStringContainsString(__('ui.warranty_show.pdf_intake'), $html);
    }

    public function test_repair_service_rejection_uses_service_wording_without_changing_warranty_wording(): void
    {
        config(['inventory.warranty_management_enabled' => true]);

        $fixture = $this->fixture();
        $repair = $this->makeCase($fixture, 'repair_service', 'rejected');
        $warranty = $this->makeCase($fixture, 'warranty', 'rejected');

        $this->actingAs($fixture['user']);
        view()->share('errors', new ViewErrorBag());

        $repairHtml = app(WarrantyCaseController::class)->show($repair)->render();
        $warrantyHtml = app(WarrantyCaseController::class)->show($warranty)->render();
        $repairPrint = app(WarrantyCaseController::class)->print($repair, 'rejection')->render();

        $this->assertStringContainsString(__('ui.warranty_cases.status_repair_rejected'), $repairHtml);
        $this->assertStringContainsString(__('ui.warranty_show.print_service_rejection'), $repairHtml);
        $this->assertStringContainsString(__('ui.warranty_print.title_service_rejection'), $repairPrint);
        $this->assertStringContainsString(__('ui.warranty_cases.status_rejected'), $warrantyHtml);
        $this->assertStringContainsString(__('ui.warranty_show.print_rejection'), $warrantyHtml);
    }

    public function test_sending_to_provider_requires_a_supplier_and_rolls_back(): void
    {
        $fixture = $this->fixture();
        $case = $this->makeCase($fixture, 'warranty', 'inspecting');
        $before = $this->snapshot($case, $fixture['replacement_serial_id']);

        $this->expectValidationError('external_partner_id', function () use ($case, $fixture): void {
            $this->transition($case, ['status' => 'sent_provider'], $fixture['user']);
        });

        $this->assertSnapshotUnchanged($case, $fixture['replacement_serial_id'], $before);

        $updated = $this->transition($case, [
            'status' => 'sent_provider',
            'external_partner_id' => $fixture['supplier_id'],
        ], $fixture['user']);

        $this->assertSame('sent_provider', $updated->status);
        $this->assertSame($fixture['supplier_id'], $updated->external_partner_id);
    }

    public function test_rejection_requires_a_reason_and_ready_return_requires_a_resolution(): void
    {
        $fixture = $this->fixture();
        $received = $this->makeCase($fixture, 'warranty', 'received');
        $inspecting = $this->makeCase($fixture, 'warranty', 'inspecting');

        $this->expectValidationError('denial_reason', function () use ($received, $fixture): void {
            $this->transition($received, ['status' => 'rejected'], $fixture['user']);
        });
        $this->expectValidationError('resolution', function () use ($inspecting, $fixture): void {
            $this->transition($inspecting, ['status' => 'ready_return'], $fixture['user']);
        });

        $this->assertSame('received', $received->fresh()->status);
        $this->assertSame('inspecting', $inspecting->fresh()->status);
        $this->assertSame(0, $received->events()->count());
        $this->assertSame(0, $inspecting->events()->count());
    }

    public function test_replacement_reserves_same_product_serial_and_records_stock_atomically(): void
    {
        $fixture = $this->fixture();
        $case = $this->makeCase($fixture, 'warranty', 'awaiting_replacement');

        $updated = $this->transition($case, [
            'status' => 'ready_return',
            'resolution' => 'replaced',
            'replacement_serial_id' => $fixture['replacement_serial_id'],
            'action' => 'replacement_reserved',
            'note' => 'Replacement selected for customer',
        ], $fixture['user']);

        $this->assertSame('ready_return', $updated->status);
        $this->assertSame('replaced', $updated->resolution);
        $this->assertSame($fixture['replacement_serial_id'], $updated->replacement_serial_id);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['replacement_serial_id'],
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'status' => 'sold',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'user_id' => $fixture['user']->getKey(),
            'type' => 'adjustment',
            'quantity_delta' => -1,
        ]);
        $this->assertDatabaseHas('warranty_case_events', [
            'warranty_case_id' => $case->getKey(),
            'from_status' => 'awaiting_replacement',
            'to_status' => 'ready_return',
            'action' => 'replacement_reserved',
            'note' => 'Replacement selected for customer',
        ]);
    }

    public function test_invalid_replacement_serial_rolls_back_case_serial_movement_and_event(): void
    {
        $fixture = $this->fixture();
        $case = $this->makeCase($fixture, 'warranty', 'awaiting_replacement');
        $before = $this->snapshot($case, $fixture['other_product_serial_id']);

        $this->expectValidationError('replacement_serial_id', function () use ($case, $fixture): void {
            $this->transition($case, [
                'status' => 'ready_return',
                'resolution' => 'replaced',
                'replacement_serial_id' => $fixture['other_product_serial_id'],
            ], $fixture['user']);
        });

        $this->assertSnapshotUnchanged($case, $fixture['other_product_serial_id'], $before);
    }

    public function test_second_invalid_transition_does_not_change_completed_first_transition(): void
    {
        $fixture = $this->fixture();
        $case = $this->makeCase($fixture, 'warranty', 'received');

        $this->transition($case, [
            'status' => 'inspecting',
            'action' => 'inspection_started',
            'note' => 'Initial inspection',
        ], $fixture['user']);
        $before = $this->snapshot($case->fresh(), $fixture['replacement_serial_id']);

        $this->expectValidationError('status', function () use ($case, $fixture): void {
            $this->transition($case, ['status' => 'returned'], $fixture['user']);
        });

        $this->assertSnapshotUnchanged($case, $fixture['replacement_serial_id'], $before);
        $event = $case->events()->sole();
        $this->assertSame('received', $event->from_status);
        $this->assertSame('inspecting', $event->to_status);
        $this->assertSame('inspection_started', $event->action);
        $this->assertSame('Initial inspection', $event->note);
    }

    public function test_returned_and_refunded_cases_set_completed_at_and_consistent_events(): void
    {
        $fixture = $this->fixture();

        foreach (['returned', 'refunded'] as $status) {
            $case = $this->makeCase($fixture, 'warranty', 'ready_return');
            $updated = $this->transition($case, [
                'status' => $status,
                'action' => 'case_'.$status,
                'note' => 'Completed as '.$status,
            ], $fixture['user']);

            $this->assertNotNull($updated->completed_at);
            $this->assertSame($status, $updated->status);
            $event = $case->events()->sole();
            $this->assertSame('ready_return', $event->from_status);
            $this->assertSame($status, $event->to_status);
            $this->assertSame('case_'.$status, $event->action);
            $this->assertSame('Completed as '.$status, $event->note);
            $this->assertSame(['action' => 'case_'.$status], $event->metadata);
        }
    }

    private function transition(WarrantyCase $case, array $data, User $user): WarrantyCase
    {
        $this->actingAs($user);

        return app(WarrantyCaseService::class)->transition($case, $data, $user->getKey());
    }

    private function expectValidationError(string $field, callable $callback): void
    {
        try {
            $callback();
            $this->fail("Expected validation error for [$field].");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }

    private function makeCase(array $fixture, string $serviceType, string $status): WarrantyCase
    {
        return WarrantyCase::query()->create([
            'code' => 'CASE-'.uniqid(),
            'serial_number_id' => $fixture['original_serial_id'],
            'product_id' => $fixture['product_id'],
            'created_by' => $fixture['user']->getKey(),
            'service_type' => $serviceType,
            'eligibility' => 'eligible',
            'status' => $status,
            'customer_name' => 'Warranty Customer',
            'customer_phone' => '0900000000',
            'serial_text' => $fixture['original_serial'],
            'received_date' => now()->toDateString(),
            'symptoms' => 'Regression test symptom',
        ]);
    }

    private function fixture(): array
    {
        $now = now();
        $suffix = uniqid();
        $user = User::query()->create([
            'name' => 'Warranty Transition User',
            'email' => "warranty-transition-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
        $supplierId = DB::table('partners')->insertGetId([
            'role' => 'supplier',
            'type' => 'company',
            'name' => "Warranty Supplier $suffix",
            'phone' => '0900000001',
            'address' => 'Supplier address',
            'tax_code' => "TAX-$suffix",
            'representative' => 'Supplier representative',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Warranty Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Warranty Product $suffix",
            'sku' => "WARRANTY-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $otherProductId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Other Warranty Product $suffix",
            'sku' => "OTHER-WARRANTY-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Warranty Warehouse $suffix",
            'location' => 'Warranty stock',
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $originalSerial = "WARRANTY-ORIGINAL-$suffix";
        $originalSerialId = $this->insertSerial($productId, $warehouseId, $originalSerial, 'sold', $now);
        $replacementSerialId = $this->insertSerial(
            $productId,
            $warehouseId,
            "WARRANTY-REPLACEMENT-$suffix",
            'available',
            $now,
        );
        $otherProductSerialId = $this->insertSerial(
            $otherProductId,
            $warehouseId,
            "WARRANTY-WRONG-PRODUCT-$suffix",
            'available',
            $now,
        );

        return compact(
            'user',
            'supplierId',
            'productId',
            'warehouseId',
            'originalSerial',
            'originalSerialId',
            'replacementSerialId',
            'otherProductSerialId',
        ) + [
            'supplier_id' => $supplierId,
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'original_serial' => $originalSerial,
            'original_serial_id' => $originalSerialId,
            'replacement_serial_id' => $replacementSerialId,
            'other_product_serial_id' => $otherProductSerialId,
        ];
    }

    private function insertSerial(
        int $productId,
        int $warehouseId,
        string $serial,
        string $status,
        mixed $now,
    ): int {
        return DB::table('serial_numbers')->insertGetId([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'serial' => $serial,
            'condition' => 'new',
            'status' => $status,
            'received_at' => $now,
            'sold_at' => $status === 'sold' ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function snapshot(WarrantyCase $case, int $serialId): array
    {
        return [
            'case' => (array) DB::table('warranty_cases')->where('id', $case->getKey())->first(),
            'serial' => (array) DB::table('serial_numbers')->where('id', $serialId)->first(),
            'events' => DB::table('warranty_case_events')->where('warranty_case_id', $case->getKey())->count(),
            'movements' => DB::table('stock_movements')->count(),
        ];
    }

    private function assertSnapshotUnchanged(WarrantyCase $case, int $serialId, array $before): void
    {
        $this->assertSame(
            $before['case'],
            (array) DB::table('warranty_cases')->where('id', $case->getKey())->first(),
        );
        $this->assertSame(
            $before['serial'],
            (array) DB::table('serial_numbers')->where('id', $serialId)->first(),
        );
        $this->assertSame(
            $before['events'],
            DB::table('warranty_case_events')->where('warranty_case_id', $case->getKey())->count(),
        );
        $this->assertSame($before['movements'], DB::table('stock_movements')->count());
    }
}
