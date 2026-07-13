<?php

namespace App\Support;

use Illuminate\Database\QueryException;

class SerialUniqueness
{
    public static function hasDuplicates(array $serials): bool
    {
        $normalized = array_map(
            fn ($serial): string => mb_strtolower(trim((string) $serial), 'UTF-8'),
            $serials,
        );

        return count($normalized) !== count(array_unique($normalized));
    }

    public static function isConstraintViolation(QueryException $exception): bool
    {
        return (int) ($exception->errorInfo[1] ?? 0) === 1062
            && str_contains(strtolower($exception->getMessage()), 'serial_numbers_serial_unique');
    }
}
