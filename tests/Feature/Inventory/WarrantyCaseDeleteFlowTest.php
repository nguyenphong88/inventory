<?php

namespace Tests\Feature\Inventory;

use App\Http\Controllers\WarrantyCaseController;
use App\Models\User;
use App\Models\WarrantyCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WarrantyCaseDeleteFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inventory.warranty_management_enabled' => true]);
    }

    public function test_open_case_can_be_deleted_with_events_attachments_and_activity_log(): void
    {
        $fixture = $this->fixture();
        $case = $this->makeCase($fixture, 'received');
        $eventId = DB::table('warranty_case_events')->insertGetId([
            'warranty_case_id' => $case->id,
            'user_id' => $fixture['user']->id,
            'to_status' => 'received',
            'action' => 'intake',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $attachmentId = DB::table('warranty_attachments')->insertGetId([
            'warranty_case_id' => $case->id,
            'uploaded_by' => $fixture['user']->id,
            'stage' => 'intake',
            'storage_provider' => 'external',
            'path' => 'https://example.test/evidence',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->destroy($case, $fixture['user']);

        $this->assertTrue($response->isRedirect(route('warranty-cases.index')));
        $this->assertDatabaseMissing('warranty_cases', ['id' => $case->id]);
        $this->assertDatabaseMissing('warranty_case_events', ['id' => $eventId]);
        $this->assertDatabaseMissing('warranty_attachments', ['id' => $attachmentId]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $fixture['user']->id,
            'action' => 'warranty_case.deleted',
            'subject_type' => 'warranty_case',
        ]);
    }

    public function test_completed_case_cannot_be_deleted_and_data_is_preserved(): void
    {
        $fixture = $this->fixture();
        $case = $this->makeCase($fixture, 'returned', ['completed_at' => now()]);
        $before = $case->fresh()->toArray();

        $response = $this->destroy($case, $fixture['user']);

        $this->assertTrue($response->isRedirect());
        $this->assertNotEmpty(session('errors'));
        $this->assertSame($before, $case->fresh()->toArray());
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'warranty_case.deleted',
            'subject_type' => 'warranty_case',
        ]);
    }

    public function test_case_with_replacement_serial_cannot_be_deleted(): void
    {
        $fixture = $this->fixture();
        $case = $this->makeCase($fixture, 'ready_return', [
            'replacement_serial_id' => $fixture['replacement_serial_id'],
        ]);

        $this->destroy($case, $fixture['user']);

        $this->assertDatabaseHas('warranty_cases', [
            'id' => $case->id,
            'replacement_serial_id' => $fixture['replacement_serial_id'],
        ]);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['replacement_serial_id'],
            'status' => 'available',
        ]);
    }

    private function destroy(WarrantyCase $case, User $user)
    {
        $this->actingAs($user);
        $request = Request::create('/warranty-management/'.$case->id, 'DELETE');
        $request->setUserResolver(fn (): User => $user);
        app()->instance('request', $request);

        return app(WarrantyCaseController::class)->destroy($case);
    }

    private function makeCase(array $fixture, string $status, array $overrides = []): WarrantyCase
    {
        return WarrantyCase::query()->create(array_replace([
            'code' => 'DELETE-CASE-'.uniqid(),
            'product_id' => $fixture['product_id'],
            'created_by' => $fixture['user']->id,
            'service_type' => 'repair_service',
            'eligibility' => 'not_sold_here',
            'status' => $status,
            'customer_name' => 'Delete Test Customer',
            'customer_phone' => '0900000000',
            'serial_text' => 'DELETE-SERIAL-'.uniqid(),
            'received_date' => now()->toDateString(),
            'symptoms' => 'Regression test',
        ], $overrides));
    }

    private function fixture(): array
    {
        $suffix = uniqid();
        $now = now();
        $user = User::query()->create([
            'name' => 'Warranty Delete User',
            'email' => "warranty-delete-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Warranty Delete Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Warranty Delete Product $suffix",
            'sku' => "WARRANTY-DELETE-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');
        $replacementSerialId = DB::table('serial_numbers')->insertGetId([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'serial' => "WARRANTY-DELETE-REPLACEMENT-$suffix",
            'condition' => 'new',
            'status' => 'available',
            'received_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'user' => $user,
            'product_id' => $productId,
            'replacement_serial_id' => $replacementSerialId,
        ];
    }
}
