<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Services\InventoryService;
use App\Services\SerialReservationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SerialReservationConcurrencyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('inventory.accounting_enabled', false);
        Config::set('inventory.shipping_enabled', false);
        Config::set('inventory.vat_enabled', false);
    }

    public function test_another_tab_or_user_cannot_take_an_active_sale_reservation_but_can_after_ttl(): void
    {
        $fixture = $this->fixture('LEASE-LAST-UNIT');
        $first = $this->user('first');
        $second = $this->user('second');

        $this->actingAs($first)->postJson(route('serial-reservations.reserve'), [
            'serials' => [$fixture['serial']], 'context' => 'sale', 'tab_token' => str_repeat('a', 32),
            'warehouse_id' => $fixture['warehouse_id'], 'product_id' => $fixture['product_id'],
        ])->assertOk()->assertJson(['reserved' => [$fixture['serial']]]);

        $this->actingAs($first)->postJson(route('serial-reservations.reserve'), [
            'serials' => [$fixture['serial']], 'context' => 'sale', 'tab_token' => str_repeat('z', 32),
            'warehouse_id' => $fixture['warehouse_id'], 'product_id' => $fixture['product_id'],
        ])->assertUnprocessable()->assertJsonValidationErrors('serials');

        $this->actingAs($second)->postJson(route('serial-reservations.reserve'), [
            'serials' => [$fixture['serial']], 'context' => 'sale', 'tab_token' => str_repeat('b', 32),
            'warehouse_id' => $fixture['warehouse_id'], 'product_id' => $fixture['product_id'],
        ])->assertUnprocessable()->assertJsonValidationErrors('serials');

        DB::table('serial_reservations')->update(['expires_at' => now()->subSecond()]);
        $this->actingAs($second)->postJson(route('serial-reservations.reserve'), [
            'serials' => [$fixture['serial']], 'context' => 'sale', 'tab_token' => str_repeat('b', 32),
            'warehouse_id' => $fixture['warehouse_id'], 'product_id' => $fixture['product_id'],
        ])->assertOk();

        $this->assertDatabaseHas('serial_reservations', ['serial_text' => $fixture['serial'], 'user_id' => $second->id]);
    }

    public function test_owner_scoping_prevents_one_user_from_releasing_another_users_reservation(): void
    {
        $fixture = $this->fixture('LEASE-OWNER-SCOPE');
        $owner = $this->user('owner');
        $other = $this->user('other');
        app(SerialReservationService::class)->reserve([$fixture['serial']], 'sale', $owner->id, str_repeat('c', 32), $fixture['warehouse_id'], $fixture['product_id']);

        $this->actingAs($other)->postJson(route('serial-reservations.release'), [
            'serials' => [$fixture['serial']], 'context' => 'sale', 'tab_token' => str_repeat('d', 32),
        ])->assertOk();

        $this->assertDatabaseHas('serial_reservations', ['serial_text' => $fixture['serial'], 'user_id' => $owner->id]);
    }

    public function test_sale_commit_rechecks_active_reservation_and_last_stock_state(): void
    {
        $fixture = $this->fixture('LEASE-COMMIT-GUARD');
        $owner = $this->user('commit-owner');
        $seller = $this->user('seller');
        app(SerialReservationService::class)->reserve([$fixture['serial']], 'sale', $owner->id, str_repeat('e', 32), $fixture['warehouse_id'], $fixture['product_id']);

        try {
            app(InventoryService::class)->createDocument($this->salePayload($fixture), $seller->id);
            $this->fail('The final sale commit must respect an active lease owned by another tab.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('serials', $exception->errors());
        }

        $this->assertDatabaseHas('serial_numbers', ['serial' => $fixture['serial'], 'status' => 'available']);
        $this->assertDatabaseMissing('documents', ['type' => 'sale', 'partner_id' => $fixture['partner_id']]);

        DB::table('serial_reservations')->update(['expires_at' => now()->subSecond()]);
        $document = app(InventoryService::class)->createDocument($this->salePayload($fixture), $seller->id);
        $this->assertSame('sale', $document->type);
        $this->assertDatabaseHas('serial_numbers', ['serial' => $fixture['serial'], 'status' => 'sold']);
        $this->assertDatabaseMissing('serial_reservations', ['serial_text' => $fixture['serial']]);
    }

    public function test_external_warranty_serial_is_leased_case_insensitively(): void
    {
        $first = $this->user('warranty-first');
        $second = $this->user('warranty-second');
        app(SerialReservationService::class)->reserve(['External-AbC'], 'warranty', $first->id, str_repeat('f', 32));

        $this->expectException(ValidationException::class);
        app(SerialReservationService::class)->claimForCommit(['external-abc'], 'warranty', $second->id, str_repeat('g', 32));
    }

    public function test_stale_second_sale_cannot_export_the_last_serial_even_without_javascript_lease(): void
    {
        $fixture = $this->fixture('LEASE-STALE-LAST-UNIT');
        $firstSeller = $this->user('stale-first');
        $secondSeller = $this->user('stale-second');

        app(InventoryService::class)->createDocument($this->salePayload($fixture), $firstSeller->id);

        try {
            app(InventoryService::class)->createDocument($this->salePayload($fixture), $secondSeller->id);
            $this->fail('A stale second form must not export the last serial twice.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.serials', $exception->errors());
        }

        $this->assertSame(1, DB::table('documents')->where('type', 'sale')->where('partner_id', $fixture['partner_id'])->count());
        $this->assertSame(1, DB::table('stock_movements')->where('product_id', $fixture['product_id'])->where('type', 'sale')->count());
    }

    private function user(string $suffix): User
    {
        return User::query()->create([
            'name' => 'Lease '.$suffix,
            'email' => 'lease-'.$suffix.'-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
    }

    private function fixture(string $serial): array
    {
        $now = now();
        $warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');
        $unitId = DB::table('units')->insertGetId(['name'=>'Lease unit '.uniqid(),'serial_factor'=>1,'created_at'=>$now,'updated_at'=>$now]);
        $productId = DB::table('products')->insertGetId(['unit_id'=>$unitId,'name'=>'Lease product '.uniqid(),'sku'=>'LEASE-'.uniqid(),'active'=>true,'created_at'=>$now,'updated_at'=>$now]);
        $partnerId = DB::table('partners')->insertGetId(['role'=>'customer','type'=>'individual','name'=>'Lease customer','phone'=>'0900000000','address'=>'Test','created_at'=>$now,'updated_at'=>$now]);
        DB::table('serial_numbers')->insert(['product_id'=>$productId,'warehouse_id'=>$warehouseId,'serial'=>$serial,'condition'=>'new','status'=>'available','received_at'=>$now,'created_at'=>$now,'updated_at'=>$now]);
        return ['serial'=>$serial,'warehouse_id'=>$warehouseId,'product_id'=>$productId,'partner_id'=>$partnerId];
    }

    private function salePayload(array $fixture): array
    {
        return ['type'=>'sale','partner_id'=>$fixture['partner_id'],'warehouse_id'=>$fixture['warehouse_id'],'document_date'=>now()->toDateString(),'payment_method'=>'paid','payment_status'=>'paid','shipping_cost'=>0,'items'=>[['product_id'=>$fixture['product_id'],'quantity'=>1,'serials'=>[$fixture['serial']],'condition'=>'new','unit_price'=>100000]]];
    }
}
