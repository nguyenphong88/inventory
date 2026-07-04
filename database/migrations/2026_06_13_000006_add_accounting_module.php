<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('accounting_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->enum('type', ['cash', 'bank']);
            $table->unsignedBigInteger('opening_balance')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->string('payment_channel', 20)->nullable()->after('payment_method');
            $table->unsignedBigInteger('paid_amount')->default(0)->after('grand_total');
        });

        Schema::create('accounting_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->constrained('accounting_accounts')->restrictOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('documents')->cascadeOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->enum('direction', ['receipt', 'payment']);
            $table->enum('source', ['document', 'debt', 'manual']);
            $table->string('category', 100);
            $table->date('transaction_date');
            $table->unsignedBigInteger('amount');
            $table->string('reference')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['transaction_date', 'direction']);
            $table->index(['document_id', 'source']);
        });

        $now = now();
        DB::table('accounting_accounts')->insert([
            ['name' => 'Quỹ tiền mặt', 'type' => 'cash', 'opening_balance' => 0, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Tài khoản ngân hàng', 'type' => 'bank', 'opening_balance' => 0, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('documents')->where('payment_status', 'paid')->whereIn('type', ['purchase', 'sale'])
            ->update(['paid_amount' => DB::raw('grand_total')]);
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_transactions');
        Schema::table('documents', function (Blueprint $table): void {
            $table->dropColumn(['payment_channel', 'paid_amount']);
        });
        Schema::dropIfExists('accounting_accounts');
    }
};
