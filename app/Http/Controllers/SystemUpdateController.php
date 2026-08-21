<?php

namespace App\Http\Controllers;

use App\Services\FileSecurity;
use App\Services\PdfRenderer;
use App\Services\SystemUpdateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\HtmlString;
use Illuminate\View\View;
use Throwable;

class SystemUpdateController extends Controller
{
    public function index(Request $request, SystemUpdateService $updates): View
    {
        $staged = null;
        if ($id = $request->query('patch')) {
            try {
                $staged = $updates->staged((string) $id);
            } catch (Throwable $e) {
                session()->flash('error', $e->getMessage());
            }
        }

        return view('system.updates', [
            'currentVersion' => config('inventory.version'),
            'staged' => $staged,
            'history' => $updates->history(),
            'zipAvailable' => class_exists(\ZipArchive::class),
            'pdfWritable' => is_writable(storage_path('app')),
        ]);
    }

    public function maintenance(Request $request): RedirectResponse
    {
        $command = $request->validate([
            'command' => ['required', 'in:clear-all,optimize:clear,cache:clear,config:clear,route:clear,view:clear,optimize'],
        ])['command'];

        try {
            if ($command === 'clear-all') {
                foreach (['optimize:clear', 'cache:clear', 'config:clear', 'route:clear', 'view:clear', 'event:clear'] as $task) {
                    Artisan::call($task);
                }
                $this->deleteBootstrapRuntimeCache();
                $this->resetOpcache();

                return back()->with('success', __('ui.updates.cache_cleared'));
            }

            if ($command === 'optimize') {
                foreach (['optimize:clear', 'cache:clear', 'config:clear', 'route:clear', 'view:clear', 'event:clear'] as $task) {
                    Artisan::call($task);
                }
                $this->deleteBootstrapRuntimeCache();
                $this->resetOpcache();

                return back()->with('success', __('ui.updates.cache_refreshed'));
            }

            Artisan::call($command);
            if ($command === 'config:clear' || $command === 'optimize:clear') {
                $this->deleteBootstrapRuntimeCache();
                $this->resetOpcache();
            }

            return back()->with('success', __('ui.updates.command_ran', ['command' => $command]));
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'maintenance' => __('ui.updates.command_failed', [
                    'command' => $command,
                    'message' => $e->getMessage(),
                ]),
            ]);
        }
    }

    public function pdfTest(PdfRenderer $pdf)
    {
        $html = '<!doctype html><html lang="'.e(app()->getLocale()).'"><head><meta charset="utf-8"><style>@page{size:A4;margin:12mm}body{font-family:DejaVu Sans,sans-serif;font-size:14px}</style></head><body><h1>'.e(__('ui.updates.pdf_test_title')).'</h1><p>'.e(__('ui.updates.pdf_test_ok')).'</p><p>'.now()->format('d/m/Y H:i:s').'</p></body></html>';

        try {
            return $pdf->inline($html, 'kiem-tra-pdf.pdf');
        } catch (Throwable $e) {
            report($e);

            return response($this->pdfDiagnosticHtml($pdf, $e), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'no-store',
            ]);
        }
    }

    public function inspect(Request $request, SystemUpdateService $updates, FileSecurity $security): RedirectResponse
    {
        $request->validate(['patch' => ['required', 'file', 'mimes:zip', 'max:51200']]);
        try {
            $security->patchZip($request->file('patch'), 'patch');
            $staged = $updates->stage($request->file('patch'));

            return redirect()->route('system.updates', ['patch' => $staged['id']])
                ->with('success', __('ui.updates.patch_inspected'));
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['patch' => $e->getMessage()]);
        }
    }

    public function apply(Request $request, SystemUpdateService $updates): RedirectResponse
    {
        $data = $request->validate([
            'patch_id' => ['required', 'string'],
            'current_password' => ['required', 'current_password'],
            'backup_confirmed' => ['accepted'],
            'confirmation_text' => ['required', 'string'],
        ], [
            'current_password.current_password' => __('ui.updates.password_invalid'),
            'backup_confirmed.accepted' => __('ui.updates.backup_required'),
        ]);

        try {
            $expected = $updates->confirmationPhrase($data['patch_id']);
            if (! hash_equals($expected, trim((string) $data['confirmation_text']))) {
                return back()->withErrors(['confirmation_text' => __('ui.updates.confirmation_invalid')]);
            }

            $result = $updates->apply($data['patch_id']);

            return redirect()->route('system.updates')
                ->with('workspace_reopen_url', route('system.updates'))
                ->with('success', __('ui.updates.applied', ['version' => $result['to_version']]));
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('system.updates')
                ->with('workspace_reopen_url', route('system.updates'))
                ->withErrors(['update' => __('ui.updates.failed', ['message' => $e->getMessage()])]);
        }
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

    private function pdfDiagnosticHtml(PdfRenderer $pdf, Throwable $e): HtmlString
    {
        $diagnostics = $pdf->diagnostics();
        $rows = '';
        foreach ($this->flattenDiagnostics($diagnostics) as $key => $value) {
            $rows .= '<tr><th>'.e($key).'</th><td>'.e(is_bool($value) ? ($value ? 'OK' : 'NO') : (string) $value).'</td></tr>';
        }

        $trace = collect($e->getTrace())->take(8)->map(fn (array $item) => [
            'file' => $item['file'] ?? '',
            'line' => $item['line'] ?? '',
            'function' => $item['function'] ?? '',
        ])->values()->all();

        return new HtmlString(
            '<!doctype html><html lang="'.e(app()->getLocale()).'"><head><meta charset="utf-8"><title>'.e(__('ui.updates.pdf_failed_title')).'</title><style>body{font-family:Arial,sans-serif;background:#101827;color:#e5e7eb;padding:24px}h1{color:#fecaca}.panel{background:#172133;border:1px solid #334155;border-radius:10px;padding:16px;margin:16px 0}table{width:100%;border-collapse:collapse}th,td{border-bottom:1px solid #334155;padding:8px;text-align:left;vertical-align:top}th{width:260px;color:#bfdbfe}code,pre{white-space:pre-wrap;background:#0f172a;border:1px solid #334155;border-radius:8px;padding:10px;display:block}.ok{color:#bbf7d0}</style></head><body><h1>'.e(__('ui.updates.pdf_failed_title')).'</h1><div class="panel"><p>'.e(__('ui.updates.pdf_failed_intro')).'</p><p><strong>'.e(__('ui.updates.pdf_error_label')).':</strong></p><code>'.e(get_class($e).': '.$e->getMessage()).'</code></div><div class="panel"><h2>'.e(__('ui.updates.pdf_environment')).'</h2><table>'.$rows.'</table></div><div class="panel"><h2>'.e(__('ui.updates.pdf_trace')).'</h2><pre>'.e(json_encode($trace, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)).'</pre></div></body></html>'
        );
    }

    private function flattenDiagnostics(array $items, string $prefix = ''): array
    {
        $flat = [];
        foreach ($items as $key => $value) {
            $name = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($value)) {
                $flat += $this->flattenDiagnostics($value, $name);
            } else {
                $flat[$name] = $value;
            }
        }

        return $flat;
    }
}
