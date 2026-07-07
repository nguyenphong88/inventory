<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WarrantyCloudController extends Controller
{
    private const PROVIDERS = [
        'dropbox' => ['authorize' => 'https://www.dropbox.com/oauth2/authorize', 'token' => 'https://api.dropboxapi.com/oauth2/token'],
        'box' => ['authorize' => 'https://account.box.com/api/oauth2/authorize', 'token' => 'https://api.box.com/oauth2/token'],
    ];

    public function connect(Request $request, string $provider): RedirectResponse
    {
        abort_unless(isset(self::PROVIDERS[$provider]), 404);

        [$clientId] = $this->credentials($provider);
        if (! $clientId) {
            return back()->withErrors(['cloud' => __('ui.warranty_cases.cloud_missing_app_id', ['provider' => $this->providerName($provider)])]);
        }

        $state = Str::random(48);
        $request->session()->put("warranty_cloud_state.{$provider}", $state);
        $query = [
            'client_id' => $clientId,
            'response_type' => 'code',
            'redirect_uri' => route('warranty-cloud.callback', $provider),
            'state' => $state,
        ];
        if ($provider === 'dropbox') {
            $query['token_access_type'] = 'offline';
        }

        return redirect(self::PROVIDERS[$provider]['authorize'] . '?' . http_build_query($query));
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(isset(self::PROVIDERS[$provider]), 404);
        abort_unless(hash_equals((string) $request->session()->pull("warranty_cloud_state.{$provider}"), (string) $request->query('state')), 419);

        if ($request->filled('error')) {
            return redirect()->route('settings.edit')->withErrors(['cloud' => __('ui.warranty_cases.cloud_cancelled')]);
        }

        [$clientId, $clientSecret] = $this->credentials($provider);
        $response = Http::asForm()->post(self::PROVIDERS[$provider]['token'], [
            'grant_type' => 'authorization_code',
            'code' => $request->query('code'),
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => route('warranty-cloud.callback', $provider),
        ]);

        if (! $response->successful()) {
            return redirect()->route('settings.edit')->withErrors([
                'cloud' => __('ui.warranty_cases.cloud_connect_failed', [
                    'provider' => $this->providerName($provider),
                    'message' => $response->json('error_description', $response->body()),
                ]),
            ]);
        }

        $tokens = $response->json();
        $this->put("warranty_{$provider}_access_token", Crypt::encryptString((string) $tokens['access_token']));
        if (! empty($tokens['refresh_token'])) {
            $this->put("warranty_{$provider}_refresh_token", Crypt::encryptString((string) $tokens['refresh_token']));
        }
        if (! empty($tokens['expires_in'])) {
            $this->put("warranty_{$provider}_expires_at", now()->addSeconds((int) $tokens['expires_in'])->toIso8601String());
        }
        $this->put("warranty_{$provider}_connected_at", now()->toIso8601String());
        ActivityLogger::record('warranty_cloud.connected', $provider, null, ['connected_at' => now()->toIso8601String()]);

        return redirect()->route('settings.edit')->with('success', __('ui.warranty_cases.cloud_connected', ['provider' => $this->providerName($provider)]));
    }

    public function disconnect(string $provider): RedirectResponse
    {
        abort_unless(isset(self::PROVIDERS[$provider]), 404);
        DB::table('settings')
            ->whereIn('key', [
                "warranty_{$provider}_access_token",
                "warranty_{$provider}_refresh_token",
                "warranty_{$provider}_expires_at",
                "warranty_{$provider}_connected_at",
            ])
            ->delete();
        ActivityLogger::record('warranty_cloud.disconnected', $provider, null, null);

        return back()->with('success', __('ui.warranty_cases.cloud_disconnected', ['provider' => $this->providerName($provider)]));
    }

    private function credentials(string $provider): array
    {
        $settings = DB::table('settings')
            ->whereIn('key', ["warranty_{$provider}_client_id", "warranty_{$provider}_client_secret"])
            ->pluck('value', 'key');
        $secret = $settings["warranty_{$provider}_client_secret"] ?? null;
        try {
            $secret = $secret ? Crypt::decryptString($secret) : null;
        } catch (\Throwable) {
        }

        return [$settings["warranty_{$provider}_client_id"] ?? null, $secret];
    }

    private function put(string $key, string $value): void
    {
        DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function providerName(string $provider): string
    {
        return ucfirst($provider);
    }
}
