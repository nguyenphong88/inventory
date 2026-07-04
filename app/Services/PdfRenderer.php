<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf as PdfFacade;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Response;
use RuntimeException;

class PdfRenderer
{
    public function make(string $html): PdfDocument
    {
        [$tempDir, $fontDir] = $this->directories();
        $publicPath = $this->publicBasePath();
        config(['dompdf.public_path' => $publicPath]);

        return PdfFacade::loadHTML($html, 'UTF-8')
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'tempDir' => $tempDir,
                'fontDir' => $fontDir,
                'fontCache' => $fontDir,
                'chroot' => [$publicPath, base_path()],
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
            ]);
    }

    public function diagnostics(): array
    {
        $report = [
            'php_version' => PHP_VERSION,
            'extensions' => [
                'dom' => extension_loaded('dom'),
                'mbstring' => extension_loaded('mbstring'),
                'gd' => extension_loaded('gd'),
                'iconv' => extension_loaded('iconv'),
                'zip' => extension_loaded('zip'),
                'fileinfo' => extension_loaded('fileinfo'),
            ],
            'paths' => [
                'base_path' => base_path(),
                'storage_path' => storage_path(),
                'storage_app_writable' => is_writable(storage_path('app')),
                'public_base_path' => $this->publicBasePath(),
                'public_base_exists' => is_dir($this->publicBasePath()),
                'system_temp' => sys_get_temp_dir(),
                'system_temp_writable' => is_writable(sys_get_temp_dir()),
            ],
            'dompdf' => [
                'dompdf_class' => class_exists(\Dompdf\Dompdf::class),
                'wrapper_class' => class_exists(PdfDocument::class),
            ],
        ];

        try {
            [$tempDir, $fontDir] = $this->directories();
            $report['paths']['pdf_temp_dir'] = $tempDir;
            $report['paths']['pdf_temp_writable'] = is_writable($tempDir);
            $report['paths']['pdf_font_dir'] = $fontDir;
            $report['paths']['pdf_font_writable'] = is_writable($fontDir);
        } catch (\Throwable $e) {
            $report['directory_error'] = $e->getMessage();
        }

        return $report;
    }

    private function directories(): array
    {
        $tempDir = storage_path('app/dompdf/temp');
        $fontDir = storage_path('app/dompdf/fonts');

        try {
            File::ensureDirectoryExists($tempDir, 0775, true);
            File::ensureDirectoryExists($fontDir, 0775, true);
        } catch (\Throwable) {
            $tempDir = $fontDir = '';
        }
        if (! $tempDir || ! is_writable($tempDir) || ! is_writable($fontDir)) {
            $fallback = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'inventory-dompdf-'.substr(sha1(base_path()), 0, 12);
            $tempDir = $fallback.DIRECTORY_SEPARATOR.'temp';
            $fontDir = $fallback.DIRECTORY_SEPARATOR.'fonts';
            File::ensureDirectoryExists($tempDir, 0775, true);
            File::ensureDirectoryExists($fontDir, 0775, true);
        }
        if (! is_writable($tempDir) || ! is_writable($fontDir)) {
            throw new RuntimeException('Khong tim thay thu muc tam co quyen ghi de tao PDF.');
        }

        return [$tempDir, $fontDir];
    }

    private function publicBasePath(): string
    {
        $candidates = array_filter([
            env('APP_PUBLIC_PATH'),
            base_path('public'),
            $_SERVER['DOCUMENT_ROOT'] ?? null,
            dirname(base_path()),
            base_path(),
        ], fn ($path) => is_string($path) && $path !== '');

        foreach ($candidates as $path) {
            $real = realpath($path);
            if ($real && is_dir($real)) {
                return $real;
            }
        }

        return base_path();
    }

    public function inline(string $html, string $filename): Response
    {
        $content = $this->make($html)->output();
        if ($content === '') {
            throw new RuntimeException('Trinh tao PDF khong tra ve du lieu.');
        }

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.str_replace('"', '', $filename).'"',
            'Content-Length' => (string) strlen($content),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
