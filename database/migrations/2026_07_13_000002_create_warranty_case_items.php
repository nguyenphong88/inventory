<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('warranty_case_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warranty_case_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(1);
            $table->foreignId('serial_number_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('product_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('original_customer_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('sale_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('replacement_serial_id')->nullable()->constrained('serial_numbers')->nullOnDelete();
            $table->string('serial_text');
            $table->enum('eligibility', ['eligible', 'expired', 'not_sold_here', 'user_damage', 'pending_inspection']);
            $table->string('warranty_name')->nullable();
            $table->date('sold_at')->nullable();
            $table->date('warranty_expires_at')->nullable();
            $table->string('manufacturer_warranty_provider')->nullable();
            $table->date('manufacturer_warranty_until')->nullable();
            $table->text('symptoms')->nullable();
            $table->text('physical_condition')->nullable();
            $table->text('accessories')->nullable();
            $table->text('diagnosis')->nullable();
            $table->string('resolution', 40)->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
            $table->unique(['warranty_case_id', 'position']);
            $table->unique(['warranty_case_id', 'serial_text'], 'warranty_case_items_case_serial_unique');
            $table->index(['serial_number_id', 'warranty_case_id']);
        });

        DB::table('warranty_cases')->orderBy('id')->chunkById(200, function ($cases): void {
            $rows = [];
            foreach ($cases as $case) {
                $rows[] = [
                    'warranty_case_id' => $case->id,
                    'position' => 1,
                    'serial_number_id' => $case->serial_number_id,
                    'product_id' => $case->product_id,
                    'product_category_id' => DB::table('products')->where('id', $case->product_id)->value('product_category_id'),
                    'original_customer_id' => $case->original_customer_id,
                    'sale_document_id' => $case->sale_document_id,
                    'replacement_serial_id' => $case->replacement_serial_id,
                    'serial_text' => $case->serial_text,
                    'eligibility' => $case->eligibility,
                    'warranty_name' => null,
                    'sold_at' => DB::table('serial_numbers')->where('id', $case->serial_number_id)->value('sold_at'),
                    'warranty_expires_at' => $case->warranty_expires_at,
                    'manufacturer_warranty_provider' => DB::table('serial_numbers')->where('id', $case->serial_number_id)->value('manufacturer_warranty_provider'),
                    'manufacturer_warranty_until' => DB::table('serial_numbers')->where('id', $case->serial_number_id)->value('manufacturer_warranty_until'),
                    'symptoms' => $case->symptoms,
                    'physical_condition' => $case->physical_condition,
                    'accessories' => $case->accessories,
                    'diagnosis' => $case->diagnosis,
                    'resolution' => $case->resolution,
                    'resolution_note' => $case->resolution_note,
                    'created_at' => $case->created_at,
                    'updated_at' => $case->updated_at,
                ];
            }
            DB::table('warranty_case_items')->insert($rows);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_case_items');
    }
};
