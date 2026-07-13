<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class SystemDataResetService
{
    private const TABLES = [
        'warranty_attachments', 'warranty_case_events', 'warranty_case_items', 'warranty_cases',
        'accounting_transactions', 'accounting_accounts',
        'equipment_usages', 'warehouse_transfers',
        'stock_movements', 'serial_numbers', 'serial_batches',
        'product_prices', 'document_items', 'documents',
        'vat_taxes', 'products', 'partners', 'warranties', 'units', 'product_categories', 'warehouses',
        'managed_files', 'user_notifications', 'login_session_requests',
        'document_templates', 'settings', 'activity_logs', 'login_logs', 'jobs',
    ];

    public function counts(): array
    {
        return collect(self::TABLES)
            ->filter(fn (string $table) => Schema::hasTable($table))
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])
            ->all();
    }

    public function reset(int $currentUserId, ?string $currentSessionId): void
    {
        $files = $this->collectUploadedFiles();
        $tables = array_values(array_filter(self::TABLES, fn (string $table) => Schema::hasTable($table)));

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($tables, $currentUserId, $currentSessionId): void {
                foreach ($tables as $table) {
                    DB::table($table)->delete();
                }

                if (Schema::hasTable('sessions')) {
                    $sessions = DB::table('sessions');
                    if ($currentSessionId) {
                        $sessions->where('id', '!=', $currentSessionId)->delete();
                    } else {
                        $sessions->delete();
                    }
                }

                if (Schema::hasColumn('users', 'active_session_id')) {
                    DB::table('users')->where('id', '!=', $currentUserId)->update(['active_session_id' => null]);
                }

                if (Schema::hasTable('warehouses')) {
                    DB::table('warehouses')->insert([
                        'name' => __('ui.system_reset.default_warehouse'),
                        'location' => null,
                        'is_default' => true,
                        'active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        foreach ($tables as $table) {
            $this->resetIncrement($table);
        }

        Cache::flush();
        foreach ($files as $file) {
            $this->deletePublicUpload($file);
        }
    }

    private function collectUploadedFiles(): array
    {
        $paths = [];
        if (Schema::hasTable('managed_files')) {
            $paths = array_merge($paths, DB::table('managed_files')->pluck('path')->all());
        }
        if (Schema::hasTable('warranty_attachments')) {
            $paths = array_merge($paths, DB::table('warranty_attachments')->where('storage_provider', 'local')->pluck('path')->all());
        }
        if (Schema::hasTable('settings')) {
            $paths = array_merge($paths, DB::table('settings')->whereIn('key', ['store_logo', 'login_background'])->pluck('value')->all());
        }

        return array_values(array_unique(array_filter($paths, 'is_string')));
    }

    private function deletePublicUpload(string $relativePath): void
    {
        $normalized = str_replace('\\', '/', ltrim($relativePath, '/'));
        $allowed = str_starts_with($normalized, 'uploads/') || preg_match('#^images/store-logo-custom\.(png|jpe?g|webp)$#i', $normalized);
        if (! $allowed) {
            return;
        }

        $publicRoot = realpath(public_path());
        $path = public_path($normalized);
        $directory = realpath(dirname($path));
        if ($publicRoot && $directory && str_starts_with($directory, $publicRoot) && is_file($path)) {
            File::delete($path);
        }
    }

    private function resetIncrement(string $table): void
    {
        if (! Schema::hasColumn($table, 'id')) {
            return;
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
        } elseif ($driver === 'sqlite') {
            DB::table('sqlite_sequence')->where('name', $table)->delete();
        } elseif ($driver === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), 1, false)");
        }
    }
}
