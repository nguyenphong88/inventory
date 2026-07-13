<?php

namespace Tests\Feature\Inventory;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SerialGlobalUniquenessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_migration_failure_message_is_valid_vietnamese_utf8(): void
    {
        $source = file_get_contents(database_path(
            'migrations/2026_07_13_000001_enforce_global_serial_uniqueness.php'
        ));

        $this->assertStringContainsString(
            'Không thể áp dụng ràng buộc serial duy nhất toàn hệ thống vì đang có dữ liệu trùng.',
            $source,
        );
        $this->assertStringContainsString('Hãy xử lý các serial trùng rồi chạy cập nhật lại.', $source);
        $this->assertStringNotContainsString('KhÃ', $source);
        $this->assertStringNotContainsString('Háº', $source);
        $this->assertTrue(mb_check_encoding($source, 'UTF-8'));
    }

    public function test_mysql_rejects_the_same_serial_for_different_products(): void
    {
        $indexes = collect(DB::select(
            "SHOW INDEX FROM serial_numbers WHERE Key_name = 'serial_numbers_serial_unique'"
        ));

        $this->assertCount(1, $indexes);
        $this->assertSame('serial', $indexes->first()->Column_name);
        $this->assertSame(0, (int) $indexes->first()->Non_unique);

        [$firstProductId, $secondProductId, $warehouseId] = $this->fixture();
        $serial = 'GLOBAL-UNIQUE-'.uniqid();
        $this->insertSerial($firstProductId, $warehouseId, $serial);

        try {
            $this->insertSerial($secondProductId, $warehouseId, $serial);
            $this->fail('MySQL must reject a serial already assigned to another product.');
        } catch (QueryException $exception) {
            $this->assertSame('23000', (string) ($exception->errorInfo[0] ?? ''));
            $this->assertSame(1062, (int) ($exception->errorInfo[1] ?? 0));
        }

        $this->assertSame(1, DB::table('serial_numbers')->where('serial', $serial)->count());
    }

    public function test_mysql_unique_index_uses_the_database_collation_for_serials(): void
    {
        [$firstProductId, $secondProductId, $warehouseId] = $this->fixture();
        $serial = 'COLLATION-UNIQUE-'.uniqid();
        $this->insertSerial($firstProductId, $warehouseId, strtoupper($serial));

        $this->expectException(QueryException::class);
        $this->insertSerial($secondProductId, $warehouseId, strtolower($serial));
    }

    private function fixture(): array
    {
        $now = now();
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Serial Unique Unit '.uniqid(),
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => 'Serial Unique Warehouse '.uniqid(),
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $products = [];
        foreach (['A', 'B'] as $suffix) {
            $products[] = DB::table('products')->insertGetId([
                'unit_id' => $unitId,
                'name' => 'Serial Unique Product '.$suffix.' '.uniqid(),
                'sku' => 'SERIAL-UNIQUE-'.$suffix.'-'.uniqid(),
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return [$products[0], $products[1], $warehouseId];
    }

    private function insertSerial(int $productId, int $warehouseId, string $serial): void
    {
        DB::table('serial_numbers')->insert([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'serial' => $serial,
            'condition' => 'new',
            'status' => 'available',
            'received_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
