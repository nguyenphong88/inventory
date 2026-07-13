<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\WarrantyCase;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarrantyCaseService
{
    public const OPEN_STATUSES = [
        'received',
        'inspecting',
        'sent_provider',
        'provider_rejected',
        'repairing',
        'awaiting_replacement',
        'ready_return',
    ];

    public const WARRANTY_TRANSITIONS = [
        'received' => ['inspecting', 'rejected'],
        'inspecting' => ['sent_provider', 'repairing', 'awaiting_replacement', 'ready_return', 'rejected'],
        'sent_provider' => ['provider_rejected', 'repairing', 'awaiting_replacement', 'ready_return'],
        'provider_rejected' => ['repairing', 'ready_return', 'rejected'],
        'repairing' => ['ready_return', 'awaiting_replacement', 'rejected'],
        'awaiting_replacement' => ['ready_return', 'rejected'],
        'ready_return' => ['returned', 'refunded'],
    ];

    public const REPAIR_TRANSITIONS = [
        'received' => ['inspecting', 'rejected'],
        'inspecting' => ['repairing', 'ready_return', 'rejected'],
        'repairing' => ['ready_return', 'rejected'],
        'ready_return' => ['returned'],
    ];

    public function transitionsFor(WarrantyCase $case): array
    {
        $map = $case->service_type === 'warranty'
            ? self::WARRANTY_TRANSITIONS
            : self::REPAIR_TRANSITIONS;

        return $map[$case->status] ?? [];
    }

    public function serialInfo(string $serialText, ?int $categoryId = null, ?int $productId = null): array
    {
        $serialText = trim($serialText);
        $query = SerialNumber::query()
            ->with(['product.category.parent', 'saleItem.warranty', 'saleItem.document.partner'])
            ->where('serial', $serialText);

        $matches = $query->get();
        if ($matches->count() > 1) {
            return [
                'found' => false,
                'ambiguous' => true,
                'serial' => $serialText,
                'products' => $matches
                    ->map(fn ($item) => ['id' => $item->product_id, 'name' => $item->product->name])
                    ->values(),
            ];
        }

        $serial = $matches->first();
        if (! $serial) {
            return ['found' => false, 'serial' => $serialText];
        }

        $categoryMatches = ! $categoryId
            || ProductCategory::descendantIds($categoryId)->contains((int) $serial->product->product_category_id);
        $productMatches = ! $productId || (int) $serial->product_id === $productId;

        if (! $categoryMatches || ! $productMatches || ! $serial->saleItem?->document || $serial->status !== 'sold') {
            return [
                'found' => false,
                'exists' => true,
                'serial' => $serialText,
                'product_id' => $serial->product_id,
                'product' => $serial->product->name,
            ];
        }

        $months = (int) ($serial->saleItem->warranty?->months ?? 0);
        $expires = $months > 0 && $serial->sold_at
            ? $serial->sold_at->copy()->addMonths($months)
            : null;
        $open = WarrantyCase::query()
            ->where('serial_number_id', $serial->id)
            ->whereIn('status', self::OPEN_STATUSES)
            ->first();

        return [
            'found' => true,
            'serial_id' => $serial->id,
            'serial' => $serial->serial,
            'product_id' => $serial->product_id,
            'product' => $serial->product->name,
            'category_id' => $serial->product->product_category_id,
            'category' => $serial->product->category?->display_name,
            'customer_id' => $serial->saleItem->document->partner_id,
            'customer' => $serial->saleItem->document->partner?->name,
            'phone' => $serial->saleItem->document->partner?->phone,
            'sale_document_id' => $serial->saleItem->document->id,
            'sale_code' => $serial->saleItem->document->code,
            'sold_at' => $serial->sold_at?->format('d/m/Y'),
            'warranty' => $serial->saleItem->warranty?->name ?: __('ui.warranty_case_service.no_store_warranty'),
            'expires_at' => $expires?->format('d/m/Y'),
            'eligible' => (bool) ($expires && $expires->isFuture()),
            'manufacturer_provider' => $serial->manufacturer_warranty_provider,
            'manufacturer_until' => $serial->manufacturer_warranty_until?->format('d/m/Y'),
            'open_case' => $open?->code,
        ];
    }

    public function create(array $data, int $userId): WarrantyCase
    {
        return DB::transaction(function () use ($data, $userId): WarrantyCase {
            // Serialize warranty intake against sale edits before deriving customer,
            // sale document, warranty eligibility, or stock history from this serial.
            SerialNumber::query()
                ->where('serial', trim((string) $data['serial_text']))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $info = $this->serialInfo(
                $data['serial_text'],
                $data['product_category_id'] ?? null,
                $data['product_id'] ?? null
            );

            if ($info['ambiguous'] ?? false) {
                throw ValidationException::withMessages([
                    'serial_text' => __('ui.warranty_case_service.serial_not_unique'),
                ]);
            }

            if (($info['exists'] ?? false) && ! ($info['found'] ?? false)) {
                throw ValidationException::withMessages([
                    'serial_text' => __('ui.warranty_case_service.known_serial_mismatch'),
                ]);
            }

            if (! empty($data['product_id'])
                && ! empty($data['product_category_id'])
                && Product::query()
                    ->whereKey($data['product_id'])
                    ->whereIn('product_category_id', ProductCategory::descendantIds((int) $data['product_category_id']))
                    ->doesntExist()) {
                throw ValidationException::withMessages([
                    'product_id' => __('ui.warranty_case_service.product_not_in_category'),
                ]);
            }

            if (! ($info['found'] ?? false) && empty($data['product_id'])) {
                throw ValidationException::withMessages([
                    'product_id' => __('ui.warranty_case_service.product_required_for_external_serial'),
                ]);
            }

            if (empty($data['customer_name']) || empty($data['customer_phone'])) {
                throw ValidationException::withMessages([
                    'customer_name' => __('ui.warranty_case_service.customer_required'),
                ]);
            }

            if ($data['service_type'] === 'warranty' && ! ($info['found'] ?? false)) {
                throw ValidationException::withMessages([
                    'serial_text' => __('ui.warranty_case_service.warranty_serial_not_found'),
                ]);
            }

            $openCase = ! empty($info['serial_id'])
                ? WarrantyCase::query()
                    ->where('serial_number_id', $info['serial_id'])
                    ->whereIn('status', self::OPEN_STATUSES)
                    ->lockForUpdate()
                    ->value('code')
                : null;

            if ($openCase) {
                throw ValidationException::withMessages([
                    'serial_text' => __('ui.warranty_case_service.open_case_exists', [
                        'code' => $openCase,
                    ]),
                ]);
            }

            if ($data['service_type'] === 'warranty'
                && ! ($info['eligible'] ?? false)
                && ($data['eligibility'] ?? '') === 'eligible') {
                throw ValidationException::withMessages([
                    'eligibility' => __('ui.warranty_case_service.expired_not_eligible'),
                ]);
            }

            if (! empty($data['expected_return_days'])) {
                $data['expected_return_date'] = Carbon::parse($data['received_date'])
                    ->addDays((int) $data['expected_return_days'])
                    ->toDateString();
            }

            unset($data['product_category_id']);

            $case = WarrantyCase::query()->create([
                ...$data,
                'code' => $this->nextCode($data['service_type']),
                'serial_number_id' => $info['serial_id'] ?? null,
                'product_id' => $info['product_id'] ?? $data['product_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'original_customer_id' => $info['customer_id'] ?? null,
                'sale_document_id' => $info['sale_document_id'] ?? null,
                'customer_name' => $data['customer_name'] ?: ($info['customer'] ?? ''),
                'customer_phone' => $data['customer_phone'] ?: ($info['phone'] ?? ''),
                'warranty_expires_at' => isset($info['expires_at'])
                    ? Carbon::createFromFormat('d/m/Y', $info['expires_at'])->toDateString()
                    : null,
                'expected_return_days' => $data['expected_return_days'] ?? null,
                'created_by' => $userId,
                'status' => 'received',
            ]);

            $case->events()->create([
                'user_id' => $userId,
                'to_status' => 'received',
                'action' => 'intake',
                'note' => __('ui.warranty_case_service.intake_note', [
                    'type' => $case->service_type === 'warranty'
                        ? __('ui.warranty_case_service.type_warranty')
                        : __('ui.warranty_case_service.type_repair_service'),
                ]),
            ]);

            ActivityLogger::record('warranty_case.created', $case, null, $case->toArray());

            return $case;
        }, 3);
    }

    public function transition(WarrantyCase $case, array $data, int $userId): WarrantyCase
    {
        return DB::transaction(function () use ($case, $data, $userId): WarrantyCase {
            $case = WarrantyCase::query()->lockForUpdate()->findOrFail($case->id);
            $to = $data['status'];

            if (! in_array($to, $this->transitionsFor($case), true)) {
                throw ValidationException::withMessages([
                    'status' => __('ui.warranty_case_service.invalid_transition'),
                ]);
            }

            if ($to === 'sent_provider' && empty($data['external_partner_id'])) {
                throw ValidationException::withMessages([
                    'external_partner_id' => __('ui.warranty_case_service.provider_required'),
                ]);
            }

            if ($case->status === 'sent_provider' && empty($data['provider_outcome'])) {
                throw ValidationException::withMessages([
                    'provider_outcome' => __('ui.warranty_case_service.provider_outcome_required'),
                ]);
            }

            if (($data['provider_outcome'] ?? null) === 'refunded'
                && (int) ($data['provider_compensation_amount'] ?? 0) <= 0) {
                throw ValidationException::withMessages([
                    'provider_compensation_amount' => __('ui.warranty_case_service.provider_refund_required'),
                ]);
            }

            if (in_array($to, ['rejected', 'provider_rejected'], true) && empty($data['denial_reason'])) {
                throw ValidationException::withMessages([
                    'denial_reason' => __('ui.warranty_case_service.denial_reason_required'),
                ]);
            }

            if ($to === 'ready_return' && empty($data['resolution'])) {
                throw ValidationException::withMessages([
                    'resolution' => __('ui.warranty_case_service.resolution_required'),
                ]);
            }

            if ($to === 'ready_return'
                && ($data['resolution'] ?? null) === 'refunded'
                && (int) ($data['refund_amount'] ?? 0) <= 0) {
                throw ValidationException::withMessages([
                    'refund_amount' => __('ui.warranty_case_service.refund_required'),
                ]);
            }

            if ($to === 'ready_return' && ($data['resolution'] ?? null) === 'replaced') {
                $this->reserveReplacementSerial($case, $data, $userId);
            }

            $before = $case->toArray();
            $from = $case->status;
            $case->fill(collect($data)->only([
                'status',
                'assigned_to',
                'external_partner_id',
                'provider_outcome',
                'provider_compensation_amount',
                'provider_note',
                'diagnosis',
                'denial_reason',
                'resolution',
                'resolution_note',
                'expected_return_date',
                'service_estimate',
                'service_cost',
                'refund_amount',
                'replacement_serial_id',
            ])->all());

            if (in_array($to, ['returned', 'refunded', 'rejected'], true)) {
                $case->completed_at = now();
            }

            $case->save();
            $case->events()->create([
                'user_id' => $userId,
                'from_status' => $from,
                'to_status' => $to,
                'action' => $data['action'] ?? 'status_updated',
                'note' => $data['note'] ?? null,
                'metadata' => collect($data)->except(['status', 'note'])->all(),
            ]);

            ActivityLogger::record('warranty_case.updated', $case, $before, $case->toArray());

            return $case;
        });
    }

    private function reserveReplacementSerial(WarrantyCase $case, array $data, int $userId): void
    {
        if (empty($data['replacement_serial_id'])) {
            throw ValidationException::withMessages([
                'replacement_serial_id' => __('ui.warranty_case_service.replacement_serial_required'),
            ]);
        }

        $replacement = SerialNumber::query()->lockForUpdate()->findOrFail($data['replacement_serial_id']);
        if ($replacement->product_id !== $case->product_id || $replacement->status !== 'available') {
            throw ValidationException::withMessages([
                'replacement_serial_id' => __('ui.warranty_case_service.replacement_serial_invalid'),
            ]);
        }

        $replacement->update([
            'status' => 'sold',
            'sale_document_item_id' => $case->serialNumber?->sale_document_item_id,
            'sold_at' => now(),
        ]);

        StockMovement::query()->create([
            'product_id' => $case->product_id,
            'warehouse_id' => $replacement->warehouse_id,
            'user_id' => $userId,
            'type' => 'adjustment',
            'quantity_delta' => -1,
            'unit_cost' => 0,
            'reference' => __('ui.warranty_case_service.replacement_stock_reference', ['code' => $case->code]),
        ]);
    }

    private function nextCode(string $serviceType): string
    {
        $prefix = $serviceType === 'repair_service' ? 'SC' : 'YCBH';
        $next = WarrantyCase::query()->whereDate('created_at', today())->count() + 1;

        return $prefix . '-' . now()->format('Ymd') . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
