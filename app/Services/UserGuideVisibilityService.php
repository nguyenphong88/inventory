<?php

namespace App\Services;

use App\Models\User;

final class UserGuideVisibilityService
{
    private const SECTION_RULES = [
        'login' => [],
        'accounts' => [['users', 'view']],
        'settings' => [['settings', 'view']],
        'catalog' => [['product_categories', 'view'], ['units', 'view'], ['warranties', 'view'], ['prices', 'view']],
        'products' => [['products', 'create'], ['products', 'import'], ['products', 'opening_stock']],
        'serials' => [['products', 'serial_tools'], ['inventory', 'edit'], ['warranty_cases', 'view']],
        'partners' => [['partners', 'view']],
        'documents' => [['purchase', 'view'], ['sale', 'view'], ['quotation', 'view']],
        'warehouse' => [['warehouse', 'view'], ['equipment', 'view'], ['inventory', 'view']],
        'shipping' => [['shipping', 'view']],
        'vat' => [['settings', 'view'], ['product_categories', 'view'], ['accounting', 'view'], ['purchase', 'view'], ['sale', 'view'], ['quotation', 'view']],
        'accounting' => [['accounting', 'view']],
        'warranty' => [['warranty_cases', 'view']],
        'cloud' => [['settings', 'edit']],
        'communication' => [],
        'templates' => [['templates', 'view'], ['reports', 'view']],
        'maintenance' => [['files', 'view'], ['updates', 'view'], ['settings', 'view']],
    ];

    private const STEP_RULES = [
        'catalog' => [
            0 => [['product_categories', 'view']],
            1 => [['units', 'view'], ['warranties', 'view']],
            2 => [['prices', 'view']],
        ],
        'products' => [
            0 => [['products', 'create']],
            1 => [['products', 'import']],
            2 => [['products', 'opening_stock'], ['products', 'create']],
        ],
        'warehouse' => [
            0 => [['warehouse', 'view']],
            1 => [['warehouse', 'manage']],
            2 => [['equipment', 'view']],
            3 => [['inventory', 'view']],
        ],
        'vat' => [
            0 => [['settings', 'edit']],
            1 => [['product_categories', 'view']],
            2 => [['purchase', 'view'], ['sale', 'view'], ['quotation', 'view']],
        ],
        'templates' => [
            0 => [['templates', 'view']],
            1 => [['templates', 'view']],
            2 => [['templates', 'view']],
            3 => [['reports', 'view']],
        ],
        'maintenance' => [
            0 => [['files', 'view']],
            1 => [['settings', 'view'], ['updates', 'view']],
            2 => [['updates', 'view']],
            3 => [['updates', 'manage']],
            4 => [['settings', 'view'], ['updates', 'view']],
        ],
    ];

    public function visibleSections(User $user, array $sections): array
    {
        $visible = [];
        foreach ($sections as $id => $section) {
            if (! array_key_exists($id, self::SECTION_RULES)
                || ! $this->featureEnabled($id)
                || ! $this->allowsAny($user, self::SECTION_RULES[$id])) {
                continue;
            }

            if (isset(self::STEP_RULES[$id], $section['steps']) && is_array($section['steps'])) {
                $section['steps'] = array_values(array_filter(
                    $section['steps'],
                    fn ($step, int $index): bool => $this->allowsAny($user, self::STEP_RULES[$id][$index] ?? []),
                    ARRAY_FILTER_USE_BOTH,
                ));
                if ($section['steps'] === []) {
                    continue;
                }
            }

            $visible[$id] = $section;
        }

        return $visible;
    }

    private function allowsAny(User $user, array $permissions): bool
    {
        return $permissions === []
            || collect($permissions)->contains(fn (array $permission): bool => $user->canDo($permission[0], $permission[1]));
    }

    private function featureEnabled(string $section): bool
    {
        return match ($section) {
            'shipping' => (bool) config('inventory.shipping_enabled'),
            'vat' => (bool) config('inventory.vat_enabled'),
            'accounting' => (bool) config('inventory.accounting_enabled'),
            'warranty', 'cloud' => (bool) config('inventory.warranty_management_enabled'),
            default => true,
        };
    }
}
