<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BusinessLookupService
{
    public function lookup(string $taxCode): array
    {
        $taxCode = preg_replace('/\D/', '', $taxCode);
        $url = str_replace('{tax_code}', $taxCode, config('services.business_lookup.url'));
        $response = Http::acceptJson()->timeout(8)->retry(1, 250)->get($url);
        if (! $response->successful()) {
            throw new RuntimeException(__('ui.business_lookup.service_unavailable'));
        }

        $payload = $response->json();
        $data = Arr::get($payload, 'data', $payload);
        if (! is_array($data) || ! $this->value($data, ['name', 'companyName', 'legalName'])) {
            throw new RuntimeException(__('ui.business_lookup.not_found'));
        }

        return [
            'tax_code' => $this->value($data, ['taxCode', 'tax_code', 'id']) ?: $taxCode,
            'name' => $this->value($data, ['name', 'companyName', 'legalName']),
            'address' => $this->value($data, ['address', 'headquartersAddress', 'registeredAddress']),
            'representative' => $this->value($data, ['representative', 'representativeName', 'legalRepresentative']),
            'tax_status' => $this->value($data, ['status', 'taxStatus', 'operationStatus']),
            'tax_authority' => $this->value($data, ['taxAuthority', 'managingTaxAuthority']),
            'source' => config('services.business_lookup.source', 'VietQR Business API'),
            'official_url' => 'https://tracuunnt.gdt.gov.vn/tcnnt/mstdn.jsp',
        ];
    }

    private function value(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = Arr::get($data, $key);
            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return null;
    }
}
