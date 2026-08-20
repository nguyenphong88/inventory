<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\FileSecurity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', ['settings' => DB::table('settings')->pluck('value', 'key')]);
    }

    public function update(Request $request, FileSecurity $security): RedirectResponse
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'store_footer' => ['nullable', 'string', 'max:500'],
            'currency_code' => ['required', 'string', 'max:10'],
            'currency_suffix' => ['required', 'string', 'max:12'],
            'vat_enabled' => ['nullable', 'boolean'],
            'used_new_enabled' => ['nullable', 'boolean'],
            'warehouses_enabled' => ['nullable', 'boolean'],
            'warehouse_fulfillment_enabled' => ['nullable', 'boolean'],
            'equipment_usage_enabled' => ['nullable', 'boolean'],
            'shipping_enabled' => ['nullable', 'boolean'],
            'internal_chat_enabled' => ['nullable', 'boolean'],
            'accounting_enabled' => ['nullable', 'boolean'],
            'warranty_management_enabled' => ['nullable', 'boolean'],
            'warranty_storage_provider' => ['required', 'in:local,dropbox,box,external'],
            'warranty_cloud_folder_url' => ['nullable', 'url', 'max:1000'],
            'warranty_dropbox_client_id' => ['nullable', 'string', 'max:255'],
            'warranty_dropbox_client_secret' => ['nullable', 'string', 'max:1000'],
            'warranty_box_client_id' => ['nullable', 'string', 'max:255'],
            'warranty_box_client_secret' => ['nullable', 'string', 'max:1000'],
            'warranty_dropbox_folder' => ['nullable', 'string', 'max:500'],
            'warranty_box_folder_id' => ['nullable', 'string', 'max:255'],
            'inventory_alert_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'inventory_alert_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'store_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'login_background' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'clear_login_background' => ['nullable', 'boolean'],
        ]);

        $requestedSaleFulfillmentMode = $request->boolean('warehouse_fulfillment_enabled') ? 'warehouse' : 'direct';
        $currentSaleFulfillmentMode = DB::table('settings')
            ->where('key', 'sale_fulfillment_mode')
            ->value('value') ?? config('inventory.sale_fulfillment_mode', 'direct');

        if (
            $currentSaleFulfillmentMode === 'warehouse'
            && $requestedSaleFulfillmentMode === 'direct'
            && DB::table('documents')
                ->where('type', 'sale')
                ->where('fulfillment_mode', 'warehouse')
                ->whereIn('fulfillment_status', ['pending', 'picking', 'ready', 'returned'])
                ->exists()
        ) {
            return back()
                ->withErrors(['warehouse_fulfillment_enabled' => __('ui.settings.sale_fulfillment_active_orders')])
                ->withInput();
        }

        $clearLoginBackground = $request->boolean('clear_login_background');
        unset($data['store_logo'], $data['login_background'], $data['clear_login_background']);

        if ($request->hasFile('store_logo')) {
            $file = $request->file('store_logo');
            $name = 'store-logo-custom.'.$security->image($file, 'store_logo');
            $file->move(public_path('images'), $name);
            $data['store_logo'] = 'images/'.$name;
        }

        if ($clearLoginBackground) {
            DB::table('settings')->where('key', 'login_background')->delete();
        } elseif ($request->hasFile('login_background')) {
            $file = $request->file('login_background');
            $name = 'login-background-'.now()->format('YmdHis').'.'.$security->image($file, 'login_background');
            $directory = public_path('uploads/login-backgrounds');
            if (! is_dir($directory)) {
                mkdir($directory, 0775, true);
            }
            $file->move($directory, $name);
            $data['login_background'] = 'uploads/login-backgrounds/'.$name;
        }

        $data['vat_enabled'] = $request->boolean('vat_enabled') ? '1' : '0';
        $data['used_new_enabled'] = $request->boolean('used_new_enabled') ? '1' : '0';
        $data['warehouses_enabled'] = $request->boolean('warehouses_enabled') ? '1' : '0';
        $data['sale_fulfillment_mode'] = $requestedSaleFulfillmentMode;
        unset($data['warehouse_fulfillment_enabled']);
        $data['equipment_usage_enabled'] = $request->boolean('equipment_usage_enabled') ? '1' : '0';
        $data['shipping_enabled'] = $request->boolean('shipping_enabled') ? '1' : '0';
        $data['internal_chat_enabled'] = $request->boolean('internal_chat_enabled') ? '1' : '0';
        $data['accounting_enabled'] = $request->boolean('accounting_enabled') ? '1' : '0';
        $data['warranty_management_enabled'] = $request->boolean('warranty_management_enabled') ? '1' : '0';

        foreach (['dropbox', 'box'] as $provider) {
            $key = "warranty_{$provider}_client_secret";
            if (empty($data[$key])) {
                unset($data[$key]);
            } else {
                $data[$key] = Crypt::encryptString($data[$key]);
            }
        }

        $before = DB::table('settings')->whereIn('key', array_keys($data))->pluck('value', 'key')->all();
        foreach ($data as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        if ($data['accounting_enabled'] === '1') {
            DB::table('documents')
                ->where('payment_status', 'paid')
                ->whereIn('type', ['purchase', 'sale'])
                ->where('paid_amount', 0)
                ->update(['paid_amount' => DB::raw('grand_total')]);
        }

        ActivityLogger::record('settings.updated', 'settings', $before, $data);

        return back()->with('success', __('ui.settings.saved'));
    }
}
