<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('inventory_zones')) {
            Schema::create('inventory_zones', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->string('code', 30);
                $table->string('name', 100);
                $table->boolean('is_system')->default(true);
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->unique(['warehouse_id', 'code'], 'inventory_zones_warehouse_code_unique');
            });
        }

        Schema::table('serial_numbers', function (Blueprint $table): void {
            if (! Schema::hasColumn('serial_numbers', 'inventory_zone_id')) {
                $table->foreignId('inventory_zone_id')->nullable()->after('warehouse_id')
                    ->constrained('inventory_zones')->nullOnDelete();
            }
            if (! Schema::hasColumn('serial_numbers', 'serial_origin')) {
                $table->string('serial_origin', 30)->default('manufacturer')->after('serial');
            }
            if (! Schema::hasColumn('serial_numbers', 'ownership')) {
                $table->string('ownership', 30)->default('store_stock')->after('serial_origin');
            }
            if (! Schema::hasColumn('serial_numbers', 'manufacturer_serial')) {
                $table->string('manufacturer_serial')->nullable()->after('ownership');
            }
            if (! Schema::hasColumn('serial_numbers', 'identity_idempotency_key')) {
                $table->string('identity_idempotency_key', 120)->nullable()->after('manufacturer_serial');
            }
            if (! Schema::hasColumn('serial_numbers', 'disposition')) {
                $table->string('disposition', 30)->nullable()->after('status');
            }
        });

        if (! Schema::hasIndex('serial_numbers', 'serial_numbers_manufacturer_serial_unique')) {
            Schema::table('serial_numbers', function (Blueprint $table): void {
                $table->unique('manufacturer_serial', 'serial_numbers_manufacturer_serial_unique');
            });
        }
        if (! Schema::hasIndex('serial_numbers', 'serial_numbers_identity_idempotency_unique')) {
            Schema::table('serial_numbers', function (Blueprint $table): void {
                $table->unique('identity_idempotency_key', 'serial_numbers_identity_idempotency_unique');
            });
        }
        if (! Schema::hasIndex('serial_numbers', 'serial_numbers_sellable_lookup_idx')) {
            Schema::table('serial_numbers', function (Blueprint $table): void {
                $table->index(
                    ['warehouse_id', 'inventory_zone_id', 'ownership', 'status', 'disposition'],
                    'serial_numbers_sellable_lookup_idx'
                );
            });
        }

        if (! Schema::hasTable('serial_state_transitions')) {
            Schema::create('serial_state_transitions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('serial_number_id')->constrained('serial_numbers')->restrictOnDelete();
                $table->foreignId('inventory_return_item_id')->nullable()
                    ->constrained('inventory_return_items')->restrictOnDelete();
                $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
                $table->foreignId('from_zone_id')->nullable()->constrained('inventory_zones')->nullOnDelete();
                $table->foreignId('to_zone_id')->nullable()->constrained('inventory_zones')->nullOnDelete();
                $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
                $table->string('action', 50);
                $table->string('inspection_result', 30)->nullable();
                $table->json('before_state');
                $table->json('after_state');
                $table->text('reason');
                $table->string('idempotency_key', 120)->unique();
                $table->timestamps();
                $table->index(['serial_number_id', 'created_at'], 'serial_state_transition_history_idx');
            });
        }

        if (! Schema::hasColumn('stock_movements', 'serial_state_transition_id')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->foreignId('serial_state_transition_id')->nullable()
                    ->after('inventory_return_item_id')->unique()
                    ->constrained('serial_state_transitions')->restrictOnDelete();
            });
        }

        DB::statement(
            "ALTER TABLE serial_numbers MODIFY status "
            ."ENUM('available','sold','reserved','in_use','service','returned_supplier','quarantine','defective','liquidated','scrapped','void') "
            ."NOT NULL DEFAULT 'available'"
        );
        DB::statement(
            "ALTER TABLE stock_movements MODIFY type "
            ."ENUM('opening','purchase','sale','adjustment','transfer_out','transfer_in','usage_out','usage_return',"
            ."'supplier_return','supplier_return_void','customer_return','customer_return_void',"
            ."'inspection_release','inspection_blocked','defective_return','defective_supplier_return','liquidation','scrap') NOT NULL"
        );

        DB::table('serial_numbers')->whereNull('manufacturer_serial')->update([
            'manufacturer_serial' => DB::raw('serial'),
            'serial_origin' => 'manufacturer',
            'ownership' => 'store_stock',
        ]);

        foreach (DB::table('warehouses')->pluck('id') as $warehouseId) {
            $now = now();
            foreach ([
                'sellable' => 'Khu hàng có thể bán',
                'quarantine' => 'Hàng chờ kiểm tra',
                'defective' => 'Kho hàng lỗi',
            ] as $code => $name) {
                DB::table('inventory_zones')->updateOrInsert(
                    ['warehouse_id' => $warehouseId, 'code' => $code],
                    ['name' => $name, 'is_system' => true, 'active' => true, 'updated_at' => $now, 'created_at' => $now]
                );
            }

            $sellableZoneId = DB::table('inventory_zones')
                ->where('warehouse_id', $warehouseId)->where('code', 'sellable')->value('id');
            $quarantineZoneId = DB::table('inventory_zones')
                ->where('warehouse_id', $warehouseId)->where('code', 'quarantine')->value('id');

            DB::table('serial_numbers')
                ->where('warehouse_id', $warehouseId)
                ->where('status', 'available')
                ->whereNull('inventory_zone_id')
                ->update(['inventory_zone_id' => $sellableZoneId, 'disposition' => null]);
            DB::table('serial_numbers')
                ->where('warehouse_id', $warehouseId)
                ->where('status', 'quarantine')
                ->whereNull('inventory_zone_id')
                ->update(['inventory_zone_id' => $quarantineZoneId, 'disposition' => null]);
        }
    }

    public function down(): void
    {
        DB::table('serial_numbers')->where('status', 'defective')->update(['status' => 'quarantine']);
        DB::table('stock_movements')->whereIn('type', [
            'inspection_release', 'inspection_blocked', 'defective_return',
        ])->update(['type' => 'adjustment']);

        if (Schema::hasColumn('stock_movements', 'serial_state_transition_id')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('serial_state_transition_id');
            });
        }
        Schema::dropIfExists('serial_state_transitions');

        Schema::table('serial_numbers', function (Blueprint $table): void {
            if (Schema::hasIndex('serial_numbers', 'serial_numbers_sellable_lookup_idx')) {
                $table->dropIndex('serial_numbers_sellable_lookup_idx');
            }
            if (Schema::hasIndex('serial_numbers', 'serial_numbers_manufacturer_serial_unique')) {
                $table->dropUnique('serial_numbers_manufacturer_serial_unique');
            }
            if (Schema::hasIndex('serial_numbers', 'serial_numbers_identity_idempotency_unique')) {
                $table->dropUnique('serial_numbers_identity_idempotency_unique');
            }
            foreach (['inventory_zone_id', 'serial_origin', 'ownership', 'manufacturer_serial', 'identity_idempotency_key', 'disposition'] as $column) {
                if (Schema::hasColumn('serial_numbers', $column)) {
                    $column === 'inventory_zone_id'
                        ? $table->dropConstrainedForeignId($column)
                        : $table->dropColumn($column);
                }
            }
        });
        Schema::dropIfExists('inventory_zones');
    }
};
