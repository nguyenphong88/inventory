<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('warranty_cases', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('serial_number_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('customer_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('sale_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('external_partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('replacement_serial_id')->nullable()->constrained('serial_numbers')->nullOnDelete();
            $table->enum('service_type', ['warranty', 'repair_service']);
            $table->enum('eligibility', ['eligible', 'expired', 'not_sold_here', 'user_damage', 'pending_inspection']);
            $table->string('status', 40)->default('received');
            $table->string('resolution', 40)->nullable();
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            $table->string('serial_text');
            $table->date('received_date');
            $table->date('warranty_expires_at')->nullable();
            $table->date('expected_return_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('symptoms');
            $table->text('physical_condition')->nullable();
            $table->text('accessories')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('denial_reason')->nullable();
            $table->text('resolution_note')->nullable();
            $table->unsignedBigInteger('service_estimate')->default(0);
            $table->unsignedBigInteger('service_cost')->default(0);
            $table->unsignedBigInteger('refund_amount')->default(0);
            $table->timestamps();
            $table->index(['status', 'received_date']);
        });

        Schema::create('warranty_case_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warranty_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('action', 60);
            $table->text('note')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('warranty_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warranty_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('stage', 30);
            $table->enum('storage_provider', ['local', 'dropbox', 'box', 'external']);
            $table->string('original_name')->nullable();
            $table->string('path', 1000);
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_attachments');
        Schema::dropIfExists('warranty_case_events');
        Schema::dropIfExists('warranty_cases');
    }
};
