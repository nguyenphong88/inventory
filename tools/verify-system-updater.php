<?php

use App\Services\SystemUpdateService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! class_exists(ZipArchive::class)) {
    throw new RuntimeException('ZipArchive is required for updater verification.');
}

$service = app(SystemUpdateService::class);
$temp = storage_path('app/updater-verification');
File::deleteDirectory($temp);
File::ensureDirectoryExists($temp, 0775, true);

$makePatch = function (string $name, string $path, string $contents) use ($temp): string {
    $zipPath = $temp.'/'.$name.'.zip';
    $manifest = [
        'format' => 1,
        'product' => 'inventory-management',
        'from_version' => config('inventory.version'),
        'to_version' => '99.0.0',
        'php_min' => '8.2.0',
        'run_migrations' => false,
        'notes' => ['Updater verification'],
        'files' => [['path' => $path, 'sha256' => hash('sha256', $contents), 'size' => strlen($contents)]],
        'delete' => [],
    ];
    $zip = new ZipArchive();
    $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $zip->addFromString('payload/'.$path, $contents);
    $zip->close();
    return $zipPath;
};

try {
    $valid = $makePatch('valid', 'resources/views/system/updater-verification.blade.php', 'verification');
    $staged = $service->stage(new UploadedFile($valid, 'valid.zip', 'application/zip', null, true));
    if ($staged['file_count'] !== 1 || is_file(base_path('resources/views/system/updater-verification.blade.php'))) {
        throw new RuntimeException('Inspect phase unexpectedly changed application files.');
    }
    File::deleteDirectory(storage_path('app/updates/staging/'.$staged['id']));

    foreach (['.env', '../outside.php', 'public/uploads/customer-file.php', 'public/images/store-logo-custom.png'] as $index => $unsafe) {
        $path = $makePatch('unsafe-'.$index, $unsafe, 'unsafe');
        try {
            $service->stage(new UploadedFile($path, 'unsafe.zip', 'application/zip', null, true));
            throw new RuntimeException("Unsafe patch path was accepted: {$unsafe}");
        } catch (RuntimeException $e) {
            if (str_starts_with($e->getMessage(), 'Unsafe patch path was accepted')) {
                throw $e;
            }
        }
    }
} finally {
    File::deleteDirectory($temp);
}

echo "System updater verification passed: valid patch staged, protected paths rejected.\n";

