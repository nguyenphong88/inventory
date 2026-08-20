<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('serial_terminal_dispositions')) {
            Schema::create('serial_terminal_dispositions', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->foreignId('serial_number_id')->unique()->constrained('serial_numbers')->restrictOnDelete();
                $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
                $table->foreignId('source_document_id')->nullable()->constrained('documents')->restrictOnDelete();
                $table->foreignId('source_document_item_id')->nullable()->constrained('document_items')->restrictOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('partners')->restrictOnDelete();
                $table->string('type', 30);
                $table->text('reason');
                $table->text('note')->nullable();
                $table->foreignId('authorized_by')->constrained('users')->restrictOnDelete();
                $table->timestamp('processed_at');
                $table->string('idempotency_key', 120)->unique();
                $table->timestamps();
                $table->index(['warehouse_id', 'type', 'processed_at'], 'terminal_dispositions_warehouse_type_idx');
            });
        }

        if (! Schema::hasColumn('serial_state_transitions', 'serial_terminal_disposition_id')) {
            Schema::table('serial_state_transitions', function (Blueprint $table): void {
                $table->foreignId('serial_terminal_disposition_id')->nullable()->unique()
                    ->after('inventory_return_item_id')->constrained('serial_terminal_dispositions')->restrictOnDelete();
            });
        }

        // MySQL can leave a newly-created table behind when a later foreign key
        // fails. Complete the missing constraints on that empty partial table
        // rather than dropping it outside the migration.
        $foreignKeys = collect(DB::select("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'serial_terminal_dispositions' AND CONSTRAINT_TYPE = 'FOREIGN KEY'"))
            ->pluck('CONSTRAINT_NAME')
            ->all();
        if (! in_array('serial_terminal_dispositions_source_document_id_foreign', $foreignKeys, true)) {
            Schema::table('serial_terminal_dispositions', function (Blueprint $table): void {
                $table->foreign('source_document_id')->references('id')->on('documents')->restrictOnDelete();
            });
        }
        if (! in_array('serial_terminal_dispositions_source_document_item_id_foreign', $foreignKeys, true)) {
            Schema::table('serial_terminal_dispositions', function (Blueprint $table): void {
                $table->foreign('source_document_item_id')->references('id')->on('document_items')->restrictOnDelete();
            });
        }
        if (! in_array('serial_terminal_dispositions_partner_id_foreign', $foreignKeys, true)) {
            Schema::table('serial_terminal_dispositions', function (Blueprint $table): void {
                $table->foreign('partner_id')->references('id')->on('partners')->restrictOnDelete();
            });
        }
        if (! in_array('serial_terminal_dispositions_authorized_by_foreign', $foreignKeys, true)) {
            Schema::table('serial_terminal_dispositions', function (Blueprint $table): void {
                $table->foreign('authorized_by')->references('id')->on('users')->restrictOnDelete();
            });
        }

        DB::statement("ALTER TABLE serial_numbers MODIFY status ENUM('available','sold','reserved','in_use','service','returned_supplier','quarantine','defective','liquidated','scrapped','void') NOT NULL DEFAULT 'available'");
        DB::statement("ALTER TABLE stock_movements MODIFY type ENUM('opening','purchase','sale','adjustment','transfer_out','transfer_in','usage_out','usage_return','supplier_return','supplier_return_void','customer_return','customer_return_void','inspection_release','inspection_blocked','defective_return','defective_supplier_return','liquidation','scrap') NOT NULL");
    }

    public function down(): void
    {
        DB::table('serial_numbers')->whereIn('status', ['liquidated', 'scrapped'])->update(['status' => 'defective']);
        DB::table('stock_movements')->whereIn('type', ['defective_supplier_return', 'liquidation', 'scrap'])->update(['type' => 'adjustment']);
        if (Schema::hasColumn('serial_state_transitions', 'serial_terminal_disposition_id')) {
            Schema::table('serial_state_transitions', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('serial_terminal_disposition_id');
            });
        }
        Schema::dropIfExists('serial_terminal_dispositions');
    }
};
