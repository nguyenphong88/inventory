<?php

namespace App\Data;

final readonly class SerialWarrantyData
{
    public function __construct(
        public WarrantyPeriodData $purchase,
        public WarrantyPeriodData $manufacturer,
        public ?string $supplierName = null,
        public string $saleStatus = 'unsold',
        public bool $hasCustomerReturn = false,
        public string $inventoryStatus = 'available',
        public ?string $warehouseName = null,
        public ?string $zoneName = null,
        public ?string $zoneCode = null,
        public ?string $recentCustomerReturnCode = null,
        public ?string $recentCustomerReturnDate = null,
        public ?string $recentCustomerReturnDisposition = null,
    ) {}
}
