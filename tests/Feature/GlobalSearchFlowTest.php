<?php

namespace Tests\Feature;

use App\Http\Controllers\GlobalSearchController;
use App\Models\User;
use App\Services\GlobalSearchService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GlobalSearchFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_global_search_returns_functions_products_and_serials_with_direct_urls(): void
    {
        $user = User::query()->create([
            'name' => 'Global Search Admin',
            'email' => 'global-search-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Đơn vị global search '.uniqid(),
            'serial_factor' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => 'Máy kiểm thử tìm kiếm rộng',
            'sku' => 'GLOBAL-SKU-'.uniqid(),
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');
        $serialId = DB::table('serial_numbers')->insertGetId([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'serial' => 'GLOBAL-SERIAL-'.uniqid(),
            'condition' => 'new',
            'status' => 'available',
            'received_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSearchResult($user, 'Bảng điều khiển', 'menu', route('dashboard'));
        $this->assertSearchResult($user, 'Cập nhật hệ thống', 'menu', route('system.updates'));
        $this->assertSearchResult($user, 'Máy kiểm thử', 'product', route('inventory.show', $productId));
        $this->assertSearchResult($user, 'GLOBAL-SERIAL', 'serial', route('inventory.serial.show', $serialId));
    }

    public function test_empty_global_search_does_not_return_unbounded_results(): void
    {
        $user = User::query()->create([
            'name' => 'Empty Search Admin',
            'email' => 'empty-global-search-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);

        $response = $this->search($user, '   ');

        $this->assertSame([], $response->getData(true)['results']);
    }

    private function assertSearchResult(User $user, string $term, string $kind, string $url): void
    {
        $results = $this->search($user, $term)->getData(true)['results'];
        $match = collect($results)->first(fn (array $result): bool => $result['kind'] === $kind);

        $this->assertNotNull($match, "Không tìm thấy kết quả {$kind} cho {$term}.");
        $this->assertSame($url, $match['url']);
    }

    private function search(User $user, string $term): mixed
    {
        $request = Request::create('/global-search', 'GET', ['q' => $term]);
        $request->setUserResolver(fn (): User => $user);

        return app(GlobalSearchController::class)($request, app(GlobalSearchService::class));
    }
}
