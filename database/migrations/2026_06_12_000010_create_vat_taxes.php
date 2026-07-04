<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vat_taxes', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->decimal('rate', 5, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['name', 'rate']);
        });

        Schema::table('product_categories', function (Blueprint $table): void {
            $table->foreignId('vat_tax_id')->nullable()->after('vat_rate')->constrained('vat_taxes')->nullOnDelete();
        });
        Schema::table('document_items', function (Blueprint $table): void {
            $table->foreignId('vat_tax_id')->nullable()->after('net_unit_price')->constrained('vat_taxes')->nullOnDelete();
            $table->string('vat_name')->nullable()->after('vat_tax_id');
        });

        $rates = DB::table('product_categories')->where('vat_rate', '>', 0)->distinct()->pluck('vat_rate')
            ->merge(DB::table('document_items')->where('vat_rate', '>', 0)->distinct()->pluck('vat_rate'))
            ->map(fn ($rate) => (float) $rate)->unique()->sort();

        foreach ($rates as $rate) {
            $id = DB::table('vat_taxes')->insertGetId([
                'name' => 'VAT',
                'rate' => $rate,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('product_categories')->where('vat_rate', $rate)->update(['vat_tax_id' => $id]);
            DB::table('document_items')->where('vat_rate', $rate)->update([
                'vat_tax_id' => $id,
                'vat_name' => 'VAT',
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('document_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('vat_tax_id');
            $table->dropColumn('vat_name');
        });
        Schema::table('product_categories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('vat_tax_id');
        });
        Schema::dropIfExists('vat_taxes');
    }
};
