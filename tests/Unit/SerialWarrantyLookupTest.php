<?php

namespace Tests\Unit;

use App\Models\DocumentItem;
use App\Models\InventoryDocument;
use App\Models\Partner;
use App\Models\SerialNumber;
use App\Models\Warranty;
use App\Services\SerialWarrantyLookup;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class SerialWarrantyLookupTest extends TestCase
{
    public function test_purchase_warranty_uses_purchase_date_and_is_active_through_end_date(): void
    {
        $serial = $this->serial('2026-01-20', '2026-01-15', 6);
        $data = (new SerialWarrantyLookup())->forSerial($serial, CarbonImmutable::parse('2026-07-15'));

        $this->assertSame('active', $data->purchase->status);
        $this->assertSame('2026-01-15', $data->purchase->startedAt?->toDateString());
        $this->assertSame('2026-07-15', $data->purchase->endsAt?->toDateString());
        $this->assertSame(0, $data->purchase->remainingDays);
    }

    public function test_missing_purchase_warranty_and_expired_manufacturer_warranty_are_distinct(): void
    {
        $serial = $this->serial('2026-01-20');
        $serial->manufacturer_warranty_provider = 'Hãng A';
        $serial->manufacturer_warranty_until = CarbonImmutable::parse('2026-07-14');
        $data = (new SerialWarrantyLookup())->forSerial($serial, CarbonImmutable::parse('2026-07-15'));

        $this->assertSame('none', $data->purchase->status);
        $this->assertSame('expired', $data->manufacturer->status);
        $this->assertSame('Hãng A', $data->manufacturer->provider);
    }

    public function test_opening_stock_without_source_item_has_no_purchase_or_manufacturer_warranty(): void
    {
        $serial = new SerialNumber(['received_at' => '2026-01-20']);
        $serial->setRelation('sourceItem', null);
        $data = (new SerialWarrantyLookup())->forSerial($serial, CarbonImmutable::parse('2026-07-15'));

        $this->assertSame('none', $data->purchase->status);
        $this->assertSame('none', $data->manufacturer->status);
    }

    public function test_purchase_warranty_falls_back_to_received_date_and_ignores_sale_source(): void
    {
        $serial = $this->serial('2026-02-28', null, 1);
        $data = (new SerialWarrantyLookup())->forSerial($serial, CarbonImmutable::parse('2026-03-28'));
        $this->assertSame('2026-03-28', $data->purchase->endsAt?->toDateString());

        $serial->sourceItem->document->type = 'sale';
        $this->assertSame('none', (new SerialWarrantyLookup())->forSerial($serial)->purchase->status);
    }

    public function test_contract_exposes_purchase_supplier_and_sale_status(): void
    {
        $serial = $this->serial('2026-01-20', '2026-01-15', 6);
        $serial->sourceItem->document->setRelation('partner', new Partner(['name' => 'Nhà cung cấp A']));
        $saleItem = new DocumentItem();
        $saleItem->setRelation('document', new InventoryDocument(['type' => 'sale']));
        $serial->setRelation('saleItem', $saleItem);

        $sold = (new SerialWarrantyLookup())->forSerial($serial);
        $this->assertSame('Nhà cung cấp A', $sold->supplierName);
        $this->assertSame(SerialWarrantyLookup::SOLD, $sold->saleStatus);

        $serial->setRelation('saleItem', null);
        $this->assertSame(SerialWarrantyLookup::UNSOLD, (new SerialWarrantyLookup())->forSerial($serial)->saleStatus);
    }

    public function test_batch_maps_multiple_preloaded_serials_without_per_serial_loading(): void
    {
        $first = $this->serial('2026-01-01', '2026-01-01', 12);
        $second = $this->serial('2026-02-01', '2026-02-01', 6);
        $first->id = 101;
        $second->id = 102;

        $result = (new SerialWarrantyLookup())->forMany(new Collection([$first, $second]), CarbonImmutable::parse('2026-03-01'));

        $this->assertSame([101, 102], $result->keys()->all());
        $this->assertSame('active', $result[101]->purchase->status);
        $this->assertSame('active', $result[102]->purchase->status);
    }

    private function serial(string $receivedAt, ?string $documentDate = null, ?int $months = null): SerialNumber
    {
        $document = new InventoryDocument(['type' => 'purchase', 'document_date' => $documentDate]);
        $item = new DocumentItem();
        $item->setRelation('document', $document);
        $item->setRelation('warranty', $months ? new Warranty(['months' => $months]) : null);
        $serial = new SerialNumber(['received_at' => $receivedAt]);
        $serial->setRelation('sourceItem', $item);

        return $serial;
    }
}
