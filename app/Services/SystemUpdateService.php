<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;
use Throwable;
use ZipArchive;

class SystemUpdateService
{
    private const FORMAT = 1;
    private const PRODUCT = 'inventory-management';
    private const ALLOWED_ROOTS = ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes'];
    private const PROTECTED_PREFIXES = [
        '.env',
        '.git',
        'storage',
        'vendor',
        'node_modules',
        'public/uploads',
        'bootstrap/cache',
    ];

    public function stage(UploadedFile $upload): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException(__('ui.system_update_service.ziparchive_missing'));
        }

        $id = now()->format('YmdHis') . '-' . bin2hex(random_bytes(5));
        $root = $this->stagingPath($id);
        File::ensureDirectoryExists($root, 0775, true);
        $packagePath = $root . '/package.zip';
        $upload->move($root, 'package.zip');

        try {
            $zip = new ZipArchive();
            if ($zip->open($packagePath) !== true) {
                throw new RuntimeException(__('ui.system_update_service.zip_open_failed'));
            }

            $manifestRaw = $this->zipContents($zip, 'manifest.json');
            if ($manifestRaw === false) {
                $zip->close();
                throw new RuntimeException(__('ui.system_update_service.missing_manifest'));
            }

            $manifest = $this->decodeManifest($manifestRaw);
            $this->validateManifest($manifest);

            $payloadRoot = $root . '/payload';
            File::ensureDirectoryExists($payloadRoot, 0775, true);

            foreach ($manifest['files'] as $file) {
                $path = $this->safePath($file['path']);
                $contents = $this->zipContents($zip, 'payload/' . $path);

                if ($contents === false) {
                    throw new RuntimeException(__('ui.system_update_service.missing_patch_file', ['path' => $path]));
                }

                if (! hash_equals(strtolower($file['sha256']), hash('sha256', $contents))) {
                    throw new RuntimeException(__('ui.system_update_service.checksum_mismatch', ['path' => $path]));
                }

                $destination = $payloadRoot . '/' . $path;
                File::ensureDirectoryExists(dirname($destination), 0775, true);
                File::put($destination, $contents);
            }

            $zip->close();

            File::put($root . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            File::put($root . '/package.sha256', hash_file('sha256', $packagePath));
            File::put($root . '/confirmation.txt', $this->newConfirmationPhrase($manifest['to_version']));

            return $this->describe($id, $manifest);
        } catch (Throwable $e) {
            File::deleteDirectory($root);
            throw $e;
        }
    }

    public function staged(string $id): array
    {
        $id = $this->safeId($id);
        $manifestPath = $this->stagingPath($id) . '/manifest.json';

        if (! is_file($manifestPath)) {
            throw new RuntimeException(__('ui.system_update_service.staged_missing'));
        }

        $manifest = $this->decodeManifest((string) File::get($manifestPath));
        $this->validateManifest($manifest);

        return $this->describe($id, $manifest);
    }

    public function confirmationPhrase(string $id): string
    {
        $id = $this->safeId($id);
        $path = $this->stagingPath($id) . '/confirmation.txt';

        if (! is_file($path)) {
            throw new RuntimeException(__('ui.system_update_service.confirmation_missing'));
        }

        return trim((string) File::get($path));
    }

    public function apply(string $id): array
    {
        $staged = $this->staged($id);
        $manifest = $staged['manifest'];
        $currentVersion = (string) config('inventory.version');

        if ($manifest['from_version'] !== $currentVersion) {
            throw new RuntimeException(__('ui.system_update_service.version_mismatch', [
                'expected' => $manifest['from_version'],
                'current' => $currentVersion,
            ]));
        }

        $lockPath = storage_path('app/updates/update.lock');
        File::ensureDirectoryExists(dirname($lockPath), 0775, true);
        $lock = fopen($lockPath, 'c+');

        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException(__('ui.system_update_service.update_locked'));
        }

        $backupId = now()->format('YmdHis') . '-' . $id;
        $backupRoot = storage_path('app/updates/backups/' . $backupId);
        $log = [
            'id' => $id,
            'from_version' => $manifest['from_version'],
            'to_version' => $manifest['to_version'],
            'started_at' => now()->toIso8601String(),
            'status' => 'running',
            'backup' => $backupId,
            'output' => [],
        ];
        $created = [];
        $backedUp = [];
        $maintenance = false;

        try {
            @set_time_limit(300);
            File::ensureDirectoryExists($backupRoot . '/files', 0775, true);
            $affected = array_values(array_unique(array_merge(
                array_column($manifest['files'], 'path'),
                $manifest['delete']
            )));

            foreach ($affected as $relative) {
                $relative = $this->safePath($relative);
                $source = base_path($relative);

                if (is_file($source)) {
                    $backup = $backupRoot . '/files/' . $relative;
                    File::ensureDirectoryExists(dirname($backup), 0775, true);
                    File::copy($source, $backup);
                    $backedUp[] = $relative;
                } else {
                    $created[] = $relative;
                }
            }

            File::put($backupRoot . '/backup.json', json_encode([
                'backed_up' => $backedUp,
                'created' => $created,
                'manifest' => $manifest,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            Artisan::call('down', ['--retry' => 60]);
            $maintenance = true;

            foreach ($manifest['files'] as $file) {
                $relative = $this->safePath($file['path']);
                $source = $this->stagingPath($id) . '/payload/' . $relative;
                $destination = base_path($relative);
                File::ensureDirectoryExists(dirname($destination), 0775, true);
                $temporary = $destination . '.update-' . $id;

                File::copy($source, $temporary);
                if (is_file($destination)) {
                    File::delete($destination);
                }

                if (! @rename($temporary, $destination)) {
                    File::copy($temporary, $destination);
                    File::delete($temporary);
                }

                $this->mirrorPublicAsset($relative, $destination);
            }

            foreach ($manifest['delete'] as $relative) {
                $relative = $this->safePath($relative);
                $path = base_path($relative);
                if (is_file($path)) {
                    File::delete($path);
                }

                $this->deleteMirroredPublicAsset($relative);
            }

            if (! empty($manifest['run_migrations'])) {
                $exit = Artisan::call('migrate', ['--force' => true]);
                $log['output'][] = trim(Artisan::output());
                if ($exit !== 0) {
                    throw new RuntimeException(__('ui.system_update_service.migration_failed'));
                }
            }

            Artisan::call('optimize:clear');
            $log['output'][] = trim(Artisan::output());
            $this->deleteBootstrapRuntimeCache();
            $this->resetOpcache();

            $updatedConfig = include config_path('inventory.php');
            if (($updatedConfig['version'] ?? null) !== $manifest['to_version']) {
                throw new RuntimeException(__('ui.system_update_service.version_file_mismatch'));
            }

            $log['status'] = 'completed';
            $log['completed_at'] = now()->toIso8601String();
            $this->writeLog($log);
            File::deleteDirectory($this->stagingPath($id));

            return $log;
        } catch (Throwable $e) {
            $rollbackErrors = [];
            foreach ($backedUp as $relative) {
                $backup = $backupRoot . '/files/' . $relative;
                $destination = base_path($relative);
                File::ensureDirectoryExists(dirname($destination), 0775, true);
                File::copy($backup, $destination);

                try {
                    $this->mirrorPublicAsset($relative, $destination);
                } catch (Throwable $rollbackError) {
                    $rollbackErrors[] = $rollbackError->getMessage();
                }
            }

            foreach ($created as $relative) {
                $path = base_path($relative);
                if (is_file($path)) {
                    File::delete($path);
                }

                $this->deleteMirroredPublicAsset($relative);
            }

            $log['status'] = 'failed';
            $log['failed_at'] = now()->toIso8601String();
            $log['error'] = $e->getMessage();
            $log['warning'] = __('ui.system_update_service.rollback_warning');
            if ($rollbackErrors !== []) {
                $log['rollback_errors'] = $rollbackErrors;
            }
            $this->writeLog($log);
            throw $e;
        } finally {
            if ($maintenance) {
                Artisan::call('up');
                $this->resetOpcache();
            }

            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function history(): array
    {
        $directory = storage_path('app/updates/logs');
        if (! is_dir($directory)) {
            return [];
        }

        return collect(File::files($directory))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->take(10)
            ->map(fn ($file) => json_decode((string) File::get($file->getPathname()), true))
            ->filter()
            ->values()
            ->all();
    }

    private function validateManifest(array $manifest): void
    {
        foreach (['format', 'product', 'from_version', 'to_version', 'php_min', 'files', 'delete'] as $key) {
            if (! array_key_exists($key, $manifest)) {
                throw new RuntimeException(__('ui.system_update_service.manifest_missing_field', ['field' => $key]));
            }
        }

        if ((int) $manifest['format'] !== self::FORMAT || $manifest['product'] !== self::PRODUCT) {
            throw new RuntimeException(__('ui.system_update_service.invalid_format_product'));
        }

        if (! is_array($manifest['files']) || ! is_array($manifest['delete'])) {
            throw new RuntimeException(__('ui.system_update_service.invalid_file_list'));
        }

        if (version_compare(PHP_VERSION, (string) $manifest['php_min'], '<')) {
            throw new RuntimeException(__('ui.system_update_service.php_min_required', [
                'version' => $manifest['php_min'],
            ]));
        }

        if (version_compare((string) $manifest['to_version'], (string) $manifest['from_version'], '<=')) {
            throw new RuntimeException(__('ui.system_update_service.invalid_version_order'));
        }

        foreach ($manifest['files'] as $file) {
            if (! is_array($file) || empty($file['path']) || ! preg_match('/^[a-f0-9]{64}$/i', (string) ($file['sha256'] ?? ''))) {
                throw new RuntimeException(__('ui.system_update_service.invalid_manifest_file'));
            }

            $this->safePath($file['path']);
        }

        foreach ($manifest['delete'] as $path) {
            $this->safePath($path);
        }
    }

    private function decodeManifest(string $raw): array
    {
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;

        try {
            $manifest = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException(__('ui.system_update_service.invalid_manifest_json', [
                'message' => $e->getMessage(),
            ]));
        }

        if (! is_array($manifest)) {
            throw new RuntimeException(__('ui.system_update_service.invalid_manifest_json', [
                'message' => __('ui.system_update_service.invalid_file_list'),
            ]));
        }

        return $manifest;
    }

    private function safePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));

        if ($path === '' || str_starts_with($path, '/') || preg_match('#^[A-Za-z]:/#', $path) || str_contains($path, "\0")) {
            throw new RuntimeException(__('ui.system_update_service.invalid_patch_path', ['path' => $path]));
        }

        $parts = explode('/', $path);
        if (in_array('..', $parts, true) || in_array('', $parts, true)) {
            throw new RuntimeException(__('ui.system_update_service.unsafe_patch_path', ['path' => $path]));
        }

        $root = $parts[0];
        if (! in_array($root, self::ALLOWED_ROOTS, true)) {
            throw new RuntimeException(__('ui.system_update_service.disallowed_patch_root', ['root' => $root]));
        }

        foreach (self::PROTECTED_PREFIXES as $protected) {
            if ($path === $protected || str_starts_with($path, $protected . '/')) {
                throw new RuntimeException(__('ui.system_update_service.protected_patch_path', ['path' => $path]));
            }
        }

        if (preg_match('#^public/images/store-logo-custom\.(png|jpe?g|webp)$#i', $path)) {
            throw new RuntimeException(__('ui.system_update_service.custom_logo_protected', ['path' => $path]));
        }

        return $path;
    }

    private function zipContents(ZipArchive $zip, string $entry): string|false
    {
        $entry = $this->normalizeZipEntry($entry);
        $contents = $zip->getFromName($entry);
        if ($contents !== false) {
            return $contents;
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if (! is_string($name)) {
                continue;
            }

            $normalized = $this->normalizeZipEntry($name);
            if ($normalized === $entry || str_ends_with($normalized, '/' . $entry)) {
                return $zip->getFromIndex($index);
            }
        }

        return false;
    }

    private function normalizeZipEntry(string $entry): string
    {
        $entry = str_replace('\\', '/', trim($entry));
        $entry = preg_replace('#/+#', '/', $entry) ?: $entry;

        return ltrim($entry, './');
    }

    private function describe(string $id, array $manifest): array
    {
        return [
            'id' => $id,
            'manifest' => $manifest,
            'file_count' => count($manifest['files']),
            'delete_count' => count($manifest['delete']),
            'package_sha256' => is_file($this->stagingPath($id) . '/package.sha256')
                ? trim((string) File::get($this->stagingPath($id) . '/package.sha256'))
                : '',
            'confirmation_phrase' => is_file($this->stagingPath($id) . '/confirmation.txt')
                ? trim((string) File::get($this->stagingPath($id) . '/confirmation.txt'))
                : '',
        ];
    }

    private function newConfirmationPhrase(string $toVersion): string
    {
        return 'CAP-NHAT-' . $toVersion . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    private function safeId(string $id): string
    {
        if (! preg_match('/^[0-9]{14}-[a-f0-9]{10}$/', $id)) {
            throw new RuntimeException(__('ui.system_update_service.invalid_package_id'));
        }

        return $id;
    }

    private function stagingPath(string $id): string
    {
        return storage_path('app/updates/staging/' . $id);
    }

    private function deleteBootstrapRuntimeCache(): void
    {
        foreach (File::glob(base_path('bootstrap/cache/*.php')) ?: [] as $path) {
            if (preg_match('/[\\\\\\/](config|routes|events)-?.*\.php$/', $path) === 1) {
                File::delete($path);
            }
        }
    }

    private function resetOpcache(): void
    {
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    private function mirrorPublicAsset(string $relative, string $source): void
    {
        if (! str_starts_with($relative, 'public/') || ! is_file($source)) {
            return;
        }

        try {
            $sourcePublicRoot = base_path('public');
            $targetPublicRoot = public_path();
            if ($this->samePath($sourcePublicRoot, $targetPublicRoot)) {
                return;
            }

            $targetRelative = substr($relative, strlen('public/'));
            if ($targetRelative === '' || str_starts_with($targetRelative, 'uploads/')) {
                return;
            }

            $target = rtrim($targetPublicRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $targetRelative);
            File::ensureDirectoryExists(dirname($target), 0775, true);
            File::copy($source, $target);
        } catch (Throwable $e) {
            throw new RuntimeException(__('ui.system_update_service.public_asset_sync_failed', [
                'path' => $relative,
                'message' => $e->getMessage(),
            ]), 0, $e);
        }
    }

    private function deleteMirroredPublicAsset(string $relative): void
    {
        if (! str_starts_with($relative, 'public/')) {
            return;
        }

        try {
            $sourcePublicRoot = base_path('public');
            $targetPublicRoot = public_path();
            if ($this->samePath($sourcePublicRoot, $targetPublicRoot)) {
                return;
            }

            $targetRelative = substr($relative, strlen('public/'));
            if ($targetRelative === '' || str_starts_with($targetRelative, 'uploads/')) {
                return;
            }

            $target = rtrim($targetPublicRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $targetRelative);
            if (is_file($target)) {
                File::delete($target);
            }
        } catch (Throwable) {
            // Deleting a mirrored stale asset is best-effort and must not block rollback.
        }
    }

    private function samePath(string $first, string $second): bool
    {
        $normalize = static function (string $path): string {
            $resolved = realpath($path) ?: $path;

            return strtolower(str_replace('\\', '/', rtrim($resolved, '/\\')));
        };

        return $normalize($first) === $normalize($second);
    }

    private function writeLog(array $log): void
    {
        $directory = storage_path('app/updates/logs');
        File::ensureDirectoryExists($directory, 0775, true);
        File::put($directory . '/' . now()->format('YmdHis') . '-' . $log['id'] . '.json', json_encode($log, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
