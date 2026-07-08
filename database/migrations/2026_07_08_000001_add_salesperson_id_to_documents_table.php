<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('documents', 'salesperson_id')) {
            Schema::table('documents', function (Blueprint $table): void {
                $table->foreignId('salesperson_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('documents', 'salesperson_id')) {
            Schema::table('documents', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('salesperson_id');
            });
        }
    }
};
