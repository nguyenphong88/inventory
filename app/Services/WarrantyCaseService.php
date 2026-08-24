<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\WarrantyCase;
use App\Models\WarrantyCaseItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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

    public function assignees(): EloquentCollection
    {
        return User::query()
            ->where('active', true)
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user): bool => $this->isEligibleAssignee($user))
            ->values();
    }

    public function expectedReturnDate(?string $receivedDate, ?int $days): ?string
    {
        if (! $receivedDate || ! $days) {
            return null;
        }

        return Carbon::parse($receivedDate)->startOfDay()->addDays($days)->toDateString();
    }

    public function serialInfo(string $serialText, ?int $categoryId = null, ?int $productId = null): array
    {
        $serialText = trim($serialText);
        $key = mb_strtolower($serialText);
        $query = SerialNumber::query()
            ->with(['product.category.parent', 'saleItem.warranty', 'saleItem.document.partner', 'customerAsset'])
            ->where(function ($query) use ($key): void {
                $query->whereRaw('LOWER(serial) = ?', [$key])
                    ->orWhereRaw('LOWER(manufacturer_serial) = ?', [$key]);
            });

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

        if ($serial->ownership === 'customer_asset') {
            if (! $categoryMatches || ! $productMatches) {
                return ['found' => false, 'exists' => true, 'serial' => $serial->serial,
                    'product_id' => $serial->product_id, 'product' => $serial->product->name];
            }
            return [
                'found' => true, 'customer_asset' => true, 'eligible' => false,
                'serial_id' => $serial->id, 'serial' => $serial->serial,
                'manufacturer_serial' => $serial->manufacturer_serial,
                'product_id' => $serial->product_id, 'product' => $serial->product->name,
                'category_id' => $serial->product->product_category_id,
                'category' => $serial->product->category?->display_name,
                'customer_id' => $serial->customerAsset?->customer_id,
                'customer' => $serial->customerAsset?->customer_name_snapshot,
                'phone' => $serial->customerAsset?->customer_phone_snapshot,
                'warranty' => 'Tài sản khách hàng', 'expires_at' => null,
            ];
        }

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
            ->where(function ($query) use ($serial): void {
                $query->where('serial_number_id', $serial->id)
                    ->orWhereHas('items', fn ($items) => $items->where('serial_number_id', $serial->id));
            })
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
            $this->assertEligibleAssignee($data['assigned_to'] ?? null);
            $legacyInput = ! isset($data['items']);
            $submittedItems = $data['items'] ?? [[
                'serial_text' => $data['serial_text'] ?? '',
                'product_category_id' => $data['product_category_id'] ?? null,
                'product_id' => $data['product_id'] ?? null,
                'eligibility' => $data['eligibility'] ?? null,
                'symptoms' => $data['symptoms'] ?? null,
                'physical_condition' => $data['physical_condition'] ?? null,
                'accessories' => $data['accessories'] ?? null,
            ]];
            $normalizedSerials = collect($submittedItems)
                ->map(fn ($item) => mb_strtolower(trim((string) ($item['serial_text'] ?? ''))))
                ->filter();
            if ($normalizedSerials->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['items' => __('ui.warranty_case_service.duplicate_serial_in_case')]);
            }

            $serialTexts = collect($submittedItems)
                ->pluck('serial_text')
                ->map(fn ($serial) => trim((string) $serial))
                ->filter()
                ->unique()
                ->sort()
                ->values();
            $reservationToken = null;
            SerialNumber::query()
                ->whereIn('serial', $serialTexts)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $productIds = collect($submittedItems)
                ->pluck('product_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values();
            $selectedProducts = Product::query()
                ->whereKey($productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $resolvedItems = [];
            foreach (array_values($submittedItems) as $index => $item) {
                $field = $legacyInput ? '' : "items.$index.";
                $item['serial_text'] = trim((string) ($item['serial_text'] ?? ''));
                $info = $this->serialInfo($item['serial_text'], (int) $item['product_category_id'], isset($item['product_id']) ? (int) $item['product_id'] : null);
                $selectedProduct = ! empty($item['product_id']) ? $selectedProducts->get((int) $item['product_id']) : null;
                if ($info['ambiguous'] ?? false) throw ValidationException::withMessages([$field.'serial_text' => __('ui.warranty_case_service.serial_not_unique')]);
                if (($info['exists'] ?? false) && ! ($info['found'] ?? false)) throw ValidationException::withMessages([$field.'serial_text' => __('ui.warranty_case_service.known_serial_mismatch')]);
                if (! empty($item['product_id']) && (! $selectedProduct || ! ProductCategory::descendantIds((int) $item['product_category_id'])->contains((int) $selectedProduct->product_category_id))) {
                    throw ValidationException::withMessages([$field.'product_id' => __('ui.warranty_case_service.product_not_in_category')]);
                }
                if (! ($info['found'] ?? false) && empty($item['product_id'])) throw ValidationException::withMessages([$field.'product_id' => __('ui.warranty_case_service.product_required_for_external_serial')]);
                if (! ($info['found'] ?? false)) {
                    $identity = app(CustomerAssetService::class)->resolveForIntake([
                        'identifier' => $item['serial_text'], 'product_id' => $selectedProduct->id,
                        'customer_id' => $data['customer_id'] ?? null, 'customer_name' => $data['customer_name'],
                        'customer_phone' => $data['customer_phone'], 'product_description' => $selectedProduct->name,
                        'received_at' => $data['received_date'],
                    ], ! empty($data['_serial_reservation_token']) ? 'warranty-intake:'.$data['_serial_reservation_token'].':item:'.$index : null);
                    $info = [
                        'found' => true, 'customer_asset' => true, 'eligible' => false,
                        'serial_id' => $identity->id, 'serial' => $identity->serial,
                        'manufacturer_serial' => $identity->manufacturer_serial,
                        'product_id' => $identity->product_id, 'category_id' => $selectedProduct->product_category_id,
                    ];
                    $item['eligibility'] = 'not_sold_here';
                }
                if ($data['service_type'] === 'warranty' && ! ($info['found'] ?? false)) throw ValidationException::withMessages([$field.'serial_text' => __('ui.warranty_case_service.warranty_serial_not_found')]);
                if ($data['service_type'] === 'warranty' && ! ($info['eligible'] ?? false) && ($item['eligibility'] ?? '') === 'eligible') throw ValidationException::withMessages([$field.'eligibility' => __('ui.warranty_case_service.expired_not_eligible')]);
                if (! ($info['customer_asset'] ?? false) && $item['serial_text'] !== '') {
                    $reservationToken = app(SerialReservationService::class)->claimForCommit(
                        [$item['serial_text']], 'warranty', $userId,
                        $reservationToken ?? ($data['_serial_reservation_token'] ?? null),
                    );
                }
                if (! empty($info['serial_id'])) {
                    if ($this->postedCustomerReturnForSerial((int) $info['serial_id'])) {
                        throw ValidationException::withMessages([
                            $field.'serial_text' => 'Serial đã được nhập lại bằng phiếu khách trả, không thể tiếp nhận bảo hành.',
                        ]);
                    }
                    WarrantyCaseItem::query()
                        ->where('serial_number_id', $info['serial_id'])
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();
                    $openCase = WarrantyCase::query()->whereIn('status', self::OPEN_STATUSES)->where(function ($query) use ($info): void {
                        $query->where('serial_number_id', $info['serial_id'])->orWhereHas('items', fn ($items) => $items->where('serial_number_id', $info['serial_id']));
                    })->orderBy('id')->lockForUpdate()->value('code');
                    if ($openCase) throw ValidationException::withMessages([$field.'serial_text' => __('ui.warranty_case_service.open_case_exists', ['code' => $openCase])]);
                } else {
                    WarrantyCaseItem::query()
                        ->where('serial_text', trim($item['serial_text']))
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();
                    $openCase = WarrantyCase::query()->whereIn('status', self::OPEN_STATUSES)->where(function ($query) use ($item): void {
                        $query->where('serial_text', trim($item['serial_text']))
                            ->orWhereHas('items', fn ($items) => $items->where('serial_text', trim($item['serial_text'])));
                    })->orderBy('id')->lockForUpdate()->value('code');
                    if ($openCase) throw ValidationException::withMessages([$field.'serial_text' => __('ui.warranty_case_service.open_case_exists', ['code' => $openCase])]);
                }
                $info['product_id'] ??= $selectedProduct?->id;
                $info['category_id'] ??= $selectedProduct?->product_category_id;
                if ($info['customer_asset'] ?? false) $item['serial_text'] = $info['serial'];
                $resolvedItems[] = [$item, $info];
            }

            if (empty($data['customer_name']) || empty($data['customer_phone'])) {
                throw ValidationException::withMessages([
                    'customer_name' => __('ui.warranty_case_service.customer_required'),
                ]);
            }

            $data['expected_return_date'] = $this->expectedReturnDate(
                $data['received_date'],
                isset($data['expected_return_days']) ? (int) $data['expected_return_days'] : null,
            );

            unset($data['items'], $data['product_category_id'], $data['_serial_reservation_token']);
            [$firstItem, $firstInfo] = $resolvedItems[0];

            $case = WarrantyCase::query()->create([
                ...$data,
                'code' => $this->nextCode($data['service_type']),
                'serial_number_id' => $firstInfo['serial_id'] ?? null,
                'product_id' => $firstInfo['product_id'] ?? $firstItem['product_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'original_customer_id' => $firstInfo['customer_id'] ?? null,
                'sale_document_id' => $firstInfo['sale_document_id'] ?? null,
                'serial_text' => $firstItem['serial_text'],
                'eligibility' => $firstItem['eligibility'],
                'customer_name' => $data['customer_name'] ?: ($firstInfo['customer'] ?? ''),
                'customer_phone' => $data['customer_phone'] ?: ($firstInfo['phone'] ?? ''),
                'warranty_expires_at' => isset($firstInfo['expires_at'])
                    ? Carbon::createFromFormat('d/m/Y', $firstInfo['expires_at'])->toDateString()
                    : null,
                'expected_return_days' => $data['expected_return_days'] ?? null,
                'created_by' => $userId,
                'status' => 'received',
            ]);

            foreach ($resolvedItems as $position => [$item, $info]) {
                $serial = ! empty($info['serial_id']) ? SerialNumber::query()->find($info['serial_id']) : null;
                $caseItem = $case->items()->create([
                    'position' => $position + 1,
                    'serial_number_id' => $info['serial_id'] ?? null,
                    'product_id' => $info['product_id'] ?? $item['product_id'],
                    'product_category_id' => $info['category_id'] ?? $item['product_category_id'],
                    'original_customer_id' => $info['customer_id'] ?? null,
                    'sale_document_id' => $info['sale_document_id'] ?? null,
                    'serial_text' => trim($item['serial_text']),
                    'eligibility' => $item['eligibility'],
                    'warranty_name' => $info['warranty'] ?? null,
                    'sold_at' => $serial?->sold_at?->toDateString(),
                    'warranty_expires_at' => isset($info['expires_at']) ? Carbon::createFromFormat('d/m/Y', $info['expires_at'])->toDateString() : null,
                    'manufacturer_warranty_provider' => $info['manufacturer_provider'] ?? null,
                    'manufacturer_warranty_until' => $serial?->manufacturer_warranty_until?->toDateString(),
                    'symptoms' => $item['symptoms'] ?? null,
                    'physical_condition' => $item['physical_condition'] ?? null,
                    'accessories' => $item['accessories'] ?? null,
                ]);
                if (($info['customer_asset'] ?? false) && $serial) {
                    app(CustomerAssetService::class)->linkFirstCase($serial, $case, [
                        'customer_id' => $data['customer_id'] ?? null,
                        'customer_name' => $data['customer_name'],
                        'customer_phone' => $data['customer_phone'],
                        'product_description' => $caseItem->product?->name ?? $serial->product?->name,
                    ]);
                }
            }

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

            if ($reservationToken) app(SerialReservationService::class)->release($serialTexts->all(), $userId, $reservationToken);

            return $case->load('items');
        }, 3);
    }

    public function transition(WarrantyCase $case, array $data, int $userId): WarrantyCase
    {
        return DB::transaction(function () use ($case, $data, $userId): WarrantyCase {
            $case = WarrantyCase::query()->lockForUpdate()->findOrFail($case->id);
            $to = $data['status'];

            if (array_key_exists('assigned_to', $data) && $data['assigned_to'] !== null && $data['assigned_to'] !== '') {
                $this->assertEligibleAssignee((int) $data['assigned_to']);
            } else {
                unset($data['assigned_to']);
            }

            if ($case->expected_return_days) {
                $data['expected_return_date'] = $this->expectedReturnDate(
                    $case->received_date?->toDateString(),
                    $case->expected_return_days,
                );
            } else {
                unset($data['expected_return_date']);
            }

            $returnedCode = $this->postedCustomerReturnForCase($case);
            if ($returnedCode) {
                throw ValidationException::withMessages([
                    'status' => "Serial của hồ sơ đã được nhập lại bằng phiếu khách trả {$returnedCode}; không thể tiếp tục xử lý bảo hành.",
                ]);
            }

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
                $replacements = $data['item_replacements'] ?? [];
                foreach ($case->items()->with('serialNumber')->get() as $item) {
                    $replacementId = $replacements[$item->id] ?? null;
                    $itemResolution = $data['item_updates'][$item->id]['resolution'] ?? 'replaced';
                    if ($itemResolution === 'replaced' && ! $replacementId) {
                        throw ValidationException::withMessages(["item_replacements.$item->id" => __('ui.warranty_case_service.replacement_serial_required')]);
                    }
                    if ($replacementId) $this->reserveReplacementSerial($case, ['replacement_serial_id' => $replacementId], $userId, $item);
                }
                if ($case->items()->count() <= 1 && empty($replacements)) $this->reserveReplacementSerial($case, $data, $userId);
            }

            foreach (($data['item_updates'] ?? []) as $itemId => $itemUpdate) {
                $case->items()->whereKey($itemId)->update(collect($itemUpdate)->only(['diagnosis','resolution','resolution_note'])->all());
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

    private function assertEligibleAssignee(mixed $assigneeId): void
    {
        if ($assigneeId === null || $assigneeId === '') {
            return;
        }

        $assignee = User::query()->with('permissions')->find($assigneeId);
        if (! $assignee || ! $assignee->active || ! $this->isEligibleAssignee($assignee)) {
            throw ValidationException::withMessages([
                'assigned_to' => __('ui.warranty_case_service.assignee_not_eligible'),
            ]);
        }
    }

    private function isEligibleAssignee(User $user): bool
    {
        return $user->isAdmin()
            || $user->permissionRole() === 'warranty'
            || $user->canDo('warranty_cases', 'edit');
    }

    private function reserveReplacementSerial(WarrantyCase $case, array $data, int $userId, $item = null): void
    {
        if (empty($data['replacement_serial_id'])) {
            throw ValidationException::withMessages([
                'replacement_serial_id' => __('ui.warranty_case_service.replacement_serial_required'),
            ]);
        }

        $replacement = SerialNumber::query()->lockForUpdate()->findOrFail($data['replacement_serial_id']);
        $productId = $item?->product_id ?? $case->product_id;
        if ($replacement->product_id !== $productId || $replacement->status !== 'available') {
            throw ValidationException::withMessages([
                'replacement_serial_id' => __('ui.warranty_case_service.replacement_serial_invalid'),
            ]);
        }

        $replacement->update([
            'status' => 'sold',
            'sale_document_item_id' => $item?->serialNumber?->sale_document_item_id ?? $case->serialNumber?->sale_document_item_id,
            'sold_at' => now(),
        ]);

        StockMovement::query()->create([
            'product_id' => $productId,
            'warehouse_id' => $replacement->warehouse_id,
            'user_id' => $userId,
            'type' => 'adjustment',
            'quantity_delta' => -1,
            'unit_cost' => 0,
            'reference' => __('ui.warranty_case_service.replacement_stock_reference', ['code' => $case->code]),
        ]);
        if ($item) {
            $item->update(['replacement_serial_id' => $replacement->id]);
            if ((int) $item->position === 1) $case->update(['replacement_serial_id' => $replacement->id]);
        }
    }

    private function postedCustomerReturnForCase(WarrantyCase $case): ?string
    {
        $serialIds = $case->items()
            ->whereNotNull('serial_number_id')
            ->pluck('serial_number_id')
            ->push($case->serial_number_id)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique();

        foreach ($serialIds as $serialId) {
            if ($code = $this->postedCustomerReturnForSerial($serialId)) {
                return $code;
            }
        }

        return null;
    }

    private function postedCustomerReturnForSerial(int $serialId): ?string
    {
        return DB::table('inventory_returns as returns')
            ->join('inventory_return_items as items', 'items.inventory_return_id', '=', 'returns.id')
            ->where('returns.type', 'customer_return')
            ->where('returns.status', 'posted')
            ->where('items.serial_number_id', $serialId)
            ->value('returns.code');
    }

    private function nextCode(string $serviceType): string
    {
        $prefix = $serviceType === 'repair_service' ? 'SC' : 'YCBH';
        $next = WarrantyCase::query()->whereDate('created_at', today())->count() + 1;

        return $prefix . '-' . now()->format('Ymd') . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
