<?php

namespace App\Data;

final readonly class SerialWarrantyData
{
    public function __construct(
        public WarrantyPeriodData $purchase,
        public WarrantyPeriodData $manufacturer,
        public ?string $supplierName = null,
        public string $saleStatus = 'unsold',
    ) {}
}
