<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->enum('fulfillment_mode', ['direct', 'warehouse'])
                ->default('direct')
                ->after('type');
            $table->enum('fulfillment_status', [
                'not_required',
                'pending',
                'picking',
                'ready',
                'fulfilled',
                'returned',
                'cancelled',
            ])->default('not_required')->after('fulfillment_mode');
            $table->unsignedBigInteger('warehouse_assigned_to')->nullable()->after('warehouse_id');
            $table->timestamp('warehouse_started_at')->nullable()->after('warehouse_assigned_to');
            $table->timestamp('fulfilled_at')->nullable()->after('warehouse_started_at');
            $table->unsignedBigInteger('fulfilled_by')->nullable()->after('fulfilled_at');

            $table->index(
                ['type', 'fulfillment_mode', 'fulfillment_status', 'warehouse_id'],
                'documents_fulfillment_queue_index'
            );
            $table->foreign('warehouse_assigned_to')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->foreign('fulfilled_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->dropForeign(['fulfilled_by']);
            $table->dropForeign(['warehouse_assigned_to']);
            $table->dropIndex('documents_fulfillment_queue_index');
            $table->dropColumn([
                'fulfilled_by',
                'fulfilled_at',
                'warehouse_started_at',
                'warehouse_assigned_to',
                'fulfillment_status',
                'fulfillment_mode',
            ]);
        });
    }
};
