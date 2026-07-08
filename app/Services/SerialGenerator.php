<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SerialBatch;
use App\Models\SerialNumber;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SerialGenerator
{
    public function generate(Product $product, int $quantity): array
    {
        $factor = max(1, (int) $product->unit->serial_factor);
        $missing = max(0, $product->stock_quantity * $factor - $product->available_serial_count);
        if ($quantity > $missing) {
            throw ValidationException::withMessages(['quantity' => __('ui.serial_tools.missing_stock_serials', ['missing' => $missing])]);
        }

        return $this->generateLoose($product, $quantity);
    }

    public function generateLoose(Product $product, int $quantity): array
    {
        $serials = [];
        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $product->sku));
        $prefix = substr($prefix, -6) ?: 'SN';
        $date = now()->format('ymd');

        while (count($serials) < $quantity) {
            $serial = strtoupper($prefix . '-' . $date . '-' . Str::random(4));
            if (! $this->exists($serial) && ! in_array($serial, $serials, true)) {
                $serials[] = $serial;
            }
        }

        return $serials;
    }

    private function exists(string $serial): bool
    {
        return SerialNumber::query()->where('serial', $serial)->exists()
            || SerialBatch::query()->whereJsonContains('serials', $serial)->exists();
    }
}
