<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['super_admin', 'admin', 'employee'])->default('employee');
            $table->boolean('active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('product_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('vat_rate', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('serial_factor')->default(1);
            $table->timestamps();
        });

        Schema::create('warranties', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('months')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('unit_id')->constrained();
            $table->string('name')->unique();
            $table->string('sku')->unique();
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('partners', function (Blueprint $table): void {
            $table->id();
            $table->enum('role', ['supplier', 'customer', 'both']);
            $table->enum('type', ['individual', 'company']);
            $table->string('name');
            $table->string('phone', 11)->index();
            $table->string('address');
            $table->string('tax_code')->nullable();
            $table->string('representative')->nullable();
            $table->timestamps();
        });

        Schema::create('product_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['purchase', 'sale']);
            $table->unsignedBigInteger('price');
            $table->timestamp('effective_at');
            $table->timestamps();
            $table->index(['product_id', 'type', 'effective_at']);
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('partner_id')->constrained();
            $table->foreignId('created_by')->constrained('users');
            $table->enum('type', ['purchase', 'sale']);
            $table->string('code')->unique();
            $table->date('document_date');
            $table->enum('payment_method', ['paid', 'debt']);
            $table->enum('payment_status', ['paid', 'unpaid', 'overdue'])->default('paid');
            $table->date('due_date')->nullable();
            $table->string('reference')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('tax_total')->default(0);
            $table->unsignedBigInteger('grand_total')->default(0);
            $table->timestamps();
        });

        Schema::create('document_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('warranty_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('gross_unit_price');
            $table->unsignedBigInteger('net_unit_price');
            $table->decimal('vat_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->unsignedBigInteger('line_total');
            $table->enum('condition', ['new', 'used'])->default('new');
            $table->string('manufacturer_warranty_provider')->nullable();
            $table->date('manufacturer_warranty_until')->nullable();
            $table->boolean('show_manufacturer_warranty')->default(false);
            $table->timestamps();
        });

        Schema::create('serial_numbers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_document_item_id')->nullable()->constrained('document_items')->nullOnDelete();
            $table->foreignId('sale_document_item_id')->nullable()->constrained('document_items')->nullOnDelete();
            $table->string('serial')->unique();
            $table->enum('condition', ['new', 'used'])->default('new');
            $table->enum('status', ['available', 'sold', 'reserved', 'void'])->default('available');
            $table->string('manufacturer_warranty_provider')->nullable();
            $table->date('manufacturer_warranty_until')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'status']);
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->enum('type', ['opening', 'purchase', 'sale', 'adjustment']);
            $table->integer('quantity_delta');
            $table->unsignedBigInteger('unit_cost')->default(0);
            $table->string('reference')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
        });

        Schema::create('serial_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->enum('label_type', ['qr', 'barcode']);
            $table->unsignedInteger('quantity');
            $table->boolean('assigned_to_stock')->default(false);
            $table->json('serials');
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('login_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            $table->boolean('successful')->default(false);
            $table->timestamp('logged_in_at');
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('document_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->enum('document_type', ['purchase', 'sale', 'both']);
            $table->longText('html');
            $table->json('settings')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('cache', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });
        Schema::create('cache_locks', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });
        Schema::create('jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
    }

    public function down(): void
    {
        foreach (['jobs', 'cache_locks', 'cache', 'sessions', 'document_templates', 'settings', 'login_logs', 'activity_logs', 'serial_batches', 'stock_movements', 'serial_numbers', 'document_items', 'documents', 'product_prices', 'partners', 'products', 'warranties', 'units', 'product_categories', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
