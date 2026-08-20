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
        $receivable = InventoryDocument::query()->where('type', 'sale')->completedFulfillment()->whereIn('payment_status', ['unpaid', 'overdue'])->whereDate('due_date', '<=', today())->count();
        $payable = InventoryDocument::query()->where('type', 'purchase')->whereIn('payment_status', ['unpaid', 'overdue'])->whereDate('due_date', '<=', today())->count();
        $out = $products->filter(fn (Product $product) => $product->stock_quantity <= 0)->count();
        $low = $products->filter(fn (Product $product) => $product->stock_quantity > 0 && $product->stock_quantity <= config('inventory.low_stock_quantity'))->count();
        $aged = $products->filter(fn (Product $product) => $product->stock_quantity > 0 && $product->serialNumbers()->where('status', 'available')->where('received_at', '<=', now()->subDays(config('inventory.stock_age_warning_days')))->exists())->count();

        if ($receivable) {
            $alerts['due-receivable'] = [
                __('ui.notifications.due_receivable_title'),
                __('ui.notifications.due_receivable_message', ['count' => $receivable]),
                route('documents.index', ['type' => 'sale', 'status' => 'overdue']),
            ];
        }

        if ($payable) {
            $alerts['due-payable'] = [
                __('ui.notifications.due_payable_title'),
                __('ui.notifications.due_payable_message', ['count' => $payable]),
                route('documents.index', ['type' => 'purchase', 'status' => 'overdue']),
            ];
        }

        if ($out) {
            $alerts['out-of-stock'] = [
                __('ui.notifications.out_of_stock_title'),
                __('ui.notifications.out_of_stock_message', ['count' => $out]),
                route('inventory.index', ['stock_status' => 'out']),
            ];
        }

        if ($low) {
            $alerts['low-stock'] = [
                __('ui.notifications.low_stock_title'),
                __('ui.notifications.low_stock_message', ['count' => $low]),
                route('inventory.index', ['stock_status' => 'low']),
            ];
        }

        if ($aged) {
            $alerts['aged-stock'] = [
                __('ui.notifications.aged_stock_title'),
                __('ui.notifications.aged_stock_message', ['count' => $aged, 'days' => config('inventory.stock_age_warning_days')]),
                route('inventory.index', ['stock_status' => 'aged']),
            ];
        }

        foreach ($alerts as $key => [$title, $message, $url]) {
            UserNotification::query()->updateOrCreate(
                ['user_id' => $user->id, 'notification_key' => $key],
                ['title' => $title, 'message' => $message, 'url' => $url]
            );
        }

        UserNotification::query()->where('user_id', $user->id)->whereNotIn('notification_key', array_keys($alerts))->delete();
    }
}
