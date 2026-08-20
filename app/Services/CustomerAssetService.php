<?php

namespace App\Services;

use App\Models\CustomerAsset;
use App\Models\SerialNumber;
use App\Models\WarrantyCase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerAssetService
{
    public function __construct(private readonly SerialIdentityService $identities) {}

    public function resolveForIntake(array $data, ?string $idempotencyKey = null): SerialNumber
    {
        $identifier = trim((string) ($data['identifier'] ?? ''));
        $serial = $identifier !== '' ? $this->identities->findByIdentifier($identifier) : null;
        if ($serial) {
            if ($serial->ownership !== 'customer_asset') {
                throw ValidationException::withMessages(['serial_text' => 'Serial đã thuộc hàng hóa của cửa hàng.']);
            }
            $this->assertMatches($serial, $data);
            return $serial;
        }

        $key = trim((string) $idempotencyKey);
        if ($key === '') $key = 'warranty-intake:'.Str::uuid();
        $serial = $this->identities->createInternalCustomerAsset([
            'product_id' => $data['product_id'],
            'manufacturer_serial' => $identifier !== '' ? $identifier : null,
            'received_at' => $data['received_at'] ?? now(),
            'condition' => $data['condition'] ?? 'used',
            'notes' => 'Tài sản khách hàng tiếp nhận bảo hành/sửa chữa.',
        ], $key);
        $this->ensureRecord($serial, $data);

        return $serial;
    }

    public function linkFirstCase(SerialNumber $serial, WarrantyCase $case, array $data): CustomerAsset
    {
        $asset = $this->ensureRecord($serial, $data);
        if (! $asset->first_warranty_case_id) {
            $asset->first_warranty_case_id = $case->id;
            $asset->save();
        }
        return $asset;
    }

    private function ensureRecord(SerialNumber $serial, array $data): CustomerAsset
    {
        return CustomerAsset::query()->firstOrCreate(
            ['serial_number_id' => $serial->id],
            ['customer_id' => $data['customer_id'] ?? null,
                'customer_name_snapshot' => $data['customer_name'],
                'customer_phone_snapshot' => $data['customer_phone'] ?? null,
                'product_description' => $data['product_description'] ?? $serial->product?->name]
        );
    }

    private function assertMatches(SerialNumber $serial, array $data): void
    {
        if ((int) $serial->product_id !== (int) $data['product_id']) {
            throw ValidationException::withMessages(['product_id' => 'Serial tài sản khách hàng không thuộc sản phẩm đã chọn.']);
        }
        $asset = $serial->customerAsset;
        if (! $asset) return;
        if ($asset->customer_id && ! empty($data['customer_id']) && (int) $asset->customer_id !== (int) $data['customer_id']) {
            throw ValidationException::withMessages(['customer_id' => 'Serial tài sản đang thuộc khách hàng khác.']);
        }
        $oldPhone = preg_replace('/\D+/', '', (string) $asset->customer_phone_snapshot);
        $newPhone = preg_replace('/\D+/', '', (string) ($data['customer_phone'] ?? ''));
        if ($oldPhone !== '' && $newPhone !== '' && $oldPhone !== $newPhone) {
            throw ValidationException::withMessages(['customer_phone' => 'Số điện thoại không khớp chủ tài sản đã lưu.']);
        }
    }
}
