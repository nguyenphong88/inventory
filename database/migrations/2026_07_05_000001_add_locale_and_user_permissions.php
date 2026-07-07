<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_permissions')) {
            Schema::create('user_permissions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('module', 80);
                $table->string('action', 40);
                $table->timestamps();
                $table->unique(['user_id', 'module', 'action']);
                $table->index(['module', 'action']);
            });
        }

        if (Schema::hasTable('settings')) {
            DB::table('settings')->updateOrInsert(
                ['key' => 'app_locale'],
                ['value' => 'en', 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permissions');
        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'app_locale')->delete();
        }
    }
};
