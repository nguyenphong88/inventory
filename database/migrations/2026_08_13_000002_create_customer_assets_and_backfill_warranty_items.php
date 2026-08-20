<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('customer_assets')) {
            Schema::create('customer_assets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('serial_number_id')->unique()->constrained('serial_numbers')->restrictOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained('partners')->nullOnDelete();
                $table->string('customer_name_snapshot');
                $table->string('customer_phone_snapshot', 30)->nullable();
                $table->string('product_description')->nullable();
                $table->foreignId('first_warranty_case_id')->nullable()->constrained('warranty_cases')->nullOnDelete();
                $table->boolean('needs_review')->default(false);
                $table->text('review_note')->nullable();
                $table->timestamps();
                $table->index(['customer_id', 'customer_phone_snapshot']);
            });
        }

        if (! Schema::hasTable('warranty_case_items') || ! Schema::hasColumn('serial_numbers', 'identity_idempotency_key')) return;

        DB::table('warranty_case_items')->whereNull('serial_number_id')->orderBy('id')->chunkById(100, function ($items): void {
            foreach ($items as $item) {
                $case = DB::table('warranty_cases')->where('id', $item->warranty_case_id)->first();
                if (! $case) continue;
                $identityKey = 'warranty-backfill:item:'.$item->id;
                $serialId = DB::table('serial_numbers')->where('identity_idempotency_key', $identityKey)->value('id');
                $alias = trim((string) $item->serial_text);
                $review = false;
                $reviewNote = null;

                if (! $serialId && $alias !== '') {
                    $match = DB::table('serial_numbers')
                        ->where(function ($query) use ($alias): void {
                            $key = mb_strtolower($alias);
                            $query->whereRaw('LOWER(serial) = ?', [$key])->orWhereRaw('LOWER(manufacturer_serial) = ?', [$key]);
                        })->first();
                    if ($match && $match->ownership === 'customer_asset' && (int) $match->product_id === (int) $item->product_id) {
                        $serialId = $match->id;
                    } elseif ($match) {
                        $review = true;
                        $reviewNote = 'Serial cũ trùng với định danh đã tồn tại; chưa gắn làm alias.';
                        $alias = '';
                    }
                }

                if (! $serialId) {
                    $canonical = 'INT-WCI-'.$item->id;
                    $suffix = 1;
                    while (DB::table('serial_numbers')->whereRaw('LOWER(serial) = ?', [mb_strtolower($canonical)])->exists()) {
                        $canonical = 'INT-WCI-'.$item->id.'-'.(++$suffix);
                    }
                    $now = now();
                    $serialId = DB::table('serial_numbers')->insertGetId([
                        'product_id' => $item->product_id, 'warehouse_id' => null, 'inventory_zone_id' => null,
                        'serial' => $canonical, 'serial_origin' => 'internal_generated', 'ownership' => 'customer_asset',
                        'manufacturer_serial' => $alias !== '' ? $alias : null, 'identity_idempotency_key' => $identityKey,
                        'condition' => 'used', 'status' => 'service', 'disposition' => null,
                        'received_at' => $case->created_at ?? $now, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                DB::table('customer_assets')->updateOrInsert(
                    ['serial_number_id' => $serialId],
                    ['customer_id' => $case->customer_id, 'customer_name_snapshot' => $case->customer_name,
                        'customer_phone_snapshot' => $case->customer_phone, 'product_description' => null,
                        'first_warranty_case_id' => $case->id, 'needs_review' => $review,
                        'review_note' => $reviewNote, 'updated_at' => now(), 'created_at' => now()]
                );
                DB::table('warranty_case_items')->where('id', $item->id)->update(['serial_number_id' => $serialId]);
                $firstPosition = DB::table('warranty_case_items')->where('warranty_case_id', $case->id)->min('position');
                if ((int) $firstPosition === (int) $item->position) {
                    DB::table('warranty_cases')->where('id', $case->id)->whereNull('serial_number_id')->update(['serial_number_id' => $serialId]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_assets');
    }
};
