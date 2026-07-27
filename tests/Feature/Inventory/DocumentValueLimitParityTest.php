<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DocumentValueLimitParityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_purchase_sale_and_quotation_reject_oversized_values_and_preserve_input_in_both_locales(): void
    {
        $fixture = $this->fixture();
        $user = User::query()->findOrFail($fixture['user_id']);

        foreach (['vi', 'en'] as $locale) {
            DB::table('settings')->updateOrInsert(
                ['key' => 'app_locale'],
                ['value' => $locale, 'created_at' => now(), 'updated_at' => now()]
            );
            app()->setLocale($locale);

            foreach (['purchase', 'sale', 'quotation'] as $type) {
                $response = $this->actingAs($user)
                    ->from(route('documents.create', $type))
                    ->post(route('documents.store', $type), $this->payload($fixture, $type));

                $response
                    ->assertSessionHasErrors(['items.0.quantity', 'items.0.unit_price'])
                    ->assertSessionHas('_old_input.items.0.quantity', 100000)
                    ->assertSessionHas('_old_input.items.0.unit_price', 111111111111);

                $errors = session('errors')->getBag('default');
                $this->assertStringContainsString(
                    trans('ui.documents.validation_item_quantity_max', [], $locale),
                    $errors->first('items.0.quantity')
                );
                $this->assertStringContainsString(
                    trans('ui.documents.validation_item_price_max', [], $locale),
                    $errors->first('items.0.unit_price')
                );
            }
        }
    }

    public function test_all_document_forms_share_html_js_and_layout_overflow_guards(): void
    {
        $fixture = $this->fixture();
        $user = User::query()->findOrFail($fixture['user_id']);

        foreach (['purchase', 'sale', 'quotation'] as $type) {
            $this->actingAs($user)
                ->get(route('documents.create', $type))
                ->assertOk()
                ->assertSee('max="200" step="1"', false)
                ->assertSee('data-max-money="999999999"', false)
                ->assertSee('let hasInvalidValue = false;', false)
                ->assertSee("if (node) node.textContent = hasInvalidValue ? '—'", false);
        }

        $css = file_get_contents(public_path('css/documents-v2.css'));
        $this->assertMatchesRegularExpression(
            '/\.document-v2 \.document-summary-lines dd \{.*?min-width: 0;.*?overflow-wrap: anywhere;/s',
            $css
        );
        $this->assertMatchesRegularExpression(
            '/\.document-v2 \.document-action-total strong \{.*?min-width: 0;.*?overflow-wrap: anywhere;/s',
            $css
        );
        $this->assertSame('Create New', trans('ui.documents.create_document', [], 'en'));
    }

    private function fixture(): array
    {
        $now = now();
        $userId = DB::table('users')->insertGetId([
            'name' => 'Document Limit User',
            'email' => 'document-limit-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Document Limit Unit '.uniqid(),
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => 'Document Limit Product',
            'sku' => 'DOC-LIMIT-'.uniqid(),
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $supplierId = DB::table('partners')->insertGetId([
            'role' => 'supplier',
            'type' => 'company',
            'name' => 'Document Limit Supplier',
            'phone' => '0900000001',
            'address' => 'Test address',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $customerId = DB::table('partners')->insertGetId([
            'role' => 'customer',
            'type' => 'individual',
            'name' => 'Document Limit Customer',
            'phone' => '0900000002',
            'address' => 'Test address',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'user_id' => $userId,
            'product_id' => $productId,
            'supplier_id' => $supplierId,
            'customer_id' => $customerId,
        ];
    }

    private function payload(array $fixture, string $type): array
    {
        return [
            '_items_expected_count' => 1,
            '_shipments_expected_count' => 0,
            'partner_id' => $type === 'purchase' ? $fixture['supplier_id'] : $fixture['customer_id'],
            'salesperson_id' => $type === 'sale' ? $fixture['user_id'] : null,
            'document_date' => now()->format('d/m/Y'),
            'payment_method' => 'paid',
            'payment_status' => 'paid',
            'validity_days' => $type === 'quotation' ? 7 : null,
            'items' => [[
                'product_id' => $fixture['product_id'],
                'quantity' => 100000,
                'serials' => $type === 'quotation' ? '' : 'DOC-LIMIT-SERIAL',
                'unit_price' => 111111111111,
                'condition' => 'new',
            ]],
        ];
    }
}
