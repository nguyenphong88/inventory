<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table): void {
            $table->string('invoice_email')->nullable()->after('representative');
            $table->string('tax_status')->nullable()->after('invoice_email');
            $table->string('tax_authority')->nullable()->after('tax_status');
            $table->string('tax_lookup_source')->nullable()->after('tax_authority');
            $table->timestamp('tax_lookup_at')->nullable()->after('tax_lookup_source');
            $table->index('tax_code');
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table): void {
            $table->dropIndex(['tax_code']);
            $table->dropColumn(['invoice_email', 'tax_status', 'tax_authority', 'tax_lookup_source', 'tax_lookup_at']);
        });
    }
};
