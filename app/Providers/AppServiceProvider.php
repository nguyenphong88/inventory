<?php

namespace App\Providers;

use App\Models\UserNotification;
use App\Services\SystemNotificationService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if ((bool) config('session.secure') || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $this->syncPublicAssetsForSplitWebroot();

        Paginator::defaultView('pagination::default');
        Paginator::defaultSimpleView('pagination::simple-default');

        if ($this->tableExists('settings')) {
            $settings = DB::table('settings')->pluck('value', 'key');
            $localeCandidate = $settings['app_locale'] ?? 'en';
            $locale = in_array($localeCandidate, ['en', 'vi'], true)
                ? $localeCandidate
                : 'en';
            $currencySuffix = trim((string) ($settings['currency_suffix'] ?? config('inventory.currency_suffix')));
            if (
                $currencySuffix === ''
                || str_contains($currencySuffix, 'Ã')
                || str_contains($currencySuffix, 'Ä')
                || str_contains($currencySuffix, 'ï¿½')
                || str_contains($currencySuffix, '�')
            ) {
                $currencySuffix = html_entity_decode('&#273;', ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            config([
                'inventory.low_stock_quantity' => (int) ($settings['inventory_alert_quantity'] ?? config('inventory.low_stock_quantity')),
                'inventory.stock_age_warning_days' => (int) ($settings['inventory_alert_days'] ?? config('inventory.stock_age_warning_days')),
                'inventory.vat_enabled' => ($settings['vat_enabled'] ?? '0') === '1',
                'inventory.used_goods_enabled' => ($settings['used_new_enabled'] ?? '0') === '1',
                'inventory.warehouses_enabled' => ($settings['warehouses_enabled'] ?? '0') === '1',
                'inventory.sale_fulfillment_mode' => in_array(
                    $settings['sale_fulfillment_mode'] ?? 'direct',
                    ['direct', 'warehouse'],
                    true
                ) ? ($settings['sale_fulfillment_mode'] ?? 'direct') : 'direct',
                'inventory.equipment_usage_enabled' => ($settings['equipment_usage_enabled'] ?? '0') === '1',
                'inventory.shipping_enabled' => ($settings['shipping_enabled'] ?? '1') === '1',
                'inventory.internal_chat_enabled' => ($settings['internal_chat_enabled'] ?? '0') === '1',
                'inventory.accounting_enabled' => ($settings['accounting_enabled'] ?? '0') === '1',
                'inventory.warranty_management_enabled' => ($settings['warranty_management_enabled'] ?? '1') === '1',
                'inventory.warranty_storage_provider' => $settings['warranty_storage_provider'] ?? 'local',
                'inventory.warranty_cloud_folder_url' => $settings['warranty_cloud_folder_url'] ?? null,
                'inventory.store_logo' => $settings['store_logo'] ?? 'images/store-logo.png',
                'inventory.store_name' => $settings['store_name'] ?? 'Inventory',
                'inventory.system_default_warehouse_id' => (int) ($settings['system_default_warehouse_id'] ?? 0),
                'inventory.login_background' => $settings['login_background'] ?? null,
                'inventory.currency' => $settings['currency_code'] ?? config('inventory.currency'),
                'inventory.currency_suffix' => $currencySuffix,
                'app.locale' => $locale,
                'inventory.app_locale' => $locale,
            ]);
            app()->setLocale($locale);
        }

        View::composer('layouts.app', function ($view): void {
            $internalChatEnabled = config('inventory.internal_chat_enabled');
            if ($this->tableExists('settings')) {
                $internalChatEnabled = DB::table('settings')
                    ->where('key', 'internal_chat_enabled')
                    ->value('value') === '1';
            }

            if (! auth()->check() || ! $this->tableExists('user_notifications')) {
                $view->with('systemNotifications', collect())
                    ->with('unreadNotificationCount', 0)
                    ->with('internalChatEnabled', $internalChatEnabled);
                return;
            }
            app(SystemNotificationService::class)->sync(auth()->user());
            $notifications = UserNotification::query()
                ->where('user_id', auth()->id())
                ->whereNull('dismissed_at')
                ->latest('updated_at')
                ->get();
            $view->with('systemNotifications', $notifications)
                ->with('unreadNotificationCount', $notifications->whereNull('read_at')->count())
                ->with('internalChatEnabled', $internalChatEnabled);
        });
    }

    private function tableExists(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (Throwable) {
            return false;
        }
    }

    private function syncPublicAssetsForSplitWebroot(): void
    {
        try {
            $sourceRoot = base_path('public');
            $targetRoot = public_path();

            if (! is_dir($sourceRoot) || $this->samePath($sourceRoot, $targetRoot)) {
                return;
            }

            foreach (['css/app.css', 'css/features.css', 'js/app.js'] as $relative) {
                $source = $sourceRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                if (! is_file($source)) {
                    continue;
                }

                $target = rtrim($targetRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                if (is_file($target) && hash_file('sha256', $source) === hash_file('sha256', $target)) {
                    continue;
                }

                File::ensureDirectoryExists(dirname($target), 0775, true);
                File::copy($source, $target);
            }
        } catch (Throwable) {
            // Hosting cPanel may expose a read-only public webroot. Failing silently keeps the app usable.
        }
    }

    private function samePath(string $first, string $second): bool
    {
        $normalize = static function (string $path): string {
            $resolved = realpath($path) ?: $path;

            return strtolower(str_replace('\\', '/', rtrim($resolved, '/\\')));
        };

        return $normalize($first) === $normalize($second);
    }
}
