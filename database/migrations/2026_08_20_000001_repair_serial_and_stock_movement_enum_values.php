<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->appendEnumValue('serial_numbers', 'status', 'liquidated');
        $this->appendEnumValue('serial_numbers', 'status', 'scrapped');
        $this->appendEnumValue('stock_movements', 'type', 'defective_supplier_return');
        $this->appendEnumValue('stock_movements', 'type', 'liquidation');
        $this->appendEnumValue('stock_movements', 'type', 'scrap');
    }

    public function down(): void
    {
        // Forward repair only: never remove enum values or rewrite existing data.
    }

    private function appendEnumValue(string $table, string $column, string $value): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        $metadata = DB::selectOne(
            'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column],
        );

        if (! $metadata || ! preg_match("/^enum\\((.*)\\)$/i", (string) $metadata->COLUMN_TYPE, $matches)) {
            return;
        }

        preg_match_all("/'((?:\\\\'|[^'])*)'/", $matches[1], $valueMatches);
        $values = array_map(static fn (string $item): string => str_replace("\\'", "'", $item), $valueMatches[1]);

        if (in_array($value, $values, true)) {
            return;
        }

        $values[] = $value;
        $enumValues = implode(',', array_map(fn (string $item): string => DB::getPdo()->quote($item), $values));
        $nullability = $metadata->IS_NULLABLE === 'YES' ? 'NULL' : 'NOT NULL';
        $defaultValue = $metadata->COLUMN_DEFAULT === null
            ? null
            : str_replace("\\'", "'", trim((string) $metadata->COLUMN_DEFAULT, "'"));
        $default = $defaultValue === null
            ? ($metadata->IS_NULLABLE === 'YES' ? ' DEFAULT NULL' : '')
            : ' DEFAULT '.DB::getPdo()->quote($defaultValue);

        DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` ENUM({$enumValues}) {$nullability}{$default}");
    }
};
