<?php

namespace App\Services;

use App\Models\SerialNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SerialIdentityService
{
    public function findByIdentifier(string $identifier): ?SerialNumber
    {
        $key = mb_strtolower(trim($identifier));
        if ($key === '') return null;

        return SerialNumber::query()
            ->where(function ($query) use ($key): void {
                $query->whereRaw('LOWER(serial) = ?', [$key])
                    ->orWhereRaw('LOWER(manufacturer_serial) = ?', [$key]);
            })
            ->first();
    }

    public function createInternalCustomerAsset(array $data, string $idempotencyKey): SerialNumber
    {
        return DB::transaction(function () use ($data, $idempotencyKey): SerialNumber {
            $key = trim($idempotencyKey);
            if ($key === '') {
                throw ValidationException::withMessages(['serial' => 'Thiếu khóa chống tạo trùng serial nội bộ.']);
            }

            $existing = SerialNumber::query()
                ->where('identity_idempotency_key', $key)
                ->lockForUpdate()
                ->first();
            if ($existing) {
                if ($existing->ownership !== 'customer_asset' || $existing->serial_origin !== 'internal_generated') {
                    throw ValidationException::withMessages(['serial' => 'Khóa chống tạo trùng đã thuộc một serial khác loại.']);
                }

                return $existing;
            }

            $manufacturerSerial = trim((string) ($data['manufacturer_serial'] ?? '')) ?: null;
            if ($manufacturerSerial && $this->identifierExists($manufacturerSerial)) {
                throw ValidationException::withMessages(['manufacturer_serial' => 'Serial hãng đã tồn tại trong hệ thống.']);
            }

            do {
                $managementSerial = 'INT-'.now()->format('Ymd').'-'.Str::upper(Str::random(12));
            } while (SerialNumber::query()->where('serial', $managementSerial)->exists());

            return SerialNumber::query()->create([
                'product_id' => (int) $data['product_id'],
                'warehouse_id' => isset($data['warehouse_id']) ? (int) $data['warehouse_id'] : null,
                'inventory_zone_id' => null,
                'serial' => $managementSerial,
                'serial_origin' => 'internal_generated',
                'ownership' => 'customer_asset',
                'manufacturer_serial' => $manufacturerSerial,
                'identity_idempotency_key' => $key,
                'condition' => $data['condition'] ?? 'used',
                'status' => 'service',
                'disposition' => null,
                'received_at' => $data['received_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);
        }, 3);
    }

    public function attachManufacturerSerial(SerialNumber $serial, string $manufacturerSerial): SerialNumber
    {
        $alias = trim($manufacturerSerial);
        if ($alias === '') return $serial;

        return DB::transaction(function () use ($serial, $alias): SerialNumber {
            $locked = SerialNumber::query()->lockForUpdate()->findOrFail($serial->id);
            if ($locked->manufacturer_serial && mb_strtolower($locked->manufacturer_serial) !== mb_strtolower($alias)) {
                throw ValidationException::withMessages(['manufacturer_serial' => 'Tài sản đã có serial hãng khác.']);
            }
            if ($locked->manufacturer_serial && mb_strtolower($locked->manufacturer_serial) === mb_strtolower($alias)) {
                return $locked;
            }
            if ($this->identifierExists($alias, $locked->id)) {
                throw ValidationException::withMessages(['manufacturer_serial' => 'Serial hãng đã tồn tại trong hệ thống.']);
            }
            $before = $locked->manufacturer_serial;
            $locked->manufacturer_serial = $alias;
            $locked->save();
            ActivityLogger::record('serial.manufacturer_alias_added', $locked, ['manufacturer_serial' => $before], ['manufacturer_serial' => $alias], 'Bổ sung serial hãng cho tài sản khách hàng.');

            return $locked->fresh();
        }, 3);
    }

    private function identifierExists(string $identifier, ?int $exceptId = null): bool
    {
        $key = mb_strtolower(trim($identifier));
        return SerialNumber::query()
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->where(function ($query) use ($key): void {
                $query->whereRaw('LOWER(serial) = ?', [$key])
                    ->orWhereRaw('LOWER(manufacturer_serial) = ?', [$key]);
            })
            ->exists();
    }
}
