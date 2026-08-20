<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assistant_sessions')) {
            Schema::create('assistant_sessions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('workflow_id', 100);
                $table->unsignedSmallInteger('workflow_version')->default(1);
                $table->string('current_step', 100);
                $table->string('status', 20)->default('active');
                $table->json('context')->nullable();
                $table->timestamp('last_activity_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status', 'last_activity_at'], 'assistant_sessions_user_status_idx');
            });
        }

        if (! Schema::hasTable('assistant_events')) {
            Schema::create('assistant_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('assistant_session_id')->constrained('assistant_sessions')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('workflow_id', 100);
                $table->unsignedSmallInteger('workflow_version')->default(1);
                $table->string('step_id', 100)->nullable();
                $table->string('action', 30);
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'workflow_id', 'created_at'], 'assistant_events_user_workflow_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_events');
        Schema::dropIfExists('assistant_sessions');
    }
};
