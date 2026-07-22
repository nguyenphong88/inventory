<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('serial_numbers', function (Blueprint $table): void {
            $table->unsignedSmallInteger('purchase_warranty_months')->nullable()->after('manufacturer_warranty_until');
            $table->date('purchase_warranty_started_at')->nullable()->after('purchase_warranty_months');
            $table->text('notes')->nullable()->after('purchase_warranty_started_at');
        });
    }

    public function down(): void
    {
        Schema::table('serial_numbers', fn (Blueprint $table) => $table->dropColumn(['purchase_warranty_months', 'purchase_warranty_started_at', 'notes']));
    }
};
