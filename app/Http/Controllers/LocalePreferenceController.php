<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocalePreferenceController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'in:en,vi'],
            'return_to' => ['nullable', 'string', 'max:2000'],
        ]);

        $request->session()->put('ui_locale', $data['locale']);

        $target = $this->safeReturnUrl($data['return_to'] ?? null, $request);

        return redirect()->to($target);
    }

    private function safeReturnUrl(?string $url, Request $request): string
    {
        if (! is_string($url) || $url === '') {
            return route('dashboard');
        }

        $target = parse_url($url);
        $current = parse_url(url('/'));
        $targetPath = $target['path'] ?? '';
        $basePath = rtrim($current['path'] ?? '', '/');

        if (($target['scheme'] ?? null) !== ($current['scheme'] ?? null)
            || ($target['host'] ?? null) !== ($current['host'] ?? null)
            || ($target['port'] ?? null) !== ($current['port'] ?? null)
            || ! str_starts_with($targetPath, $basePath.'/')) {
            return route('dashboard');
        }

        return $url;
    }
}
