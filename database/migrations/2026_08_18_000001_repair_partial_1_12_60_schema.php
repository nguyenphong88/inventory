<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->repairAssistantTables();
        $this->repairCommercialReturnColumns();
        $this->repairTerminalDispositionTables();
        $this->repairDispositionEnums();
    }

    public function down(): void
    {
        // Repair migrations never remove recovered production structures.
    }

    private function repairAssistantTables(): void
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
        } else {
            $this->addAssistantSessionColumns();
            $this->ensureForeignKey('assistant_sessions', 'assistant_sessions_user_id_foreign', ['user_id'], 'users', ['id'], 'cascade');
            $this->ensureIndex('assistant_sessions', 'assistant_sessions_user_status_idx', ['user_id', 'status', 'last_activity_at']);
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
        } else {
            $this->addAssistantEventColumns();
            $this->ensureForeignKey('assistant_events', 'assistant_events_assistant_session_id_foreign', ['assistant_session_id'], 'assistant_sessions', ['id'], 'cascade');
            $this->ensureForeignKey('assistant_events', 'assistant_events_user_id_foreign', ['user_id'], 'users', ['id'], 'cascade');
            $this->ensureIndex('assistant_events', 'assistant_events_user_workflow_idx', ['user_id', 'workflow_id', 'created_at']);
        }
    }

    private function addAssistantSessionColumns(): void
    {
        $columns = [
            'id' => fn (Blueprint $table) => $table->id(),
            'user_id' => fn (Blueprint $table) => $table->unsignedBigInteger('user_id'),
            'workflow_id' => fn (Blueprint $table) => $table->string('workflow_id', 100),
            'workflow_version' => fn (Blueprint $table) => $table->unsignedSmallInteger('workflow_version')->default(1),
            'current_step' => fn (Blueprint $table) => $table->string('current_step', 100),
            'status' => fn (Blueprint $table) => $table->string('status', 20)->default('active'),
            'context' => fn (Blueprint $table) => $table->json('context')->nullable(),
            'last_activity_at' => fn (Blueprint $table) => $table->timestamp('last_activity_at')->nullable(),
            'created_at' => fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
            'updated_at' => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
        ];
        $this->addMissingColumns('assistant_sessions', $columns);
    }

    private function addAssistantEventColumns(): void
    {
        $columns = [
            'id' => fn (Blueprint $table) => $table->id(),
            'assistant_session_id' => fn (Blueprint $table) => $table->unsignedBigInteger('assistant_session_id'),
            'user_id' => fn (Blueprint $table) => $table->unsignedBigInteger('user_id'),
            'workflow_id' => fn (Blueprint $table) => $table->string('workflow_id', 100),
            'workflow_version' => fn (Blueprint $table) => $table->unsignedSmallInteger('workflow_version')->default(1),
            'step_id' => fn (Blueprint $table) => $table->string('step_id', 100)->nullable(),
            'action' => fn (Blueprint $table) => $table->string('action', 30),
            'metadata' => fn (Blueprint $table) => $table->json('metadata')->nullable(),
            'created_at' => fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
            'updated_at' => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
        ];
        $this->addMissingColumns('assistant_events', $columns);
    }

    private function repairCommercialReturnColumns(): void
    {
        if (Schema::hasTable('inventory_returns')) {
            $this->addMissingColumns('inventory_returns', [
                'commercial_confirmed_at' => fn (Blueprint $table) => $table->timestamp('commercial_confirmed_at')->nullable(),
                'commercial_confirmed_by' => fn (Blueprint $table) => $table->unsignedBigInteger('commercial_confirmed_by')->nullable(),
                'return_shipping_bearer' => fn (Blueprint $table) => $table->enum('return_shipping_bearer', ['store', 'customer'])->nullable(),
                'return_shipping_amount' => fn (Blueprint $table) => $table->unsignedBigInteger('return_shipping_amount')->default(0),
            ]);
            $this->ensureForeignKey('inventory_returns', 'inventory_returns_commercial_confirmed_by_foreign', ['commercial_confirmed_by'], 'users', ['id'], 'set null');
        }

        if (Schema::hasTable('inventory_return_items')) {
            $this->addMissingColumns('inventory_return_items', [
                'commercial_confirmed_at' => fn (Blueprint $table) => $table->timestamp('commercial_confirmed_at')->nullable(),
                'commercial_confirmed_by' => fn (Blueprint $table) => $table->unsignedBigInteger('commercial_confirmed_by')->nullable(),
            ]);
            $this->ensureForeignKey('inventory_return_items', 'inventory_return_items_commercial_confirmed_by_foreign', ['commercial_confirmed_by'], 'users', ['id'], 'set null');
        }
    }

    private function repairTerminalDispositionTables(): void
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
        } else {
            $this->addTerminalDispositionColumns();
            $this->ensureIndex('serial_terminal_dispositions', 'serial_terminal_dispositions_code_unique', ['code'], true);
            $this->ensureIndex('serial_terminal_dispositions', 'serial_terminal_dispositions_serial_number_id_unique', ['serial_number_id'], true);
            $this->ensureIndex('serial_terminal_dispositions', 'serial_terminal_dispositions_idempotency_key_unique', ['idempotency_key'], true);
            $this->ensureIndex('serial_terminal_dispositions', 'terminal_dispositions_warehouse_type_idx', ['warehouse_id', 'type', 'processed_at']);
            $this->ensureForeignKey('serial_terminal_dispositions', 'serial_terminal_dispositions_serial_number_id_foreign', ['serial_number_id'], 'serial_numbers', ['id'], 'restrict');
            $this->ensureForeignKey('serial_terminal_dispositions', 'serial_terminal_dispositions_warehouse_id_foreign', ['warehouse_id'], 'warehouses', ['id'], 'restrict');
            $this->ensureForeignKey('serial_terminal_dispositions', 'serial_terminal_dispositions_source_document_id_foreign', ['source_document_id'], 'documents', ['id'], 'restrict');
            $this->ensureForeignKey('serial_terminal_dispositions', 'serial_terminal_dispositions_source_document_item_id_foreign', ['source_document_item_id'], 'document_items', ['id'], 'restrict');
            $this->ensureForeignKey('serial_terminal_dispositions', 'serial_terminal_dispositions_partner_id_foreign', ['partner_id'], 'partners', ['id'], 'restrict');
            $this->ensureForeignKey('serial_terminal_dispositions', 'serial_terminal_dispositions_authorized_by_foreign', ['authorized_by'], 'users', ['id'], 'restrict');
        }

        if (Schema::hasTable('serial_state_transitions')) {
            $this->addMissingColumns('serial_state_transitions', [
                'serial_terminal_disposition_id' => fn (Blueprint $table) => $table->unsignedBigInteger('serial_terminal_disposition_id')->nullable(),
            ]);
            $this->ensureIndex('serial_state_transitions', 'serial_state_transitions_serial_terminal_disposition_id_unique', ['serial_terminal_disposition_id'], true);
            $this->ensureForeignKey('serial_state_transitions', 'serial_state_transitions_serial_terminal_disposition_id_foreign', ['serial_terminal_disposition_id'], 'serial_terminal_dispositions', ['id'], 'restrict');
        }
    }

    private function addTerminalDispositionColumns(): void
    {
        $columns = [
            'id' => fn (Blueprint $table) => $table->id(),
            'code' => fn (Blueprint $table) => $table->string('code', 50),
            'serial_number_id' => fn (Blueprint $table) => $table->unsignedBigInteger('serial_number_id'),
            'warehouse_id' => fn (Blueprint $table) => $table->unsignedBigInteger('warehouse_id'),
            'source_document_id' => fn (Blueprint $table) => $table->unsignedBigInteger('source_document_id')->nullable(),
            'source_document_item_id' => fn (Blueprint $table) => $table->unsignedBigInteger('source_document_item_id')->nullable(),
            'partner_id' => fn (Blueprint $table) => $table->unsignedBigInteger('partner_id')->nullable(),
            'type' => fn (Blueprint $table) => $table->string('type', 30),
            'reason' => fn (Blueprint $table) => $table->text('reason'),
            'note' => fn (Blueprint $table) => $table->text('note')->nullable(),
            'authorized_by' => fn (Blueprint $table) => $table->unsignedBigInteger('authorized_by'),
            'processed_at' => fn (Blueprint $table) => $table->timestamp('processed_at'),
            'idempotency_key' => fn (Blueprint $table) => $table->string('idempotency_key', 120),
            'created_at' => fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
            'updated_at' => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
        ];
        $this->addMissingColumns('serial_terminal_dispositions', $columns);
    }

    /** @param array<string, callable(Blueprint): mixed> $columns */
    private function addMissingColumns(string $table, array $columns): void
    {
        foreach ($columns as $column => $definition) {
            if (Schema::hasColumn($table, $column)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($definition): void {
                $definition($blueprint);
            });
        }
    }

    /** @param array<int, string> $columns */
    private function ensureIndex(string $table, string $name, array $columns, bool $unique = false): void
    {
        $indexes = collect(Schema::getIndexes($table));
        $matching = $indexes->first(fn (array $index): bool => $index['columns'] === $columns && (bool) $index['unique'] === $unique);
        if ($matching) {
            return;
        }

        if ($named = $indexes->firstWhere('name', $name)) {
            Schema::table($table, function (Blueprint $blueprint) use ($named, $name): void {
                (bool) $named['unique'] ? $blueprint->dropUnique($name) : $blueprint->dropIndex($name);
            });
        }

        Schema::table($table, function (Blueprint $blueprint) use ($name, $columns, $unique): void {
            $unique ? $blueprint->unique($columns, $name) : $blueprint->index($columns, $name);
        });
    }

    /** @param array<int, string> $columns @param array<int, string> $foreignColumns */
    private function ensureForeignKey(string $table, string $name, array $columns, string $foreignTable, array $foreignColumns, string $onDelete): void
    {
        $foreignKeys = collect(Schema::getForeignKeys($table));
        $matching = $foreignKeys->first(function (array $foreign) use ($columns, $foreignTable, $foreignColumns, $onDelete): bool {
            return $foreign['columns'] === $columns
                && $foreign['foreign_table'] === $foreignTable
                && $foreign['foreign_columns'] === $foreignColumns
                && strtolower((string) $foreign['on_delete']) === $onDelete;
        });
        if ($matching) {
            return;
        }

        $conflicting = $foreignKeys->filter(fn (array $foreign): bool => $foreign['name'] === $name || $foreign['columns'] === $columns);
        foreach ($conflicting as $foreign) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign($foreign['name']));
        }

        Schema::table($table, function (Blueprint $blueprint) use ($name, $columns, $foreignTable, $foreignColumns, $onDelete): void {
            $blueprint->foreign($columns, $name)
                ->references($foreignColumns)
                ->on($foreignTable)
                ->onDelete($onDelete);
        });
    }

    private function repairDispositionEnums(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $this->ensureEnumValues('serial_numbers', 'status', ['liquidated', 'scrapped', 'void'],
            "ALTER TABLE `serial_numbers` MODIFY `status` ENUM('available','sold','reserved','in_use','service','returned_supplier','quarantine','defective','liquidated','scrapped','void') NOT NULL DEFAULT 'available'");
        $this->ensureEnumValues('stock_movements', 'type', ['defective_supplier_return', 'liquidation', 'scrap'],
            "ALTER TABLE `stock_movements` MODIFY `type` ENUM('opening','purchase','sale','adjustment','transfer_out','transfer_in','usage_out','usage_return','supplier_return','supplier_return_void','customer_return','customer_return_void','inspection_release','inspection_blocked','defective_return','defective_supplier_return','liquidation','scrap') NOT NULL");
    }

    /** @param array<int, string> $values */
    private function ensureEnumValues(string $table, string $column, array $values, string $statement): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        $definition = collect(Schema::getColumns($table))->firstWhere('name', $column);
        $type = strtolower((string) ($definition['type'] ?? ''));
        if (collect($values)->every(fn (string $value): bool => str_contains($type, "'{$value}'"))) {
            return;
        }

        DB::statement($statement);
    }
};
