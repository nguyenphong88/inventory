<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductPriceValidationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('vi');
    }

    public function test_price_form_exposes_vietnamese_native_validation_messages(): void
    {
        $fixture = $this->fixture();

        $this->actingAs($fixture['user'])
            ->get(route('prices.index'))
            ->assertOk()
            ->assertSee('data-required-message="'.__('ui.prices_page.price_required').'"', false)
            ->assertSee('data-invalid-message="'.__('ui.prices_page.price_invalid').'"', false);
    }

    public function test_missing_price_uses_vietnamese_backend_message_and_preserves_input(): void
    {
        $fixture = $this->fixture();
        $effectiveAt = '2026-07-14T09:30';

        $this->actingAs($fixture['user'])
            ->from(route('prices.index'))
            ->post(route('prices.store'), [
                'product_id' => $fixture['product_id'],
                'type' => 'sale',
                'effective_at' => $effectiveAt,
            ])
            ->assertRedirect(route('prices.index'))
            ->assertSessionHasErrors(['price' => __('ui.prices_page.price_required')])
            ->assertSessionHas('_old_input.product_id', $fixture['product_id'])
            ->assertSessionHas('_old_input.type', 'sale')
            ->assertSessionHas('_old_input.effective_at', $effectiveAt);
    }

    public function test_related_invalid_price_fields_use_vietnamese_messages(): void
    {
        $fixture = $this->fixture();

        $this->actingAs($fixture['user'])
            ->from(route('prices.index'))
            ->post(route('prices.store'), [
                'product_id' => 999999999,
                'type' => 'other',
                'price' => -1,
                'effective_at' => 'không-hợp-lệ',
            ])
            ->assertRedirect(route('prices.index'))
            ->assertSessionHasErrors([
                'product_id' => __('ui.prices_page.product_invalid'),
                'type' => __('ui.prices_page.type_invalid'),
                'price' => __('ui.prices_page.price_invalid'),
                'effective_at' => __('ui.prices_page.effective_at_invalid'),
            ]);
    }

    private function fixture(): array
    {
        $now = now();
        $user = User::query()->create([
            'name' => 'Price Validation User',
            'email' => 'price-validation-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Price Validation Unit '.uniqid(),
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => 'Price Validation Product '.uniqid(),
            'sku' => 'PRICE-VALIDATION-'.uniqid(),
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['user' => $user, 'product_id' => $productId];
    }
}
