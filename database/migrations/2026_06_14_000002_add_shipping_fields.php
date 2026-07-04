<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->string('shipping_method', 120)->nullable()->after('reference');
            $table->unsignedBigInteger('shipping_cost')->default(0)->after('shipping_method');
        });
        Schema::table('warranty_cases', function (Blueprint $table): void {
            $table->string('shipping_method', 120)->nullable()->after('accessories');
            $table->unsignedBigInteger('shipping_cost')->default(0)->after('shipping_method');
        });
    }

    public function down(): void
    {
        Schema::table('documents', fn (Blueprint $table) => $table->dropColumn(['shipping_method', 'shipping_cost']));
        Schema::table('warranty_cases', fn (Blueprint $table) => $table->dropColumn(['shipping_method', 'shipping_cost']));
    }
};
