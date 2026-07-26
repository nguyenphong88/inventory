<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('inventory_returns', 'voided_by')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->unsignedBigInteger('voided_by')->nullable()->after('voided_at');
            });
        }
        if (! Schema::hasColumn('inventory_returns', 'void_reason')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->string('void_reason', 255)->nullable()->after('voided_by');
            });
        }
        if (! $this->hasForeignKey('inventory_returns', 'inventory_returns_voided_by_foreign')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->foreign('voided_by', 'inventory_returns_voided_by_foreign')
                    ->references('id')
                    ->on('users')
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasColumn('inventory_return_items', 'previous_sold_at')) {
            Schema::table('inventory_return_items', function (Blueprint $table): void {
                $table->timestamp('previous_sold_at')->nullable()->after('serial_claim_key');
            });
        }

        if (! Schema::hasIndex('stock_movements', 'stock_movements_return_item_idx')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->index('inventory_return_item_id', 'stock_movements_return_item_idx');
            });
        }
        if (Schema::hasIndex('stock_movements', 'stock_movements_inventory_return_item_id_unique')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->dropUnique('stock_movements_inventory_return_item_id_unique');
            });
        }
        if (! Schema::hasColumn('stock_movements', 'reversal_of_stock_movement_id')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->unsignedBigInteger('reversal_of_stock_movement_id')
                    ->nullable()
                    ->after('inventory_return_item_id');
            });
        }
        if (! Schema::hasIndex('stock_movements', 'stock_movements_reversal_of_stock_movement_id_unique')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->unique('reversal_of_stock_movement_id');
            });
        }
        if (! $this->hasForeignKey('stock_movements', 'stock_movements_reversal_of_stock_movement_id_foreign')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->foreign(
                    'reversal_of_stock_movement_id',
                    'stock_movements_reversal_of_stock_movement_id_foreign'
                )->references('id')->on('stock_movements')->restrictOnDelete();
            });
        }

        DB::statement(
            "ALTER TABLE serial_numbers MODIFY status "
            ."ENUM('available','sold','reserved','in_use','returned_supplier','quarantine','void') "
            ."NOT NULL DEFAULT 'available'"
        );
        DB::statement(
            "ALTER TABLE stock_movements MODIFY type "
            ."ENUM('opening','purchase','sale','adjustment','transfer_out','transfer_in','usage_out','usage_return',"
            ."'supplier_return','supplier_return_void','customer_return','customer_return_void') "
            ."NOT NULL"
        );
    }

    public function down(): void
    {
        DB::table('stock_movements')
            ->whereIn('type', ['supplier_return_void', 'customer_return_void'])
            ->delete();
        DB::table('stock_movements')
            ->where('type', 'customer_return')
            ->update(['type' => 'adjustment']);
        DB::table('serial_numbers')
            ->where('status', 'quarantine')
            ->update(['status' => 'void']);

        if ($this->hasForeignKey('stock_movements', 'stock_movements_reversal_of_stock_movement_id_foreign')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->dropForeign('stock_movements_reversal_of_stock_movement_id_foreign');
            });
        }
        if (Schema::hasIndex('stock_movements', 'stock_movements_reversal_of_stock_movement_id_unique')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->dropUnique('stock_movements_reversal_of_stock_movement_id_unique');
            });
        }
        if (Schema::hasColumn('stock_movements', 'reversal_of_stock_movement_id')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->dropColumn('reversal_of_stock_movement_id');
            });
        }
        if (! Schema::hasIndex('stock_movements', 'stock_movements_inventory_return_item_id_unique')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->unique('inventory_return_item_id');
            });
        }
        if (Schema::hasIndex('stock_movements', 'stock_movements_return_item_idx')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->dropIndex('stock_movements_return_item_idx');
            });
        }

        if (Schema::hasColumn('inventory_return_items', 'previous_sold_at')) {
            Schema::table('inventory_return_items', function (Blueprint $table): void {
                $table->dropColumn('previous_sold_at');
            });
        }

        if ($this->hasForeignKey('inventory_returns', 'inventory_returns_voided_by_foreign')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropForeign('inventory_returns_voided_by_foreign');
            });
        }
        if (Schema::hasColumn('inventory_returns', 'void_reason')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropColumn('void_reason');
            });
        }
        if (Schema::hasColumn('inventory_returns', 'voided_by')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropColumn('voided_by');
            });
        }

        DB::statement(
            "ALTER TABLE serial_numbers MODIFY status "
            ."ENUM('available','sold','reserved','in_use','returned_supplier','void') "
            ."NOT NULL DEFAULT 'available'"
        );
        DB::statement(
            "ALTER TABLE stock_movements MODIFY type "
            ."ENUM('opening','purchase','sale','adjustment','transfer_out','transfer_in','usage_out','usage_return','supplier_return') "
            ."NOT NULL"
        );
    }

    private function hasForeignKey(string $table, string $name): bool
    {
        return collect(Schema::getForeignKeys($table))
            ->contains(fn (array $foreign): bool => ($foreign['name'] ?? null) === $name);
    }
};
