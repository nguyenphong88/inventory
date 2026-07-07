<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class FileSecurity
{
    private const DANGEROUS_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'phtml', 'phar', 'cgi', 'pl', 'py', 'rb',
        'asp', 'aspx', 'jsp', 'js', 'mjs', 'html', 'htm', 'svg', 'xml',
        'exe', 'dll', 'bat', 'cmd', 'com', 'scr', 'vbs', 'ps1', 'sh', 'jar',
        'htaccess', 'user.ini',
    ];

    private const IMAGE_MIMES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
    private const IMPORT_EXTENSIONS = ['csv', 'txt', 'xlsx', 'xls'];
    private const LIBRARY_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'pdf', 'csv', 'txt', 'xlsx', 'xls', 'doc', 'docx', 'zip'];

    public function image(UploadedFile $file, string $field = 'file'): string
    {
        $extension = $this->basic($file, ['png', 'jpg', 'jpeg', 'webp'], $field);
        $image = @getimagesize($file->getRealPath());
        if ($image === false || ! in_array((string) ($image['mime'] ?? ''), ['image/png', 'image/jpeg', 'image/webp'], true)) {
            $this->fail($field, __('ui.upload_security.invalid_image_specific'));
        }

        return $extension;
    }

    public function importFile(UploadedFile $file, string $field = 'file'): string
    {
        $extension = $this->basic($file, self::IMPORT_EXTENSIONS, $field);
        $this->assertKnownSignature($file, $extension, $field);

        return $extension;
    }

    public function libraryFile(UploadedFile $file, string $field = 'files'): string
    {
        $extension = $this->basic($file, self::LIBRARY_EXTENSIONS, $field);
        $this->assertKnownSignature($file, $extension, $field);
        if ($extension === 'zip') {
            $this->inspectZip($file, $field, false);
        }

        return $extension;
    }

    public function patchZip(UploadedFile $file, string $field = 'patch'): void
    {
        $this->basic($file, ['zip'], $field);
        $this->inspectZip($file, $field, true);
    }

    public function warrantyAttachment(UploadedFile $file, string $field = 'attachments'): string
    {
        $extension = $this->basic($file, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'mov', 'webm', 'pdf'], $field);
        if (in_array($extension, ['mp4', 'mov', 'webm'], true)) {
            $mime = (string) $file->getMimeType();
            $allowed = [
                'mp4' => ['video/mp4'],
                'mov' => ['video/quicktime', 'video/mp4'],
                'webm' => ['video/webm'],
            ];
            if (! in_array($mime, $allowed[$extension], true)) {
                $this->fail($field, __('ui.upload_security.invalid_video'));
            }

            return $extension;
        }

        $this->assertKnownSignature($file, $extension, $field);

        return $extension;
    }

    private function basic(UploadedFile $file, array $allowedExtensions, string $field): string
    {
        if (! $file->isValid()) {
            $this->fail($field, __('ui.upload_security.invalid_upload'));
        }

        $original = (string) $file->getClientOriginalName();
        if ($original === '' || preg_match('/[\x00-\x1F\x7F]/', $original)) {
            $this->fail($field, __('ui.upload_security.invalid_filename'));
        }

        $parts = array_values(array_filter(array_map('strtolower', preg_split('/[.\s]+/', $original) ?: [])));
        foreach ($parts as $part) {
            if (in_array($part, self::DANGEROUS_EXTENSIONS, true)) {
                $this->fail($field, __('ui.upload_security.dangerous_extension'));
            }
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        if ($extension === '' || ! in_array($extension, $allowedExtensions, true)) {
            $this->fail($field, __('ui.upload_security.unsupported_extension'));
        }

        if ($file->getSize() <= 0) {
            $this->fail($field, __('ui.upload_security.empty_file'));
        }

        return $extension;
    }

    private function assertKnownSignature(UploadedFile $file, string $extension, string $field): void
    {
        $path = (string) $file->getRealPath();
        $head = (string) file_get_contents($path, false, null, 0, 4096);
        $mime = (string) $file->getMimeType();

        if (in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            $image = @getimagesize($path);
            if ($image === false || ! in_array((string) ($image['mime'] ?? ''), self::IMAGE_MIMES, true)) {
                $this->fail($field, __('ui.upload_security.invalid_image'));
            }
            return;
        }

        if ($extension === 'pdf' && ! str_starts_with($head, '%PDF-')) {
            $this->fail($field, __('ui.upload_security.invalid_pdf'));
        }

        if (in_array($extension, ['xlsx', 'docx'], true)) {
            $this->inspectOfficeZip($file, $field, $extension);
        }

        if (in_array($extension, ['xls', 'doc'], true) && ! str_starts_with($head, "\xD0\xCF\x11\xE0")) {
            $this->fail($field, __('ui.upload_security.invalid_legacy_office'));
        }

        if (in_array($extension, ['csv', 'txt'], true)) {
            if (! str_starts_with($mime, 'text/') && ! in_array($mime, ['application/csv', 'application/vnd.ms-excel', 'application/octet-stream'], true)) {
                $this->fail($field, __('ui.upload_security.invalid_text'));
            }
            $this->scanTextContent($file, $field);
        }
    }

    private function inspectOfficeZip(UploadedFile $file, string $field, string $extension): void
    {
        $zip = new ZipArchive();
        if ($zip->open((string) $file->getRealPath()) !== true) {
            $this->fail($field, __('ui.upload_security.office_open_failed'));
        }

        $required = $extension === 'xlsx' ? 'xl/workbook.xml' : 'word/document.xml';
        $valid = $zip->getFromName('[Content_Types].xml') !== false && $zip->locateName($required) !== false;
        $zip->close();

        if (! $valid) {
            $this->fail($field, __('ui.upload_security.office_structure_invalid'));
        }
    }

    private function inspectZip(UploadedFile $file, string $field, bool $patch): void
    {
        $zip = new ZipArchive();
        if ($zip->open((string) $file->getRealPath()) !== true) {
            $this->fail($field, __('ui.upload_security.zip_open_failed'));
        }

        $totalSize = 0;
        $hasManifest = false;
        $maxEntries = $patch ? 2000 : 500;
        $maxTotalSize = $patch ? 220 * 1024 * 1024 : 100 * 1024 * 1024;

        if ($zip->numFiles > $maxEntries) {
            $zip->close();
            $this->fail($field, __('ui.upload_security.zip_too_many_files'));
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
            if ($name === '' || str_contains($name, "\0") || str_starts_with($name, '/') || str_contains($name, '../')) {
                $zip->close();
                $this->fail($field, __('ui.upload_security.zip_unsafe_path'));
            }

            if (str_ends_with($name, '/')) {
                continue;
            }

            $totalSize += (int) ($stat['size'] ?? 0);
            if ($totalSize > $maxTotalSize) {
                $zip->close();
                $this->fail($field, __('ui.upload_security.zip_too_large'));
            }

            if ($patch) {
                if ($name === 'manifest.json') {
                    $hasManifest = true;
                }
                if ($name !== 'manifest.json' && ! str_starts_with($name, 'payload/')) {
                    $zip->close();
                    $this->fail($field, __('ui.upload_security.patch_unsafe_layout'));
                }
                continue;
            }

            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($extension === '' || ! in_array($extension, self::LIBRARY_EXTENSIONS, true) || in_array($extension, self::DANGEROUS_EXTENSIONS, true)) {
                $zip->close();
                $this->fail($field, __('ui.upload_security.zip_disallowed_file', ['name' => $name]));
            }
        }

        $zip->close();
        if ($patch && ! $hasManifest) {
            $this->fail($field, __('ui.upload_security.patch_missing_manifest'));
        }
    }

    private function scanTextContent(UploadedFile $file, string $field): void
    {
        $content = strtolower((string) file_get_contents((string) $file->getRealPath(), false, null, 0, 2 * 1024 * 1024));
        foreach (['<?php', '<script', 'javascript:', 'data:text/html', 'base64_decode', 'shell_exec', 'system(', 'passthru(', 'proc_open', 'phar://'] as $needle) {
            if (str_contains($content, $needle)) {
                $this->fail($field, __('ui.upload_security.dangerous_content'));
            }
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
