<?php

namespace App\Services;

use App\Models\InventoryDocument;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\WarrantyCase;
use Illuminate\Support\Collection;

class ShipmentService
{
    public function normalize(array $shipments): array
    {
        return collect($shipments)
            ->map(fn (array $shipment): array => $this->normalizeOne($shipment))
            ->filter(fn (array $shipment): bool => $shipment['method_name'] !== '' || $shipment['tracking_code'] !== '' || $shipment['cost'] > 0 || $shipment['charge_amount'] > 0)
            ->values()
            ->all();
    }

    public function replaceForDocument(InventoryDocument $document, array $shipments): void
    {
        $document->shipments()->delete();
        foreach ($this->normalize($shipments) as $shipment) {
            $document->shipments()->create($shipment);
        }
    }

    public function replaceForWarranty(WarrantyCase $case, array $shipments): void
    {
        $case->shipments()->delete();
        foreach ($this->normalize($shipments) as $shipment) {
            $case->shipments()->create($shipment);
        }
    }

    public function chargeTotal(array|Collection $shipments): int
    {
        return collect($shipments)->sum(fn ($shipment): int => (int) (is_array($shipment) ? ($shipment['charge_amount'] ?? 0) : $shipment->charge_amount));
    }

    public function storeCostTotal(array|Collection $shipments): int
    {
        return collect($shipments)->sum(fn ($shipment): int => (int) (is_array($shipment) ? ($shipment['cost'] ?? 0) : $shipment->cost));
    }

    private function normalizeOne(array $shipment): array
    {
        $method = null;
        if (! empty($shipment['shipping_method_id'])) {
            $method = ShippingMethod::query()->find($shipment['shipping_method_id']);
        }

        $type = $method?->type ?? ($shipment['method_type'] ?? null);
        $methodName = trim((string) ($shipment['method_name'] ?? $method?->name ?? ''));

        return [
            'shipping_method_id' => $method?->id,
            'staff_id' => filled($shipment['staff_id'] ?? null) ? (int) $shipment['staff_id'] : null,
            'stage' => $shipment['stage'] ?? 'outgoing',
            'direction' => in_array(($shipment['direction'] ?? ''), ['incoming', 'outgoing'], true) ? $shipment['direction'] : ($this->isIncoming($shipment['stage'] ?? '') ? 'incoming' : 'outgoing'),
            'method_name' => $methodName,
            'carrier_name' => trim((string) ($shipment['carrier_name'] ?? ($type === 'carrier' ? $methodName : ''))) ?: null,
            'tracking_code' => trim((string) ($shipment['tracking_code'] ?? '')) ?: null,
            'contact_name' => trim((string) ($shipment['contact_name'] ?? $method?->contact_name ?? '')) ?: null,
            'contact_phone' => trim((string) ($shipment['contact_phone'] ?? $method?->contact_phone ?? '')) ?: null,
            'cost' => max(0, (int) ($shipment['cost'] ?? 0)),
            'charge_amount' => max(0, (int) ($shipment['charge_amount'] ?? 0)),
            'payer' => in_array(($shipment['payer'] ?? ''), ['store', 'partner', 'customer', 'supplier', 'provider'], true) ? $shipment['payer'] : 'store',
            'status' => in_array(($shipment['status'] ?? ''), ['pending', 'shipping', 'received', 'cancelled', 'lost'], true) ? $shipment['status'] : 'pending',
            'show_on_print' => ! empty($shipment['show_on_print']),
            'note' => trim((string) ($shipment['note'] ?? '')) ?: null,
        ];
    }

    private function isIncoming(string $stage): bool
    {
        return in_array($stage, ['incoming', 'customer_to_store', 'provider_to_store', 'purchase_inbound'], true);
    }
}
