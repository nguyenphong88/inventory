<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const OPEN_WARRANTY_STATUSES = [
        'received',
        'inspecting',
        'sent_provider',
        'provider_rejected',
        'repairing',
        'awaiting_replacement',
        'ready_return',
    ];

    private const RECONCILIATION_MARKER = '2026_07_27_000002';

    public function up(): void
    {
        if (! Schema::hasTable('inventory_returns') || ! Schema::hasTable('warranty_cases')) {
            return;
        }
        if (! Schema::hasColumn('inventory_returns', 'warranty_case_id')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->unsignedBigInteger('warranty_case_id')->nullable()->after('original_document_id');
            });
        }
        if (! Schema::hasColumn('inventory_returns', 'warranty_case_snapshot')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->json('warranty_case_snapshot')->nullable()->after('warranty_case_id');
            });
        }
        if (! $this->hasForeignKey('inventory_returns', 'inventory_returns_warranty_case_id_foreign')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->foreign('warranty_case_id')
                    ->references('id')
                    ->on('warranty_cases')
                    ->restrictOnDelete();
            });
        }
        if (! Schema::hasIndex('inventory_returns', 'inventory_returns_warranty_case_unique')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->unique('warranty_case_id', 'inventory_returns_warranty_case_unique');
            });
        }

        $this->reconcileLegacyCustomerReturns();
    }

    public function down(): void
    {
        if (! Schema::hasTable('inventory_returns')) {
            return;
        }
        $this->restoreReconciledWarrantyCases();
        if ($this->hasForeignKey('inventory_returns', 'inventory_returns_warranty_case_id_foreign')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropForeign('inventory_returns_warranty_case_id_foreign');
            });
        }
        if (Schema::hasIndex('inventory_returns', 'inventory_returns_warranty_case_unique')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropUnique('inventory_returns_warranty_case_unique');
            });
        }
        if (Schema::hasColumn('inventory_returns', 'warranty_case_id')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropColumn('warranty_case_id');
            });
        }
        if (Schema::hasColumn('inventory_returns', 'warranty_case_snapshot')) {
            Schema::table('inventory_returns', function (Blueprint $table): void {
                $table->dropColumn('warranty_case_snapshot');
            });
        }
    }

    public function reconcileLegacyCustomerReturns(): void
    {
        if (! Schema::hasColumns('inventory_returns', ['warranty_case_id', 'warranty_case_snapshot'])
            || ! Schema::hasTable('inventory_return_items')
            || ! Schema::hasTable('warranty_case_items')
            || ! Schema::hasTable('warranty_case_events')) {
            return;
        }

        DB::table('inventory_returns')
            ->where('type', 'customer_return')
            ->where('status', 'posted')
            ->whereNull('warranty_case_id')
            ->orderBy('id')
            ->chunkById(100, function ($returns): void {
                foreach ($returns as $return) {
                    DB::transaction(function () use ($return): void {
                        $lockedReturn = DB::table('inventory_returns')
                            ->where('id', $return->id)
                            ->lockForUpdate()
                            ->first();
                        if (! $lockedReturn
                            || $lockedReturn->type !== 'customer_return'
                            || $lockedReturn->status !== 'posted'
                            || $lockedReturn->warranty_case_id !== null) {
                            return;
                        }

                        $items = DB::table('inventory_return_items')
                            ->where('inventory_return_id', $lockedReturn->id)
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get(['serial_number_id', 'quantity']);
                        if ($items->isEmpty()
                            || $items->contains(fn ($item): bool => $item->serial_number_id === null || (int) $item->quantity !== 1)) {
                            return;
                        }

                        $returnSerialIds = $items->pluck('serial_number_id')
                            ->map(fn ($id): int => (int) $id)
                            ->unique()
                            ->sort()
                            ->values();
                        if ($returnSerialIds->count() !== $items->count()) {
                            return;
                        }

                        $touchingCaseIds = DB::table('warranty_cases as warranty')
                            ->join('warranty_case_items as item', 'item.warranty_case_id', '=', 'warranty.id')
                            ->whereIn('warranty.status', self::OPEN_WARRANTY_STATUSES)
                            ->whereIn('item.serial_number_id', $returnSerialIds->all())
                            ->distinct()
                            ->orderBy('warranty.id')
                            ->lockForUpdate()
                            ->pluck('warranty.id');
                        if ($touchingCaseIds->count() !== 1) {
                            return;
                        }

                        $case = DB::table('warranty_cases')
                            ->where('id', $touchingCaseIds->first())
                            ->lockForUpdate()
                            ->first();
                        if (! $case
                            || (int) $case->sale_document_id !== (int) $lockedReturn->original_document_id) {
                            return;
                        }

                        $caseSerialIds = DB::table('warranty_case_items')
                            ->where('warranty_case_id', $case->id)
                            ->whereNotNull('serial_number_id')
                            ->orderBy('serial_number_id')
                            ->lockForUpdate()
                            ->pluck('serial_number_id')
                            ->map(fn ($id): int => (int) $id)
                            ->unique()
                            ->values();
                        if ($caseSerialIds->all() !== $returnSerialIds->all()) {
                            return;
                        }

                        $transitionedAt = now()->format('Y-m-d H:i:s');
                        $snapshot = [
                            'status' => $case->status,
                            'resolution' => $case->resolution,
                            'refund_amount' => (int) $case->refund_amount,
                            'completed_at' => $case->completed_at,
                        ];

                        DB::table('warranty_cases')->where('id', $case->id)->update([
                            'status' => 'refunded',
                            'resolution' => 'refunded',
                            'completed_at' => $transitionedAt,
                            'updated_at' => $transitionedAt,
                        ]);
                        $eventId = DB::table('warranty_case_events')->insertGetId([
                            'warranty_case_id' => $case->id,
                            'user_id' => $lockedReturn->created_by,
                            'from_status' => $case->status,
                            'to_status' => 'refunded',
                            'action' => 'customer_return_converted',
                            'note' => "Tự động hòa giải hồ sơ bảo hành với phiếu khách trả {$lockedReturn->code}.",
                            'metadata' => json_encode([
                                'inventory_return_id' => $lockedReturn->id,
                                'inventory_return_code' => $lockedReturn->code,
                                'reconciled_by_migration' => self::RECONCILIATION_MARKER,
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            'created_at' => $transitionedAt,
                            'updated_at' => $transitionedAt,
                        ]);
                        $snapshot['conversion'] = [
                            'event_id' => $eventId,
                            'case_updated_at' => $transitionedAt,
                        ];
                        $snapshot['reconciliation'] = [
                            'migration' => self::RECONCILIATION_MARKER,
                            'return_updated_at' => $transitionedAt,
                        ];

                        DB::table('inventory_returns')->where('id', $lockedReturn->id)->update([
                            'warranty_case_id' => $case->id,
                            'warranty_case_snapshot' => json_encode(
                                $snapshot,
                                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                            ),
                            'updated_at' => $transitionedAt,
                        ]);
                    }, 3);
                }
            });
    }

    private function restoreReconciledWarrantyCases(): void
    {
        if (! Schema::hasColumns('inventory_returns', ['warranty_case_id', 'warranty_case_snapshot'])
            || ! Schema::hasTable('warranty_case_events')) {
            return;
        }

        DB::transaction(function (): void {
            $linkedReturns = DB::table('inventory_returns')
                ->whereNotNull('warranty_case_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($linkedReturns as $return) {
                $snapshot = json_decode((string) $return->warranty_case_snapshot, true);
                $reconciliation = $snapshot['reconciliation'] ?? [];
                $conversion = $snapshot['conversion'] ?? [];
                if (($reconciliation['migration'] ?? null) !== self::RECONCILIATION_MARKER) {
                    throw new \RuntimeException(
                        'Không thể rollback migration liên kết bảo hành: đã có phiếu khách trả được liên kết sau migration.'
                    );
                }

                $case = DB::table('warranty_cases')
                    ->where('id', $return->warranty_case_id)
                    ->lockForUpdate()
                    ->first();
                $eventId = (int) ($conversion['event_id'] ?? 0);
                $latestEventId = (int) DB::table('warranty_case_events')
                    ->where('warranty_case_id', $return->warranty_case_id)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->value('id');
                if (! $case
                    || $return->status !== 'posted'
                    || $return->updated_at !== ($reconciliation['return_updated_at'] ?? null)
                    || $case->status !== 'refunded'
                    || $case->resolution !== 'refunded'
                    || $case->updated_at !== ($conversion['case_updated_at'] ?? null)
                    || $latestEventId !== $eventId
                    || DB::table('warranty_case_events')->where('id', $eventId)
                        ->where('action', 'customer_return_converted')->doesntExist()) {
                    throw new \RuntimeException(
                        "Không thể rollback tự động vì phiếu khách trả {$return->code} hoặc hồ sơ bảo hành liên quan đã thay đổi."
                    );
                }

                DB::table('warranty_cases')->where('id', $case->id)->update([
                    'status' => $snapshot['status'],
                    'resolution' => $snapshot['resolution'],
                    'refund_amount' => $snapshot['refund_amount'],
                    'completed_at' => $snapshot['completed_at'],
                    'updated_at' => now(),
                ]);
                DB::table('warranty_case_events')->where('id', $eventId)->delete();
                DB::table('inventory_returns')->where('id', $return->id)->update([
                    'warranty_case_id' => null,
                    'warranty_case_snapshot' => null,
                    'updated_at' => now(),
                ]);
            }
        }, 3);
    }

    private function hasForeignKey(string $table, string $name): bool
    {
        return collect(Schema::getForeignKeys($table))
            ->contains(fn (array $foreign): bool => ($foreign['name'] ?? null) === $name);
    }
};
