<?php

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class WarrantyPeriodData
{
    public function __construct(
        public string $status,
        public ?CarbonImmutable $startedAt = null,
        public ?CarbonImmutable $endsAt = null,
        public ?int $months = null,
        public ?int $remainingDays = null,
        public ?string $provider = null,
    ) {}
}
