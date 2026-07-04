<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;
use ZipArchive;

class SystemUpdateService
{
    private const FORMAT = 1;
    private const PRODUCT = 'inventory-management';
    private const ALLOWED_ROOTS = ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes'];
    private const PROTECTED_PREFIXES = [
        '.env', '.git', 'storage', 'vendor', 'node_modules', 'public/uploads', 'bootstrap/cache',
    ];

    public function stage(UploadedFile $upload): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Hosting chưa bật PHP ZipArchive.');
        }

        $id = now()->format('YmdHis').'-'.bin2hex(random_bytes(5));
        $root = $this->stagingPath($id);
        File::ensureDirectoryExists($root, 0775, true);
        $packagePath = $root.'/package.zip';
        $upload->move($root, 'package.zip');

        try {
            $zip = new ZipArchive();
            if ($zip->open($packagePath) !== true) {
                throw new RuntimeException('Không thể mở gói ZIP.');
            }

            $manifestRaw = $this->zipContents($zip, 'manifest.json');
            if ($manifestRaw === false) {
                $zip->close();
                throw new RuntimeException('Gói cập nhật thiếu manifest.json.');
            }
            $manifest = json_decode($manifestRaw, true, flags: JSON_THROW_ON_ERROR);
            $this->validateManifest($manifest);

            $payloadRoot = $root.'/payload';
            File::ensureDirectoryExists($payloadRoot, 0775, true);
            foreach ($manifest['files'] as $file) {
                $path = $this->safePath($file['path']);
                $entry = 'payload/'.$path;
                $contents = $this->zipContents($zip, $entry);
                if ($contents === false) {
                    throw new RuntimeException("Thiếu file trong patch: {$path}");
                }
                if (! hash_equals(strtolower($file['sha256']), hash('sha256', $contents))) {
                    throw new RuntimeException("Checksum không đúng: {$path}");
                }
                $destination = $payloadRoot.'/'.$path;
                File::ensureDirectoryExists(dirname($destination), 0775, true);
                File::put($destination, $contents);
            }
            $zip->close();

            File::put($root.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            File::put($root.'/package.sha256', hash_file('sha256', $packagePath));
            File::put($root.'/confirmation.txt', $this->newConfirmationPhrase($manifest['to_version']));

            return $this->describe($id, $manifest);
        } catch (Throwable $e) {
            File::deleteDirectory($root);
            throw $e;
        }
    }

    public function staged(string $id): array
    {
        $id = $this->safeId($id);
        $manifestPath = $this->stagingPath($id).'/manifest.json';
        if (! is_file($manifestPath)) {
            throw new RuntimeException('Gói cập nhật không còn tồn tại hoặc đã hết hạn.');
        }
        $manifest = json_decode((string) File::get($manifestPath), true, flags: JSON_THROW_ON_ERROR);
        $this->validateManifest($manifest);

        return $this->describe($id, $manifest);
    }

    public function confirmationPhrase(string $id): string
    {
        $id = $this->safeId($id);
        $path = $this->stagingPath($id).'/confirmation.txt';
        if (! is_file($path)) {
            throw new RuntimeException('Mã xác nhận của gói cập nhật không còn tồn tại. Vui lòng kiểm tra lại patch.');
        }

        return trim((string) File::get($path));
    }

    public function apply(string $id): array
    {
        $staged = $this->staged($id);
        $manifest = $staged['manifest'];
        $currentVersion = (string) config('inventory.version');
        if ($manifest['from_version'] !== $currentVersion) {
            throw new RuntimeException("Patch yêu cầu phiên bản {$manifest['from_version']}, hệ thống hiện là {$currentVersion}.");
        }

        $lockPath = storage_path('app/updates/update.lock');
        File::ensureDirectoryExists(dirname($lockPath), 0775, true);
        $lock = fopen($lockPath, 'c+');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Một tiến trình cập nhật khác đang chạy.');
        }

        $backupId = now()->format('YmdHis').'-'.$id;
        $backupRoot = storage_path('app/updates/backups/'.$backupId);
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
            File::ensureDirectoryExists($backupRoot.'/files', 0775, true);
            $affected = array_values(array_unique(array_merge(array_column($manifest['files'], 'path'), $manifest['delete'])));
            foreach ($affected as $relative) {
                $relative = $this->safePath($relative);
                $source = base_path($relative);
                if (is_file($source)) {
                    $backup = $backupRoot.'/files/'.$relative;
                    File::ensureDirectoryExists(dirname($backup), 0775, true);
                    File::copy($source, $backup);
                    $backedUp[] = $relative;
                } else {
                    $created[] = $relative;
                }
            }
            File::put($backupRoot.'/backup.json', json_encode([
                'backed_up' => $backedUp,
                'created' => $created,
                'manifest' => $manifest,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            Artisan::call('down', ['--retry' => 60]);
            $maintenance = true;

            foreach ($manifest['files'] as $file) {
                $relative = $this->safePath($file['path']);
                $source = $this->stagingPath($id).'/payload/'.$relative;
                $destination = base_path($relative);
                File::ensureDirectoryExists(dirname($destination), 0775, true);
                $temporary = $destination.'.update-'.$id;
                File::copy($source, $temporary);
                if (is_file($destination)) {
                    File::delete($destination);
                }
                if (! @rename($temporary, $destination)) {
                    File::copy($temporary, $destination);
                    File::delete($temporary);
                }
            }

            foreach ($manifest['delete'] as $relative) {
                $path = base_path($this->safePath($relative));
                if (is_file($path)) {
                    File::delete($path);
                }
            }

            if (! empty($manifest['run_migrations'])) {
                $exit = Artisan::call('migrate', ['--force' => true]);
                $log['output'][] = trim(Artisan::output());
                if ($exit !== 0) {
                    throw new RuntimeException('Migration thất bại.');
                }
            }

            Artisan::call('optimize:clear');
            $log['output'][] = trim(Artisan::output());
            $this->deleteBootstrapRuntimeCache();
            $this->resetOpcache();

            $updatedConfig = include config_path('inventory.php');
            if (($updatedConfig['version'] ?? null) !== $manifest['to_version']) {
                throw new RuntimeException('File phiên bản sau cập nhật không khớp manifest.');
            }

            $log['status'] = 'completed';
            $log['completed_at'] = now()->toIso8601String();
            $this->writeLog($log);
            File::deleteDirectory($this->stagingPath($id));

            return $log;
        } catch (Throwable $e) {
            foreach ($backedUp as $relative) {
                $backup = $backupRoot.'/files/'.$relative;
                $destination = base_path($relative);
                File::ensureDirectoryExists(dirname($destination), 0775, true);
                File::copy($backup, $destination);
            }
            foreach ($created as $relative) {
                $path = base_path($relative);
                if (is_file($path)) {
                    File::delete($path);
                }
            }
            $log['status'] = 'failed';
            $log['failed_at'] = now()->toIso8601String();
            $log['error'] = $e->getMessage();
            $log['warning'] = 'File đã được khôi phục. Migration database có thể cần kiểm tra thủ công nếu lỗi xảy ra sau khi migration bắt đầu.';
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
                throw new RuntimeException("Manifest thiếu trường: {$key}");
            }
        }
        if ((int) $manifest['format'] !== self::FORMAT || $manifest['product'] !== self::PRODUCT) {
            throw new RuntimeException('Định dạng hoặc sản phẩm của patch không hợp lệ.');
        }
        if (! is_array($manifest['files']) || ! is_array($manifest['delete'])) {
            throw new RuntimeException('Danh sách file trong manifest không hợp lệ.');
        }
        if (version_compare(PHP_VERSION, (string) $manifest['php_min'], '<')) {
            throw new RuntimeException("Patch yêu cầu PHP {$manifest['php_min']} trở lên.");
        }
        if (version_compare((string) $manifest['to_version'], (string) $manifest['from_version'], '<=')) {
            throw new RuntimeException('Phiên bản đích phải mới hơn phiên bản nguồn.');
        }
        foreach ($manifest['files'] as $file) {
            if (! is_array($file) || empty($file['path']) || ! preg_match('/^[a-f0-9]{64}$/i', (string) ($file['sha256'] ?? ''))) {
                throw new RuntimeException('Thông tin file trong manifest không hợp lệ.');
            }
            $this->safePath($file['path']);
        }
        foreach ($manifest['delete'] as $path) {
            $this->safePath($path);
        }
    }

    private function safePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        if ($path === '' || str_starts_with($path, '/') || preg_match('#^[A-Za-z]:/#', $path) || str_contains($path, "\0")) {
            throw new RuntimeException("Đường dẫn patch không hợp lệ: {$path}");
        }
        $parts = explode('/', $path);
        if (in_array('..', $parts, true) || in_array('', $parts, true)) {
            throw new RuntimeException("Đường dẫn patch không an toàn: {$path}");
        }
        $root = $parts[0];
        if (! in_array($root, self::ALLOWED_ROOTS, true)) {
            throw new RuntimeException("Patch không được thay đổi thư mục: {$root}");
        }
        foreach (self::PROTECTED_PREFIXES as $protected) {
            if ($path === $protected || str_starts_with($path, $protected.'/')) {
                throw new RuntimeException("Patch không được thay đổi: {$path}");
            }
        }
        if (preg_match('#^public/images/store-logo-custom\.(png|jpe?g|webp)$#i', $path)) {
            throw new RuntimeException("Patch không được thay đổi logo tùy chỉnh: {$path}");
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
            if ($normalized === $entry || str_ends_with($normalized, '/'.$entry)) {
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
            'package_sha256' => is_file($this->stagingPath($id).'/package.sha256')
                ? trim((string) File::get($this->stagingPath($id).'/package.sha256'))
                : '',
            'confirmation_phrase' => is_file($this->stagingPath($id).'/confirmation.txt')
                ? trim((string) File::get($this->stagingPath($id).'/confirmation.txt'))
                : '',
        ];
    }

    private function newConfirmationPhrase(string $toVersion): string
    {
        return 'CAP-NHAT-'.$toVersion.'-'.strtoupper(bin2hex(random_bytes(4)));
    }

    private function safeId(string $id): string
    {
        if (! preg_match('/^[0-9]{14}-[a-f0-9]{10}$/', $id)) {
            throw new RuntimeException('Mã gói cập nhật không hợp lệ.');
        }
        return $id;
    }

    private function stagingPath(string $id): string
    {
        return storage_path('app/updates/staging/'.$id);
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

    private function writeLog(array $log): void
    {
        $directory = storage_path('app/updates/logs');
        File::ensureDirectoryExists($directory, 0775, true);
        File::put($directory.'/'.now()->format('YmdHis').'-'.$log['id'].'.json', json_encode($log, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
