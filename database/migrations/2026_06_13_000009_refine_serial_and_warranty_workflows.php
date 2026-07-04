<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('serial_numbers', function (Blueprint $table): void {
            $table->dropUnique('serial_numbers_serial_unique');
            $table->unique(['product_id', 'serial'], 'serial_numbers_product_serial_unique');
        });

        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->enum('condition', ['new', 'used'])->default('new')->after('type');
        });

        Schema::table('warranty_cases', function (Blueprint $table): void {
            $table->foreignId('original_customer_id')->nullable()->after('customer_id')->constrained('partners')->nullOnDelete();
            $table->unsignedInteger('expected_return_days')->nullable()->after('expected_return_date');
        });

        DB::table('warranty_cases')->whereNotNull('customer_id')->update([
            'original_customer_id' => DB::raw('customer_id'),
        ]);
    }

    public function down(): void
    {
        Schema::table('warranty_cases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('original_customer_id');
            $table->dropColumn('expected_return_days');
        });
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropColumn('condition'));
        Schema::table('serial_numbers', function (Blueprint $table): void {
            $table->dropUnique('serial_numbers_product_serial_unique');
            $table->unique('serial');
        });
    }
};
