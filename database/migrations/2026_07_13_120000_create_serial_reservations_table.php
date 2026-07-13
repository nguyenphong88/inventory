<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('serial_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('serial_number_id')->nullable()->constrained()->cascadeOnDelete();
            $table->char('serial_key', 64)->unique();
            $table->string('serial_text');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('session_key', 64);
            $table->string('tab_token', 64);
            $table->enum('context', ['sale', 'warranty']);
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['user_id', 'session_key', 'tab_token']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serial_reservations');
    }
};
