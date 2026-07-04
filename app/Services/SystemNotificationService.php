<?php

namespace App\Services;

use App\Models\InventoryDocument;
use App\Models\Product;
use App\Models\User;
use App\Models\UserNotification;

class SystemNotificationService
{
    public function sync(User $user): void
    {
        $products = Product::query()->get();
        $alerts = [];
        $receivable = InventoryDocument::query()->where('type', 'sale')->whereIn('payment_status', ['unpaid', 'overdue'])->whereDate('due_date', '<=', today())->count();
        $payable = InventoryDocument::query()->where('type', 'purchase')->whereIn('payment_status', ['unpaid', 'overdue'])->whereDate('due_date', '<=', today())->count();
        $out = $products->filter(fn (Product $product) => $product->stock_quantity <= 0)->count();
        $low = $products->filter(fn (Product $product) => $product->stock_quantity > 0 && $product->stock_quantity <= config('inventory.low_stock_quantity'))->count();
        $aged = $products->filter(fn (Product $product) => $product->stock_quantity > 0 && $product->serialNumbers()->where('status', 'available')->where('received_at', '<=', now()->subDays(config('inventory.stock_age_warning_days')))->exists())->count();

        if ($receivable) $alerts['due-receivable'] = ['Công nợ cần thu', "Có {$receivable} khoản cần thu đến hạn.", route('documents.index', ['type' => 'sale', 'status' => 'overdue'])];
        if ($payable) $alerts['due-payable'] = ['Công nợ cần trả', "Có {$payable} khoản cần trả đến hạn.", route('documents.index', ['type' => 'purchase', 'status' => 'overdue'])];
        if ($out) $alerts['out-of-stock'] = ['Sản phẩm hết hàng', "Có {$out} sản phẩm hết hàng.", route('inventory.index', ['stock_status' => 'out'])];
        if ($low) $alerts['low-stock'] = ['Sản phẩm sắp hết', "Có {$low} sản phẩm sắp hết hàng.", route('inventory.index', ['stock_status' => 'low'])];
        if ($aged) $alerts['aged-stock'] = ['Tồn kho lâu ngày', "Có {$aged} sản phẩm tồn quá " . config('inventory.stock_age_warning_days') . ' ngày.', route('inventory.index', ['stock_status' => 'aged'])];

        foreach ($alerts as $key => [$title, $message, $url]) {
            UserNotification::query()->updateOrCreate(
                ['user_id' => $user->id, 'notification_key' => $key],
                ['title' => $title, 'message' => $message, 'url' => $url]
            );
        }
        UserNotification::query()->where('user_id', $user->id)->whereNotIn('notification_key', array_keys($alerts))->delete();
    }
}
