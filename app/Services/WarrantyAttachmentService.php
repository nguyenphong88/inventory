<?php

namespace App\Services;

use App\Models\WarrantyCase;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class WarrantyAttachmentService
{
    public function save(Request $request, WarrantyCase $case, string $stage): void
    {
        $provider = (string) config('inventory.warranty_storage_provider', 'local');

        foreach ($request->file('attachments', []) as $file) {
            $stored = in_array($provider, ['dropbox', 'box'], true) ? $this->cloud($file, $provider, $case) : null;
            $stored ??= $this->local($file);

            $case->attachments()->create([
                'uploaded_by' => $request->user()->id,
                'stage' => $stage,
                'storage_provider' => $stored['provider'],
                'original_name' => $file->getClientOriginalName(),
                'path' => $stored['path'],
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        if ($request->filled('external_url')) {
            $case->attachments()->create([
                'uploaded_by' => $request->user()->id,
                'stage' => $stage,
                'storage_provider' => $request->input('external_provider', 'external'),
                'original_name' => $request->input('external_label') ?: __('ui.warranty_attachments.external_link'),
                'path' => $request->input('external_url'),
            ]);
        }
    }

    private function local(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $name = uniqid('warranty-', true).($ext ? '.'.$ext : '');
        $relative = 'uploads/warranty/'.$name;
        File::ensureDirectoryExists(public_path('uploads/warranty'));
        $file->move(public_path('uploads/warranty'), $name);

        return ['provider' => 'local', 'path' => $relative];
    }

    private function cloud(UploadedFile $file, string $provider, WarrantyCase $case): ?array
    {
        $settings = DB::table('settings')
            ->whereIn('key', [
                "warranty_{$provider}_access_token",
                "warranty_{$provider}_refresh_token",
                "warranty_{$provider}_expires_at",
                "warranty_{$provider}_client_id",
                "warranty_{$provider}_client_secret",
                'warranty_dropbox_folder',
                'warranty_box_folder_id',
            ])
            ->pluck('value', 'key');

        $token = $this->token($provider, $settings);
        if (! $token) {
            return null;
        }

        try {
            return $provider === 'dropbox'
                ? $this->dropbox($file, $token, $case, (string) ($settings['warranty_dropbox_folder'] ?? '/Inventory-Warranty'))
                : $this->box($file, $token, (string) ($settings['warranty_box_folder_id'] ?? '0'));
        } catch (\Throwable) {
            return null;
        }
    }

    private function token(string $provider, $settings): ?string
    {
        try {
            $access = ! empty($settings["warranty_{$provider}_access_token"])
                ? Crypt::decryptString($settings["warranty_{$provider}_access_token"])
                : null;
        } catch (\Throwable) {
            $access = null;
        }

        $expires = $settings["warranty_{$provider}_expires_at"] ?? null;
        if (! $access || ! $expires || now()->addMinute()->lt(Carbon::parse($expires))) {
            return $access;
        }

        try {
            $refresh = Crypt::decryptString((string) $settings["warranty_{$provider}_refresh_token"]);
            $secret = Crypt::decryptString((string) $settings["warranty_{$provider}_client_secret"]);
        } catch (\Throwable) {
            return $access;
        }

        $url = $provider === 'dropbox' ? 'https://api.dropboxapi.com/oauth2/token' : 'https://api.box.com/oauth2/token';
        $response = Http::asForm()->post($url, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refresh,
            'client_id' => $settings["warranty_{$provider}_client_id"] ?? '',
            'client_secret' => $secret,
        ]);

        if (! $response->successful()) {
            return $access;
        }

        $access = (string) $response->json('access_token');
        DB::table('settings')->updateOrInsert(
            ['key' => "warranty_{$provider}_access_token"],
            ['value' => Crypt::encryptString($access), 'created_at' => now(), 'updated_at' => now()]
        );

        if ($response->json('refresh_token')) {
            DB::table('settings')->updateOrInsert(
                ['key' => "warranty_{$provider}_refresh_token"],
                ['value' => Crypt::encryptString((string) $response->json('refresh_token')), 'created_at' => now(), 'updated_at' => now()]
            );
        }

        DB::table('settings')->updateOrInsert(
            ['key' => "warranty_{$provider}_expires_at"],
            ['value' => now()->addSeconds((int) $response->json('expires_in', 3600))->toIso8601String(), 'created_at' => now(), 'updated_at' => now()]
        );

        return $access;
    }

    private function dropbox(UploadedFile $file, string $token, WarrantyCase $case, string $folder): array
    {
        $path = rtrim('/'.trim($folder, '/'), '/').'/'.$case->code.'-'.uniqid().'-'.$file->getClientOriginalName();
        $upload = Http::withToken($token)
            ->withHeaders([
                'Dropbox-API-Arg' => json_encode(['path' => $path, 'mode' => 'add', 'autorename' => true]),
                'Content-Type' => 'application/octet-stream',
            ])
            ->withBody(file_get_contents($file->getRealPath()), 'application/octet-stream')
            ->post('https://content.dropboxapi.com/2/files/upload');

        $upload->throw();
        $actual = $upload->json('path_lower', $path);
        $link = Http::withToken($token)->post('https://api.dropboxapi.com/2/sharing/create_shared_link_with_settings', ['path' => $actual]);

        if (! $link->successful()) {
            $links = Http::withToken($token)->post('https://api.dropboxapi.com/2/sharing/list_shared_links', ['path' => $actual, 'direct_only' => true]);
            $url = $links->json('links.0.url');
        } else {
            $url = $link->json('url');
        }

        return ['provider' => 'dropbox', 'path' => $url ?: 'https://www.dropbox.com/home'.$actual];
    }

    private function box(UploadedFile $file, string $token, string $folderId): array
    {
        $upload = Http::withToken($token)
            ->attach('attributes', json_encode(['name' => uniqid().'-'.$file->getClientOriginalName(), 'parent' => ['id' => $folderId]]), 'attributes.json', ['Content-Type' => 'application/json'])
            ->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
            ->post('https://upload.box.com/api/2.0/files/content');

        $upload->throw();
        $id = $upload->json('entries.0.id');
        $shared = Http::withToken($token)->put("https://api.box.com/2.0/files/{$id}", ['shared_link' => ['access' => 'open']]);
        $shared->throw();

        return ['provider' => 'box', 'path' => $shared->json('shared_link.url')];
    }
}
