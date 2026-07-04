<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class Pagination
{
    public const DEFAULT_PER_PAGE = 20;
    public const OPTIONS = [10, 20, 30, 50];

    public static function options(): array
    {
        $options = config('inventory.per_page_options', self::OPTIONS);
        $options = array_map('intval', is_array($options) ? $options : self::OPTIONS);
        $options = array_values(array_intersect($options, self::OPTIONS));

        return $options ?: self::OPTIONS;
    }

    public static function perPage(Request $request): int
    {
        $default = (int) config('inventory.default_per_page', self::DEFAULT_PER_PAGE);
        $requested = (int) $request->query('per_page', $default);

        return in_array($requested, self::options(), true) ? $requested : $default;
    }

    public static function collection(Collection $items, Request $request, string $pageName = 'page'): LengthAwarePaginator
    {
        $perPage = self::perPage($request);
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'pageName' => $pageName,
            ]
        );
    }
}
