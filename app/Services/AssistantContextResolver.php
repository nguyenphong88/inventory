<?php

namespace App\Services;

use App\Models\InventoryDocument;
use App\Models\User;
use App\Models\WarrantyCase;
use App\Models\WarrantyCaseItem;
use Illuminate\Validation\ValidationException;

class AssistantContextResolver
{
    public function resolve(User $user, string $resolver, mixed $value, array $context = []): int
    {
        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            throw ValidationException::withMessages(['value' => __('assistant.errors.invalid_selection')]);
        }

        $id = (int) $value;
        if ($id < 1) {
            throw ValidationException::withMessages(['value' => __('assistant.errors.invalid_selection')]);
        }

        return match ($resolver) {
            'sale_document' => $this->saleDocument($user, $id),
            'warranty_case' => $this->warrantyCase($user, $id),
            'warranty_case_item' => $this->warrantyCaseItem($user, $id, $context),
            default => throw ValidationException::withMessages(['key' => __('assistant.errors.context_not_supported')]),
        };
    }

    private function saleDocument(User $user, int $id): int
    {
        $document = InventoryDocument::query()->whereKey($id)->where('type', 'sale')->first();
        if (! $document) {
            throw ValidationException::withMessages(['value' => __('assistant.errors.invalid_sale_document')]);
        }

        abort_unless($user->canDo('sale', 'view') && $user->canAccessDocumentRecord($document), 403);

        return (int) $document->getKey();
    }

    private function warrantyCase(User $user, int $id): int
    {
        if (! $user->canDo('warranty_cases', 'view') || ! WarrantyCase::query()->whereKey($id)->exists()) {
            $this->invalidSelection();
        }

        return $id;
    }

    private function warrantyCaseItem(User $user, int $id, array $context): int
    {
        $caseId = $context['warranty_case_id'] ?? null;
        if (! is_int($caseId)) {
            throw ValidationException::withMessages(['warranty_case_id' => __('assistant.errors.choose_warranty_case_first')]);
        }

        $valid = $user->canDo('warranty_cases', 'view')
            && WarrantyCaseItem::query()->whereKey($id)->where('warranty_case_id', $caseId)->exists();
        if (! $valid) {
            $this->invalidSelection();
        }

        return $id;
    }

    private function invalidSelection(): never
    {
        throw ValidationException::withMessages(['value' => __('assistant.errors.invalid_selection')]);
    }
}
