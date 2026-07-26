<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach ([
            'net_amount' => fn (Blueprint $table) => $table->unsignedBigInteger('net_amount')->default(0)->after('unit_amount'),
            'tax_amount' => fn (Blueprint $table) => $table->unsignedBigInteger('tax_amount')->default(0)->after('net_amount'),
            'gross_amount' => fn (Blueprint $table) => $table->unsignedBigInteger('gross_amount')->default(0)->after('tax_amount'),
        ] as $column => $definition) {
            if (! Schema::hasColumn('inventory_return_items', $column)) {
                Schema::table('inventory_return_items', $definition);
            }
        }

        foreach ([
            'commercial_total' => fn (Blueprint $table) => $table->unsignedBigInteger('commercial_total')->default(0)->after('note'),
            'debt_offset' => fn (Blueprint $table) => $table->unsignedBigInteger('debt_offset')->default(0)->after('commercial_total'),
            'refund_due' => fn (Blueprint $table) => $table->unsignedBigInteger('refund_due')->default(0)->after('debt_offset'),
            'financial_status' => fn (Blueprint $table) => $table
                ->enum('financial_status', ['pending', 'refund_due', 'settled', 'voided'])
                ->default('pending')
                ->after('refund_due'),
        ] as $column => $definition) {
            if (! Schema::hasColumn('inventory_returns', $column)) {
                Schema::table('inventory_returns', $definition);
            }
        }

        DB::statement(
            'UPDATE inventory_return_items AS return_items '
            .'INNER JOIN document_items AS source_items '
            .'ON source_items.id = return_items.original_document_item_id '
            .'SET return_items.net_amount = source_items.net_unit_price * return_items.quantity, '
            .'return_items.gross_amount = source_items.gross_unit_price * return_items.quantity, '
            .'return_items.tax_amount = GREATEST(0, '
            .'(source_items.gross_unit_price - source_items.net_unit_price) * return_items.quantity)'
        );
        DB::statement(
            "UPDATE inventory_returns AS returns_header SET returns_header.commercial_total = "
            ."CASE WHEN returns_header.status IN ('posted','voided') THEN COALESCE(("
            .'SELECT SUM(return_items.gross_amount) FROM inventory_return_items AS return_items '
            .'WHERE return_items.inventory_return_id = returns_header.id'
            ."), 0) ELSE 0 END, returns_header.financial_status = CASE "
            ."WHEN returns_header.status = 'voided' THEN 'voided' ELSE 'pending' END"
        );
        $postedReturns = DB::table('inventory_returns')
            ->join('documents', 'documents.id', '=', 'inventory_returns.original_document_id')
            ->where('inventory_returns.status', 'posted')
            ->orderBy('inventory_returns.original_document_id')
            ->orderBy('inventory_returns.return_date')
            ->orderBy('inventory_returns.id')
            ->get([
                'inventory_returns.id',
                'inventory_returns.original_document_id',
                'inventory_returns.commercial_total',
                'documents.grand_total',
                'documents.shipping_cost',
                'documents.paid_amount',
            ]);
        $creditedByDocument = [];
        foreach ($postedReturns as $postedReturn) {
            $documentId = (int) $postedReturn->original_document_id;
            $creditedBefore = (int) ($creditedByDocument[$documentId] ?? 0);
            $baseTotal = (int) $postedReturn->grand_total;
            if (! config('inventory.shipping_enabled')) {
                $baseTotal -= (int) $postedReturn->shipping_cost;
            }
            $commercialTotal = (int) $postedReturn->commercial_total;
            $openDebt = max(
                0,
                $baseTotal - $creditedBefore - (int) $postedReturn->paid_amount
            );
            $debtOffset = min($commercialTotal, $openDebt);
            $refundDue = max(0, $commercialTotal - $debtOffset);
            DB::table('inventory_returns')->where('id', $postedReturn->id)->update([
                'debt_offset' => $debtOffset,
                'refund_due' => $refundDue,
                'financial_status' => $refundDue > 0 ? 'refund_due' : 'settled',
            ]);
            $creditedByDocument[$documentId] = $creditedBefore + $commercialTotal;
        }

        if (! Schema::hasColumn('accounting_transactions', 'inventory_return_id')) {
            Schema::table('accounting_transactions', function (Blueprint $table): void {
                $table->unsignedBigInteger('inventory_return_id')->nullable()->after('document_id');
            });
        }
        if (! Schema::hasColumn('accounting_transactions', 'reversal_of_accounting_transaction_id')) {
            Schema::table('accounting_transactions', function (Blueprint $table): void {
                $table->unsignedBigInteger('reversal_of_accounting_transaction_id')
                    ->nullable()
                    ->after('inventory_return_id');
            });
        }
        if (! $this->hasForeignKey('accounting_transactions', 'accounting_transactions_inventory_return_id_foreign')) {
            Schema::table('accounting_transactions', function (Blueprint $table): void {
                $table->foreign('inventory_return_id', 'accounting_transactions_inventory_return_id_foreign')
                    ->references('id')
                    ->on('inventory_returns')
                    ->restrictOnDelete();
            });
        }
        if (! $this->hasForeignKey('accounting_transactions', 'accounting_transactions_reversal_foreign')) {
            Schema::table('accounting_transactions', function (Blueprint $table): void {
                $table->foreign(
                    'reversal_of_accounting_transaction_id',
                    'accounting_transactions_reversal_foreign'
                )->references('id')->on('accounting_transactions')->restrictOnDelete();
            });
        }
        if (! Schema::hasIndex('accounting_transactions', 'accounting_transactions_return_source_unique')) {
            Schema::table('accounting_transactions', function (Blueprint $table): void {
                $table->unique(
                    ['inventory_return_id', 'source'],
                    'accounting_transactions_return_source_unique'
                );
            });
        }
        if (! Schema::hasIndex('accounting_transactions', 'accounting_transactions_reversal_unique')) {
            Schema::table('accounting_transactions', function (Blueprint $table): void {
                $table->unique(
                    'reversal_of_accounting_transaction_id',
                    'accounting_transactions_reversal_unique'
                );
            });
        }

        if (Schema::hasTable('accounting_transactions')) {
            DB::statement(
                "ALTER TABLE accounting_transactions MODIFY source "
                ."ENUM('document','debt','manual','return','return_reversal') NOT NULL"
            );
        }
    }

    public function down(): void
    {
        DB::table('accounting_transactions')
            ->whereIn('source', ['return', 'return_reversal'])
            ->delete();

        DB::statement(
            "ALTER TABLE accounting_transactions MODIFY source "
            ."ENUM('document','debt','manual') NOT NULL"
        );

        Schema::table('accounting_transactions', function (Blueprint $table): void {
            $table->dropForeign('accounting_transactions_reversal_foreign');
            $table->dropForeign('accounting_transactions_inventory_return_id_foreign');
            $table->dropUnique('accounting_transactions_reversal_unique');
            $table->dropUnique('accounting_transactions_return_source_unique');
            $table->dropColumn([
                'reversal_of_accounting_transaction_id',
                'inventory_return_id',
            ]);
        });

        Schema::table('inventory_returns', function (Blueprint $table): void {
            $table->dropColumn([
                'commercial_total',
                'debt_offset',
                'refund_due',
                'financial_status',
            ]);
        });

        Schema::table('inventory_return_items', function (Blueprint $table): void {
            $table->dropColumn(['net_amount', 'tax_amount', 'gross_amount']);
        });
    }

    private function hasForeignKey(string $table, string $name): bool
    {
        return collect(Schema::getForeignKeys($table))
            ->contains(fn (array $foreign) => ($foreign['name'] ?? null) === $name);
    }
};
