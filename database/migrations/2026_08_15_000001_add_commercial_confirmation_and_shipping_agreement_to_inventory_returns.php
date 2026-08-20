<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('inventory_returns', 'commercial_confirmed_at')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->timestamp('commercial_confirmed_at')->nullable()->after('posted_at');
            });
        }
        if (! Schema::hasColumn('inventory_returns', 'commercial_confirmed_by')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->foreignId('commercial_confirmed_by')->nullable()->after('commercial_confirmed_at')
                    ->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('inventory_returns', 'return_shipping_bearer')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->enum('return_shipping_bearer', ['store', 'customer'])->nullable()->after('note');
                $table->unsignedBigInteger('return_shipping_amount')->default(0)->after('return_shipping_bearer');
            });
        }

        if (! Schema::hasColumn('inventory_return_items', 'commercial_confirmed_at')) {
            Schema::table('inventory_return_items', function (Blueprint $table): void {
                $table->timestamp('commercial_confirmed_at')->nullable()->after('gross_amount');
                $table->foreignId('commercial_confirmed_by')->nullable()->after('commercial_confirmed_at')
                    ->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('inventory_returns', 'commercial_confirmed_by')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('commercial_confirmed_by');
            });
        }
        if (Schema::hasColumn('inventory_returns', 'commercial_confirmed_at')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropColumn('commercial_confirmed_at');
            });
        }
        if (Schema::hasColumn('inventory_returns', 'return_shipping_bearer')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropColumn(['return_shipping_bearer', 'return_shipping_amount']);
            });
        }
        if (Schema::hasColumn('inventory_return_items', 'commercial_confirmed_by')) {
            Schema::table('inventory_return_items', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('commercial_confirmed_by');
            });
        }
        if (Schema::hasColumn('inventory_return_items', 'commercial_confirmed_at')) {
            Schema::table('inventory_return_items', function (Blueprint $table): void {
                $table->dropColumn('commercial_confirmed_at');
            });
        }
    }
};
