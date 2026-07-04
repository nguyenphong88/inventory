<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('location')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => 'Kho mặc định', 'location' => null, 'is_default' => true, 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::table('documents', function (Blueprint $table): void {
            $table->foreignId('warehouse_id')->nullable()->after('created_by')->constrained()->nullOnDelete();
        });
        Schema::table('serial_numbers', function (Blueprint $table): void {
            $table->foreignId('warehouse_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
        });
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->foreignId('warehouse_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
        });
        Schema::table('product_prices', function (Blueprint $table): void {
            $table->foreignId('document_item_id')->nullable()->after('product_id')->constrained('document_items')->nullOnDelete();
        });

        DB::table('documents')->update(['warehouse_id' => $warehouseId]);
        DB::table('serial_numbers')->update(['warehouse_id' => $warehouseId]);
        DB::table('stock_movements')->update(['warehouse_id' => $warehouseId]);

        Schema::create('warehouse_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('from_warehouse_id')->constrained('warehouses');
            $table->foreignId('to_warehouse_id')->constrained('warehouses');
            $table->foreignId('created_by')->constrained('users');
            $table->unsignedInteger('quantity');
            $table->json('serials');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('equipment_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('serial_number_id')->constrained('serial_numbers');
            $table->foreignId('assigned_to')->constrained('users');
            $table->foreignId('warehouse_out_id')->constrained('warehouses');
            $table->foreignId('warehouse_return_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->date('borrowed_at');
            $table->date('expected_return_at')->nullable();
            $table->date('returned_at')->nullable();
            $table->enum('status', ['in_use', 'returned'])->default('in_use');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE serial_numbers MODIFY status ENUM('available','sold','reserved','in_use','void') NOT NULL DEFAULT 'available'");
        DB::statement("ALTER TABLE stock_movements MODIFY type ENUM('opening','purchase','sale','adjustment','transfer_out','transfer_in','usage_out','usage_return') NOT NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_usages');
        Schema::dropIfExists('warehouse_transfers');
        Schema::table('product_prices', fn (Blueprint $table) => $table->dropConstrainedForeignId('document_item_id'));
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropConstrainedForeignId('warehouse_id'));
        Schema::table('serial_numbers', fn (Blueprint $table) => $table->dropConstrainedForeignId('warehouse_id'));
        Schema::table('documents', fn (Blueprint $table) => $table->dropConstrainedForeignId('warehouse_id'));
        Schema::dropIfExists('warehouses');
    }
};
