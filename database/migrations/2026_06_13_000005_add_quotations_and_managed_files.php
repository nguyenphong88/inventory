<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE documents MODIFY type ENUM('purchase','sale','quotation') NOT NULL");
        Schema::table('documents', function (Blueprint $table): void {
            $table->date('valid_until')->nullable()->after('due_date');
        });
        Schema::create('managed_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('path')->unique();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('category')->default('library');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('managed_files');
        Schema::table('documents', fn (Blueprint $table) => $table->dropColumn('valid_until'));
        DB::statement("ALTER TABLE documents MODIFY type ENUM('purchase','sale') NOT NULL");
    }
};
