<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ProductCategory extends Model
{
    protected $fillable = ['parent_id', 'name', 'vat_rate', 'vat_tax_id'];
    protected $casts = ['vat_rate' => 'decimal:2'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'parent_id');
    }

    public function vatTax(): BelongsTo
    {
        return $this->belongsTo(VatTax::class);
    }

    public function getDisplayNameAttribute(): string
    {
        $names = [];
        $node = $this;
        $guard = 0;

        while ($node && $guard < 20) {
            array_unshift($names, $node->name);
            $node = $node->parent;
            $guard++;
        }

        return implode(' / ', $names);
    }

    public function getTreeLabelAttribute(): string
    {
        $depth = max(0, substr_count($this->display_name, ' / '));

        return str_repeat('- ', $depth) . $this->name;
    }

    public static function treeOptions(?int $excludeId = null): Collection
    {
        $items = static::query()->with('parent')->orderBy('name')->get();
        $excluded = [];

        if ($excludeId) {
            $excluded[$excludeId] = true;
            $changed = true;

            while ($changed) {
                $changed = false;

                foreach ($items as $item) {
                    if ($item->parent_id && isset($excluded[$item->parent_id]) && ! isset($excluded[$item->id])) {
                        $excluded[$item->id] = true;
                        $changed = true;
                    }
                }
            }
        }

        $children = $items
            ->reject(fn (ProductCategory $item) => isset($excluded[$item->id]))
            ->groupBy(fn (ProductCategory $item) => (int) ($item->parent_id ?: 0));
        $result = collect();

        $walk = function (int $parentId, int $depth) use (&$walk, $children, $result): void {
            foreach ($children->get($parentId, collect()) as $item) {
                $item->setAttribute('tree_depth', $depth);
                $item->setAttribute('tree_label', str_repeat('- ', $depth) . $item->name);
                $result->push($item);
                $walk((int) $item->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $result;
    }

    public static function descendantIds(int $categoryId): Collection
    {
        return collect(static::descendantMap()->get($categoryId, [$categoryId]));
    }

    public static function descendantMap(?Collection $categories = null): Collection
    {
        $relations = $categories ?? static::query()->get(['id', 'parent_id']);

        return $relations->mapWithKeys(function (ProductCategory $category) use ($relations): array {
            $ids = collect([(int) $category->id]);
            $cursor = $ids;

            while ($cursor->isNotEmpty()) {
                $next = $relations
                    ->whereIn('parent_id', $cursor)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->diff($ids)
                    ->values();
                $ids = $ids->merge($next);
                $cursor = $next;
            }

            return [$category->id => $ids->unique()->values()->all()];
        });
    }
}
