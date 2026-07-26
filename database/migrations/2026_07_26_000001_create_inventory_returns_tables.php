<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('inventory_returns')) {
            Schema::create('inventory_returns', function (Blueprint $table): void {
                $table->id();
                $table->enum('type', ['supplier_return', 'customer_return']);
                $table->enum('status', ['draft', 'posted', 'voided'])->default('draft');
                $table->string('code', 40)->unique();
                $table->foreignId('original_document_id')->constrained('documents')->restrictOnDelete();
                $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
                $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->date('return_date');
                $table->string('reason', 255);
                $table->text('note')->nullable();
                $table->timestamp('posted_at')->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->timestamps();

                $table->index(['type', 'status', 'return_date'], 'inventory_returns_listing_idx');
                $table->index(['original_document_id', 'status'], 'inventory_returns_origin_idx');
            });
        }

        if (! Schema::hasTable('inventory_return_items')) {
            Schema::create('inventory_return_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('inventory_return_id')->constrained('inventory_returns')->restrictOnDelete();
                $table->foreignId('original_document_item_id')->constrained('document_items')->restrictOnDelete();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->foreignId('serial_number_id')->nullable()->constrained('serial_numbers')->restrictOnDelete();
                $table->unsignedInteger('quantity');
                $table->enum('disposition', ['returned_supplier', 'restock', 'quarantine']);
                $table->unsignedBigInteger('unit_amount')->default(0);
                $table->string('serial_claim_key', 191)->nullable()->unique();
                $table->text('note')->nullable();
                $table->timestamps();

                $table->unique(
                    ['inventory_return_id', 'original_document_item_id', 'serial_number_id'],
                    'inventory_return_items_line_serial_unique'
                );
                $table->index(
                    ['original_document_item_id', 'inventory_return_id'],
                    'inventory_return_items_origin_idx'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_return_items');
        Schema::dropIfExists('inventory_returns');
    }
};
