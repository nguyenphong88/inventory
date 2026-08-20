<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('warehouse_fulfillment_serials', function (Blueprint $table): void {
            $table->index('serial_number_id', 'warehouse_fulfillment_serial_lookup');
        });

        Schema::table('warehouse_fulfillment_serials', function (Blueprint $table): void {
            $table->dropUnique('warehouse_fulfillment_serial_unique');
            $table->unsignedBigInteger('active_serial_number_id')->nullable()->after('serial_number_id');
            $table->timestamp('released_at')->nullable()->after('scanned_by');
            $table->unique('active_serial_number_id', 'warehouse_fulfillment_active_serial_unique');
            $table->foreign('active_serial_number_id')
                ->references('id')
                ->on('serial_numbers')
                ->restrictOnDelete();
        });

        DB::table('warehouse_fulfillment_serials')
            ->whereNull('released_at')
            ->update(['active_serial_number_id' => DB::raw('serial_number_id')]);
    }

    public function down(): void
    {
        DB::table('warehouse_fulfillment_serials')
            ->whereNull('active_serial_number_id')
            ->delete();

        Schema::table('warehouse_fulfillment_serials', function (Blueprint $table): void {
            $table->dropForeign(['active_serial_number_id']);
            $table->dropUnique('warehouse_fulfillment_active_serial_unique');
            $table->dropColumn(['active_serial_number_id', 'released_at']);
            $table->unique('serial_number_id', 'warehouse_fulfillment_serial_unique');
            $table->dropIndex('warehouse_fulfillment_serial_lookup');
        });
    }
};
