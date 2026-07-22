<?php

namespace Tests\Unit;

use App\Models\DocumentItem;
use App\Models\InventoryDocument;
use App\Models\SerialNumber;
use App\Models\Warranty;
use App\Services\SerialWarrantyLookup;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class SerialWarrantySnapshotTest extends TestCase
{
    public function test_serial_snapshot_takes_priority_over_legacy_purchase_warranty(): void
    {
        $legacyItem = new DocumentItem();
        $legacyItem->setRelation('document', new InventoryDocument(['type' => 'purchase', 'document_date' => '2026-01-01']));
        $legacyItem->setRelation('warranty', new Warranty(['months' => 24]));
        $serial = new SerialNumber([
            'received_at' => '2026-02-01',
            'purchase_warranty_months' => 6,
            'purchase_warranty_started_at' => '2026-02-15',
        ]);
        $serial->setRelation('sourceItem', $legacyItem);

        $period = app(SerialWarrantyLookup::class)->forSerial($serial, CarbonImmutable::parse('2026-08-15'))->purchase;

        $this->assertSame(6, $period->months);
        $this->assertSame('2026-02-15', $period->startedAt?->toDateString());
        $this->assertSame('2026-08-15', $period->endsAt?->toDateString());
    }
}
