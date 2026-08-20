<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('warehouse_fulfillment_serials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('document_item_id');
            $table->unsignedBigInteger('serial_number_id');
            $table->unsignedBigInteger('scanned_by');
            $table->timestamps();

            $table->unique('serial_number_id', 'warehouse_fulfillment_serial_unique');
            $table->unique(
                ['document_item_id', 'serial_number_id'],
                'warehouse_fulfillment_item_serial_unique'
            );
            $table->foreign('document_item_id')
                ->references('id')
                ->on('document_items')
                ->cascadeOnDelete();
            $table->foreign('serial_number_id')
                ->references('id')
                ->on('serial_numbers')
                ->restrictOnDelete();
            $table->foreign('scanned_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_fulfillment_serials');
    }
};
