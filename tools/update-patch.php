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
$safePatchPath = static function (string $path) use ($allowedRoots, $excludedPrefixes, $normalize): string {
    $path = trim($normalize($path), '/');

    if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || preg_match('#^[A-Za-z]:/#', $path)) {
        throw new RuntimeException("Invalid patch path: {$path}");
    }

    $root = strtok($path, '/');
    if (! in_array($root, $allowedRoots, true)) {
        throw new RuntimeException("Disallowed patch root: {$path}");
    }

    if (array_filter($excludedPrefixes, fn (string $prefix) => str_starts_with($path, $prefix))) {
        throw new RuntimeException("Excluded patch path: {$path}");
    }

    if (preg_match('#^public/images/store-logo-custom\.(png|jpe?g|webp)$#i', $path)) {
        throw new RuntimeException("Protected custom logo path: {$path}");
    }

    return $path;
};
$zipEntry = static function (string $entry) use ($normalize): string {
    $entry = preg_replace('#/+#', '/', trim($normalize($entry))) ?: $entry;

    return ltrim($entry, './');
};
$readZipEntry = static function (ZipArchive $zip, string $entry) use ($zipEntry): string|false {
    $entry = $zipEntry($entry);
    $contents = $zip->getFromName($entry);
    if ($contents !== false) {
        return $contents;
    }

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (! is_string($name)) {
            continue;
        }

        $normalized = $zipEntry($name);
        if ($normalized === $entry || str_ends_with($normalized, '/' . $entry)) {
            return $zip->getFromIndex($i);
        }
    }

    return false;
};
$validatePatch = static function (string $zipPath) use ($safePatchPath, $zipEntry, $readZipEntry): array {
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        throw new RuntimeException("Cannot open patch ZIP: {$zipPath}");
    }

    $entries = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $stat = $zip->statIndex($i);
        $rawName = str_replace('\\', '/', trim((string) ($stat['name'] ?? '')));
        $rawName = preg_replace('#/+#', '/', $rawName) ?: $rawName;
        $segments = explode('/', trim($rawName, '/'));
        if ($rawName === '' || str_contains($rawName, "\0") || str_starts_with($rawName, '/') || preg_match('#^[A-Za-z]:/#', $rawName) || in_array('.', $segments, true) || in_array('..', $segments, true)) {
            $zip->close();
            throw new RuntimeException("Unsafe ZIP entry: {$rawName}");
        }

        $name = $zipEntry($rawName);

        if (str_ends_with($name, '/')) {
            continue;
        }

        if ($name !== 'manifest.json' && ! str_starts_with($name, 'payload/')) {
            $zip->close();
            throw new RuntimeException("Patch ZIP contains a file outside manifest/payload: {$name}");
        }

        $entries[$name] = true;
    }

    $manifestRaw = $readZipEntry($zip, 'manifest.json');
    if ($manifestRaw === false) {
        $zip->close();
        throw new RuntimeException('Patch ZIP is missing manifest.json.');
    }

    $manifest = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $manifestRaw) ?? $manifestRaw, true, flags: JSON_THROW_ON_ERROR);
    foreach (['format', 'product', 'from_version', 'to_version', 'php_min', 'files', 'delete'] as $key) {
        if (! array_key_exists($key, $manifest)) {
            $zip->close();
            throw new RuntimeException("Manifest is missing field: {$key}");
        }
    }

    if ((int) $manifest['format'] !== 1 || $manifest['product'] !== 'inventory-management') {
        $zip->close();
        throw new RuntimeException('Manifest format/product is invalid.');
    }

    if (! is_array($manifest['files']) || ! is_array($manifest['delete'])) {
        $zip->close();
        throw new RuntimeException('Manifest files/delete must be arrays.');
    }

    $expectedEntries = ['manifest.json' => true];
    $seenPaths = [];
    foreach ($manifest['files'] as $file) {
        if (! is_array($file) || empty($file['path']) || ! preg_match('/^[a-f0-9]{64}$/i', (string) ($file['sha256'] ?? ''))) {
            $zip->close();
            throw new RuntimeException('Manifest file entry must contain path and a valid sha256.');
        }

        $path = $safePatchPath((string) $file['path']);
        if (isset($seenPaths[$path])) {
            $zip->close();
            throw new RuntimeException("Duplicate manifest file path: {$path}");
        }
        $seenPaths[$path] = true;

        $payloadEntry = 'payload/' . $path;
        $contents = $readZipEntry($zip, $payloadEntry);
        if ($contents === false) {
            $zip->close();
            throw new RuntimeException("Missing payload file: {$path}");
        }

        if (! hash_equals(strtolower((string) $file['sha256']), hash('sha256', $contents))) {
            $zip->close();
            throw new RuntimeException("Checksum mismatch: {$path}");
        }

        $expectedEntries[$payloadEntry] = true;
    }

    foreach ($manifest['delete'] as $path) {
        $safePatchPath((string) $path);
    }

    foreach (array_keys($entries) as $entry) {
        if (! isset($expectedEntries[$entry])) {
            $zip->close();
            throw new RuntimeException("Patch ZIP contains payload not listed in manifest: {$entry}");
        }
    }

    $zip->close();

    return $manifest;
};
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
    $validatePatch($output);
    echo "Patch {$from} -> {$to}: ".count($changed)." changed, ".count($deleted)." deleted -> {$output}\n";
    echo 'SHA-256: '.hash_file('sha256', $output)."\n";
    exit(0);
}

if ($command === 'validate') {
    $path = $argv[2] ?? null;
    if (! $path) {
        fwrite(STDERR, "Usage: php tools/update-patch.php validate PATCH.zip\n");
        exit(1);
    }

    $path = str_replace('\\', '/', $path);
    if (! preg_match('#^([A-Za-z]:)?/#', $path)) {
        $path = $root.'/'.$path;
    }

    try {
        $manifest = $validatePatch($path);
    } catch (Throwable $e) {
        fwrite(STDERR, "Patch validation failed: {$e->getMessage()}\n");
        exit(1);
    }

    echo "Patch validation passed: {$manifest['from_version']} -> {$manifest['to_version']}, ".count($manifest['files'])." files.\n";
    echo 'SHA-256: '.hash_file('sha256', $path)."\n";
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
        try {
            $path = $safePatchPath($path);
        } catch (Throwable $e) {
            fwrite(STDERR, $e->getMessage()."\n");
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
    $validatePatch($output);
    echo "Patch {$from} -> {$to}: ".count($selected)." selected files -> {$output}\n";
    echo 'SHA-256: '.hash_file('sha256', $output)."\n";
    exit(0);
}

fwrite(STDERR, "Commands:\n  php tools/update-patch.php snapshot [VERSION]\n  php tools/update-patch.php build FROM_VERSION OUTPUT.zip [notes.txt]\n  php tools/update-patch.php build-files FROM_VERSION OUTPUT.zip FILE [FILE...]\n  php tools/update-patch.php validate PATCH.zip\n");
exit(1);

