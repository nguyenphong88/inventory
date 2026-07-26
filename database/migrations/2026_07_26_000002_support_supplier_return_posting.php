<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('inventory_returns', 'idempotency_key')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->string('idempotency_key', 100)->nullable()->after('code')->unique();
            });
        }

        if (! Schema::hasColumn('stock_movements', 'inventory_return_item_id')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->foreignId('inventory_return_item_id')
                    ->nullable()
                    ->after('document_id')
                    ->unique()
                    ->constrained('inventory_return_items')
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('inventory_return_quantity_claims')) {
            Schema::create('inventory_return_quantity_claims', function (Blueprint $table): void {
                $table->unsignedBigInteger('original_document_item_id')->primary();
                $table->unsignedInteger('claimed_quantity')->default(0);
                $table->timestamps();
                $table->foreign('original_document_item_id', 'inv_return_qty_claim_item_fk')
                    ->references('id')
                    ->on('document_items')
                    ->restrictOnDelete();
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

    public function down(): void
    {
        DB::table('serial_numbers')
            ->where('status', 'returned_supplier')
            ->update(['status' => 'void']);
        DB::table('stock_movements')
            ->where('type', 'supplier_return')
            ->update(['type' => 'adjustment']);

        Schema::dropIfExists('inventory_return_quantity_claims');

        if (Schema::hasColumn('stock_movements', 'inventory_return_item_id')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('inventory_return_item_id');
            });
        }
        if (Schema::hasColumn('inventory_returns', 'idempotency_key')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }

        DB::statement(
            "ALTER TABLE serial_numbers MODIFY status "
            ."ENUM('available','sold','reserved','in_use','void') "
            ."NOT NULL DEFAULT 'available'"
        );
        DB::statement(
            "ALTER TABLE stock_movements MODIFY type "
            ."ENUM('opening','purchase','sale','adjustment','transfer_out','transfer_in','usage_out','usage_return') "
            ."NOT NULL"
        );
    }
};
