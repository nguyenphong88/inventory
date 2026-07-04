<?php

if (! class_exists(ZipArchive::class)) {
    fwrite(STDERR, "PHP ZipArchive is required.\n");
    exit(1);
}

$root = dirname(__DIR__);
$command = $argv[1] ?? null;
$allowedRoots = ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes'];
$excludedPrefixes = ['storage/', 'vendor/', 'node_modules/', 'public/uploads/', 'bootstrap/cache/', '.git/'];

$normalize = static fn (string $path): string => str_replace('\\', '/', $path);
$files = static function () use ($root, $allowedRoots, $excludedPrefixes, $normalize): array {
    $result = [];
    foreach ($allowedRoots as $directory) {
        $base = $root.DIRECTORY_SEPARATOR.$directory;
        if (! is_dir($base)) {
            continue;
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $relative = ltrim($normalize(substr($file->getPathname(), strlen($root))), '/');
            if (array_filter($excludedPrefixes, fn (string $prefix) => str_starts_with($relative, $prefix))) {
                continue;
            }
            if (preg_match('#^public/images/store-logo-custom\.(png|jpe?g|webp)$#i', $relative)) {
                continue;
            }
            $result[$relative] = [
                'sha256' => hash_file('sha256', $file->getPathname()),
                'size' => $file->getSize(),
            ];
        }
    }
    ksort($result);
    return $result;
};

$version = static function () use ($root): string {
    $contents = (string) file_get_contents($root.'/config/inventory.php');
    if (! preg_match("/'version'\\s*=>\\s*'([^']+)'/", $contents, $matches)) {
        throw new RuntimeException('Cannot read version from config/inventory.php.');
    }
    return $matches[1];
};

if ($command === 'snapshot') {
    $current = $version();
    $requested = $argv[2] ?? $current;
    if ($requested !== $current) {
        fwrite(STDERR, "Requested version {$requested} does not match config version {$current}.\n");
        exit(1);
    }
    $directory = $root.'/storage/app/update-baselines';
    if (! is_dir($directory)) {
        mkdir($directory, 0775, true);
    }
    $snapshot = [
        'format' => 1,
        'product' => 'inventory-management',
        'version' => $current,
        'created_at' => date(DATE_ATOM),
        'files' => $files(),
    ];
    $path = $directory.'/'.$current.'.json';
    file_put_contents($path, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo "Snapshot {$current}: ".count($snapshot['files'])." files -> {$path}\n";
    exit(0);
}

if ($command === 'build') {
    $from = $argv[2] ?? null;
    $output = $argv[3] ?? null;
    if (! $from || ! $output) {
        fwrite(STDERR, "Usage: php tools/update-patch.php build FROM_VERSION OUTPUT.zip [notes.txt]\n");
        exit(1);
    }
    $to = $version();
    if (version_compare($to, $from, '<=')) {
        fwrite(STDERR, "Target version {$to} must be newer than {$from}.\n");
        exit(1);
    }
    $baselinePath = $root.'/storage/app/update-baselines/'.$from.'.json';
    if (! is_file($baselinePath)) {
        fwrite(STDERR, "Missing baseline snapshot: {$baselinePath}\n");
        exit(1);
    }
    $baseline = json_decode((string) file_get_contents($baselinePath), true, flags: JSON_THROW_ON_ERROR);
    $current = $files();
    $changed = [];
    foreach ($current as $path => $metadata) {
        if (! isset($baseline['files'][$path]) || ! hash_equals($baseline['files'][$path]['sha256'], $metadata['sha256'])) {
            $changed[$path] = $metadata;
        }
    }
    $deleted = array_values(array_diff(array_keys($baseline['files']), array_keys($current)));
    sort($deleted);
    $notes = [];
    if (! empty($argv[4]) && is_file($argv[4])) {
        $notes = array_values(array_filter(array_map('trim', file($argv[4]))));
    }
    $manifest = [
        'format' => 1,
        'product' => 'inventory-management',
        'from_version' => $from,
        'to_version' => $to,
        'php_min' => '8.2.0',
        'created_at' => date(DATE_ATOM),
        'run_migrations' => (bool) array_filter(array_keys($changed), fn (string $path) => str_starts_with($path, 'database/migrations/')),
        'notes' => $notes,
        'files' => array_map(fn (string $path, array $metadata) => ['path' => $path] + $metadata, array_keys($changed), array_values($changed)),
        'delete' => $deleted,
    ];
    $output = str_replace('\\', '/', $output);
    if (! preg_match('#^([A-Za-z]:)?/#', $output)) {
        $output = $root.'/'.$output;
    }
    if (! is_dir(dirname($output))) {
        mkdir(dirname($output), 0775, true);
    }
    $zip = new ZipArchive();
    if ($zip->open($output, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        fwrite(STDERR, "Cannot create {$output}\n");
        exit(1);
    }
    $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    foreach (array_keys($changed) as $path) {
        $zip->addFile($root.'/'.$path, 'payload/'.$path);
    }
    $zip->close();
    echo "Patch {$from} -> {$to}: ".count($changed)." changed, ".count($deleted)." deleted -> {$output}\n";
    echo 'SHA-256: '.hash_file('sha256', $output)."\n";
    exit(0);
}

if ($command === 'build-files') {
    $from = $argv[2] ?? null;
    $output = $argv[3] ?? null;
    $paths = array_slice($argv, 4);
    if (! $from || ! $output || $paths === []) {
        fwrite(STDERR, "Usage: php tools/update-patch.php build-files FROM_VERSION OUTPUT.zip FILE [FILE...]\n");
        exit(1);
    }
    $to = $version();
    if (version_compare($to, $from, '<=')) {
        fwrite(STDERR, "Target version {$to} must be newer than {$from}.\n");
        exit(1);
    }

    $selected = [];
    foreach ($paths as $path) {
        $path = trim($normalize($path), '/');
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || ! in_array(strtok($path, '/'), $allowedRoots, true)) {
            fwrite(STDERR, "Invalid patch path: {$path}\n");
            exit(1);
        }
        if (array_filter($excludedPrefixes, fn (string $prefix) => str_starts_with($path, $prefix))) {
            fwrite(STDERR, "Excluded patch path: {$path}\n");
            exit(1);
        }
        $absolute = $root.'/'.$path;
        if (! is_file($absolute)) {
            fwrite(STDERR, "Missing file: {$path}\n");
            exit(1);
        }
        $selected[$path] = [
            'sha256' => hash_file('sha256', $absolute),
            'size' => filesize($absolute),
        ];
    }
    ksort($selected);

    $manifest = [
        'format' => 1,
        'product' => 'inventory-management',
        'from_version' => $from,
        'to_version' => $to,
        'php_min' => '8.2.0',
        'created_at' => date(DATE_ATOM),
        'run_migrations' => (bool) array_filter(array_keys($selected), fn (string $path) => str_starts_with($path, 'database/migrations/')),
        'notes' => [],
        'files' => array_map(fn (string $path, array $metadata) => ['path' => $path] + $metadata, array_keys($selected), array_values($selected)),
        'delete' => [],
    ];

    $output = str_replace('\\', '/', $output);
    if (! preg_match('#^([A-Za-z]:)?/#', $output)) {
        $output = $root.'/'.$output;
    }
    if (! is_dir(dirname($output))) {
        mkdir(dirname($output), 0775, true);
    }
    $zip = new ZipArchive();
    if ($zip->open($output, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        fwrite(STDERR, "Cannot create {$output}\n");
        exit(1);
    }
    $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    foreach (array_keys($selected) as $path) {
        $zip->addFile($root.'/'.$path, 'payload/'.$path);
    }
    $zip->close();
    echo "Patch {$from} -> {$to}: ".count($selected)." selected files -> {$output}\n";
    echo 'SHA-256: '.hash_file('sha256', $output)."\n";
    exit(0);
}

fwrite(STDERR, "Commands:\n  php tools/update-patch.php snapshot [VERSION]\n  php tools/update-patch.php build FROM_VERSION OUTPUT.zip [notes.txt]\n  php tools/update-patch.php build-files FROM_VERSION OUTPUT.zip FILE [FILE...]\n");
exit(1);

