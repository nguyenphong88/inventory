<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryDocument;
use App\Models\Partner;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DocumentListingFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'http://localhost',
            'inventory.accounting_enabled' => false,
            'inventory.shipping_enabled' => false,
            'inventory.vat_enabled' => false,
            'inventory.warehouses_enabled' => false,
        ]);
        URL::forceRootUrl('http://localhost');
    }

    public function test_purchase_and_sale_lists_use_document_date_then_code_without_being_reordered_by_updates(): void
    {
        $admin = $this->user('admin');
        $partner = $this->partner();

        foreach (['purchase' => 'MH', 'sale' => 'BH'] as $type => $prefix) {
            $old = $this->document($type, $prefix.'900001', '2026-07-12', $admin, $partner);
            $lowerCode = $this->document($type, $prefix.'900010', '2026-07-13', $admin, $partner);
            $higherCode = $this->document($type, $prefix.'900011', '2026-07-13', $admin, $partner);

            DB::table('documents')->where('id', $old->getKey())->update([
                'created_at' => '2026-07-12 08:00:00',
                'updated_at' => '2026-07-13 23:59:59',
            ]);
            DB::table('documents')->where('id', $lowerCode->getKey())->update([
                'created_at' => '2026-07-13 12:00:00',
                'updated_at' => '2026-07-13 12:00:00',
            ]);
            DB::table('documents')->where('id', $higherCode->getKey())->update([
                'created_at' => '2026-07-13 09:00:00',
                'updated_at' => '2026-07-13 09:00:00',
            ]);

            $response = $this->actingAs($admin)->get(route('documents.index', $type));

            $response->assertOk()
                ->assertSee('class="panel search-bar document-filter-bar"', false)
                ->assertSee('data-filter-date-display', false)
                ->assertSee('data-filter-date-picker', false);
            $this->assertSame(
                [$prefix.'900011', $prefix.'900010', $prefix.'900001'],
                $response->viewData('documents')->pluck('code')->values()->all(),
            );
        }
    }

    public function test_list_shows_latest_update_and_show_page_only_exposes_edit_to_users_with_edit_permission(): void
    {
        $partner = $this->partner();
        $creator = $this->user('admin');

        foreach (['purchase' => 'MH900020', 'sale' => 'BH900020'] as $type => $code) {
            $document = $this->document($type, $code, '2026-07-13', $creator, $partner);
            DB::table('documents')->where('id', $document->getKey())->update([
                'updated_at' => '2026-07-13 15:30:24',
            ]);
            $document->refresh();

            $viewOnly = $this->user('employee', [$type.'.view']);
            $listResponse = $this->actingAs($viewOnly)->get(route('documents.index', $type));
            $showResponse = $this->actingAs($viewOnly)->get(route('documents.show', [$type, $document]));

            $listResponse->assertOk()
                ->assertSee('document-updated-at', false)
                ->assertSee(__('ui.documents.latest_update', ['time' => '13/07/2026 15:30:24']));
            $showResponse->assertOk()
                ->assertDontSee(route('documents.edit', [$type, $document]), false);

            $editor = $this->user('employee', [$type.'.view', $type.'.edit']);
            $this->actingAs($editor)
                ->get(route('documents.show', [$type, $document]))
                ->assertOk()
                ->assertSee(route('documents.edit', [$type, $document]), false);
        }
    }

    private function document(string $type, string $code, string $date, User $creator, Partner $partner): InventoryDocument
    {
        return InventoryDocument::query()->create([
            'partner_id' => $partner->getKey(),
            'created_by' => $creator->getKey(),
            'type' => $type,
            'code' => $code,
            'document_date' => $date,
            'payment_method' => 'paid',
            'payment_status' => 'paid',
            'subtotal' => 0,
            'tax_total' => 0,
            'grand_total' => 0,
            'paid_amount' => 0,
        ]);
    }

    private function user(string $role, array $permissions = []): User
    {
        $suffix = uniqid();
        $user = User::query()->create([
            'name' => 'Người dùng '.$suffix,
            'email' => 'document-list-'.$suffix.'@example.test',
            'password' => 'password',
            'role' => $role,
            'active' => true,
        ]);

        foreach ($permissions as $permission) {
            [$module, $action] = explode('.', $permission, 2);
            UserPermission::query()->create([
                'user_id' => $user->getKey(),
                'module' => $module,
                'action' => $action,
            ]);
        }

        return $user->load('permissions');
    }

    private function partner(): Partner
    {
        return Partner::query()->create([
            'role' => 'both',
            'type' => 'individual',
            'name' => 'Đối tác kiểm thử '.uniqid(),
            'phone' => '0900000020',
            'address' => 'Địa chỉ kiểm thử',
        ]);
    }
}
