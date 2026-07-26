<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('serial_batches', function (Blueprint $table): void {
            $table->string('label_size', 12)->default('medium')->after('label_type');
        });
    }

    public function down(): void
    {
        Schema::table('serial_batches', function (Blueprint $table): void {
            $table->dropColumn('label_size');
        });
    }
};
