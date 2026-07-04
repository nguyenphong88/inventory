<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('shipping_methods');

        Schema::create('shipping_methods', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 40)->default('carrier');
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('tracking_url_template', 500)->nullable();
            $table->boolean('requires_staff')->default(false);
            $table->boolean('requires_tracking_code')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipping_method_id')->nullable()->constrained('shipping_methods')->nullOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('documents')->cascadeOnDelete();
            $table->foreignId('warranty_case_id')->nullable()->constrained('warranty_cases')->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stage', 40)->default('outgoing');
            $table->string('direction', 20)->default('outgoing');
            $table->string('method_name', 120);
            $table->string('carrier_name', 120)->nullable();
            $table->string('tracking_code', 120)->nullable();
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->unsignedBigInteger('cost')->default(0);
            $table->unsignedBigInteger('charge_amount')->default(0);
            $table->string('payer', 30)->default('store');
            $table->string('status', 30)->default('pending');
            $table->boolean('show_on_print')->default(true);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['document_id', 'stage']);
            $table->index(['warranty_case_id', 'stage']);
        });

        $now = now();
        DB::table('shipping_methods')->insert([
            ['name' => 'Khách tự mang đến / tự đến lấy', 'type' => 'self', 'contact_name' => null, 'contact_phone' => null, 'tracking_url_template' => null, 'requires_staff' => false, 'requires_tracking_code' => false, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Tự giao', 'type' => 'staff', 'contact_name' => null, 'contact_phone' => null, 'tracking_url_template' => null, 'requires_staff' => true, 'requires_tracking_code' => false, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Grab', 'type' => 'third_party', 'contact_name' => null, 'contact_phone' => null, 'tracking_url_template' => null, 'requires_staff' => false, 'requires_tracking_code' => false, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Viettel Post', 'type' => 'carrier', 'contact_name' => null, 'contact_phone' => null, 'tracking_url_template' => null, 'requires_staff' => false, 'requires_tracking_code' => true, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'J&T Express', 'type' => 'carrier', 'contact_name' => null, 'contact_phone' => null, 'tracking_url_template' => null, 'requires_staff' => false, 'requires_tracking_code' => true, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('shipping_methods');
    }
};
