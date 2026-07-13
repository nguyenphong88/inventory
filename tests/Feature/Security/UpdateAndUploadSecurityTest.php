<?php

namespace Tests\Feature\Security;

use App\Services\FileSecurity;
use App\Services\SystemUpdateService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class UpdateAndUploadSecurityTest extends TestCase
{
    /** @var array<int, string> */
    private array $temporaryPaths = [];

    /** @var array<int, string> */
    private array $stagingIds = [];

    protected function tearDown(): void
    {
        foreach ($this->stagingIds as $id) {
            File::deleteDirectory(storage_path('app/updates/staging/'.$id));
        }

        foreach ($this->temporaryPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_valid_patch_with_utf8_bom_manifest_can_be_inspected_and_staged(): void
    {
        $contents = "<?php\n\nreturn ['security_test' => true];\n";
        $manifest = $this->manifest([
            ['path' => 'config/security-test.php', 'sha256' => hash('sha256', $contents)],
        ]);
        $upload = $this->patchUpload([
            'manifest.json' => "\xEF\xBB\xBF".json_encode($manifest, JSON_THROW_ON_ERROR),
            'payload/config/security-test.php' => $contents,
        ]);

        app(FileSecurity::class)->patchZip($upload);
        $staged = app(SystemUpdateService::class)->stage($upload);
        $this->stagingIds[] = $staged['id'];

        $this->assertSame('1.10.998', $staged['manifest']['to_version']);
        $this->assertSame(1, $staged['file_count']);
        $this->assertFileExists(storage_path('app/updates/staging/'.$staged['id'].'/payload/config/security-test.php'));
        $this->assertFileDoesNotExist(base_path('config/security-test.php'));
    }

    public function test_patch_with_invalid_checksum_is_rejected_and_staging_is_cleaned(): void
    {
        $contents = 'expected contents';
        $upload = $this->patchUpload([
            'manifest.json' => json_encode($this->manifest([
                ['path' => 'config/security-test.php', 'sha256' => str_repeat('0', 64)],
            ]), JSON_THROW_ON_ERROR),
            'payload/config/security-test.php' => $contents,
        ]);

        app(FileSecurity::class)->patchZip($upload);

        $this->expectException(RuntimeException::class);
        app(SystemUpdateService::class)->stage($upload);
    }

    public function test_patch_rejects_files_outside_manifest_and_payload_layout(): void
    {
        $upload = $this->patchUpload([
            'manifest.json' => json_encode($this->manifest(), JSON_THROW_ON_ERROR),
            'README.txt' => 'unexpected file',
        ]);

        $this->expectException(ValidationException::class);
        app(FileSecurity::class)->patchZip($upload);
    }

    public function test_patch_zip_rejects_traversal_and_unsafe_backslash_entries(): void
    {
        foreach (['payload/../outside.php', '..\\outside.php'] as $unsafeEntry) {
            $upload = $this->patchUpload([
                'manifest.json' => json_encode($this->manifest(), JSON_THROW_ON_ERROR),
                $unsafeEntry => '<?php echo "unsafe";',
            ]);

            try {
                app(FileSecurity::class)->patchZip($upload);
                $this->fail('Unsafe ZIP entry was accepted: '.$unsafeEntry);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('patch', $exception->errors());
            }
        }
    }

    public function test_manifest_rejects_traversal_backslashes_and_protected_paths(): void
    {
        $paths = [
            '../config/unsafe.php',
            'app/../../.env',
            'app\\..\\.env',
            '.env',
            'storage/app/unsafe.php',
            'vendor/package/unsafe.php',
            'public/uploads/unsafe.txt',
            'composer.json',
        ];

        foreach ($paths as $path) {
            $contents = 'security-test';
            $normalized = str_replace('\\', '/', $path);
            $upload = $this->patchUpload([
                'manifest.json' => json_encode($this->manifest([
                    ['path' => $path, 'sha256' => hash('sha256', $contents)],
                ]), JSON_THROW_ON_ERROR),
                'payload/'.$normalized => $contents,
            ]);

            try {
                app(SystemUpdateService::class)->stage($upload);
                $this->fail('Unsafe manifest path was accepted: '.$path);
            } catch (RuntimeException $exception) {
                $this->assertNotSame('', $exception->getMessage());
            }
        }
    }

    public function test_failed_update_restores_asset_in_separate_public_web_root(): void
    {
        $relative = 'public/css/app.css';
        $sourcePath = base_path($relative);
        $originalContents = (string) File::get($sourcePath);
        $updatedContents = $originalContents."\n/* updater rollback security test */\n";
        $publicRoot = storage_path('framework/testing/updater-public-'.bin2hex(random_bytes(5)));
        $mirroredPath = $publicRoot.'/css/app.css';
        $originalPublicPath = public_path();
        File::ensureDirectoryExists(dirname($mirroredPath), 0775, true);
        File::put($mirroredPath, $originalContents);

        $manifest = [
            'format' => 1,
            'product' => 'inventory-management',
            'from_version' => (string) config('inventory.version'),
            'to_version' => '99.0.0',
            'php_min' => '8.2.0',
            'files' => [[
                'path' => $relative,
                'sha256' => hash('sha256', $updatedContents),
            ]],
            'delete' => [],
            'run_migrations' => false,
        ];
        $upload = $this->patchUpload([
            'manifest.json' => json_encode($manifest, JSON_THROW_ON_ERROR),
            'payload/'.$relative => $updatedContents,
        ]);
        $staged = app(SystemUpdateService::class)->stage($upload);
        $this->stagingIds[] = $staged['id'];

        try {
            app()->usePublicPath($publicRoot);

            try {
                app(SystemUpdateService::class)->apply($staged['id']);
                $this->fail('Update without the target version file unexpectedly succeeded.');
            } catch (RuntimeException $exception) {
                $this->assertNotSame('', $exception->getMessage());
            }

            $this->assertSame($originalContents, (string) File::get($sourcePath));
            $this->assertSame($originalContents, (string) File::get($mirroredPath));
        } finally {
            app()->usePublicPath($originalPublicPath);
            File::put($sourcePath, $originalContents);
            File::deleteDirectory($publicRoot);
        }
    }

    public function test_fake_image_pdf_and_injected_text_uploads_are_rejected(): void
    {
        $security = app(FileSecurity::class);
        $cases = [
            ['fake.png', '<?php echo "not an image";', fn (UploadedFile $file) => $security->image($file)],
            ['fake.pdf', '<html>not a PDF</html>', fn (UploadedFile $file) => $security->libraryFile($file)],
            ['inject.txt', "normal text\n<script>alert(1)</script>", fn (UploadedFile $file) => $security->libraryFile($file)],
        ];

        foreach ($cases as [$name, $contents, $validate]) {
            $upload = $this->uploadedFile($name, $contents);

            try {
                $validate($upload);
                $this->fail('Disguised or injected upload was accepted: '.$name);
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
    }

    public function test_library_zip_containing_server_side_script_is_rejected(): void
    {
        $upload = $this->zipUpload('library.zip', [
            'safe/readme.txt' => 'safe',
            'assets/backdoor.php' => '<?php echo "unsafe";',
        ]);

        $this->expectException(ValidationException::class);
        app(FileSecurity::class)->libraryFile($upload);
    }

    /** @param array<int, array{path: string, sha256: string}> $files */
    private function manifest(array $files = []): array
    {
        return [
            'format' => 1,
            'product' => 'inventory-management',
            'from_version' => '1.10.997',
            'to_version' => '1.10.998',
            'php_min' => '8.2.0',
            'files' => $files,
            'delete' => [],
            'run_migrations' => false,
        ];
    }

    /** @param array<string, string> $entries */
    private function patchUpload(array $entries): UploadedFile
    {
        return $this->zipUpload('security-patch.zip', $entries);
    }

    /** @param array<string, string> $entries */
    private function zipUpload(string $name, array $entries): UploadedFile
    {
        $path = $this->temporaryPath('zip');
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);

        foreach ($entries as $entry => $contents) {
            $this->assertTrue($zip->addFromString($entry, $contents));
        }

        $zip->close();

        return new UploadedFile($path, $name, 'application/zip', null, true);
    }

    private function uploadedFile(string $name, string $contents): UploadedFile
    {
        $path = $this->temporaryPath(pathinfo($name, PATHINFO_EXTENSION));
        file_put_contents($path, $contents);

        return new UploadedFile($path, $name, null, null, true);
    }

    private function temporaryPath(string $extension): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'inventory-security-'.bin2hex(random_bytes(8)).'.'.$extension;
        $this->temporaryPaths[] = $path;

        return $path;
    }
}
