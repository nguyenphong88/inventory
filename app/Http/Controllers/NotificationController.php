<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;

class NotificationController extends Controller
{
    public function open(UserNotification $notification): RedirectResponse
    {
        $this->authorizeOwner($notification);
        $notification->update(['read_at' => now()]);
        return redirect()->to($notification->url);
    }

    public function read(UserNotification $notification): RedirectResponse
    {
        $this->authorizeOwner($notification);
        $notification->update(['read_at' => now()]);
        return back();
    }

    public function readAll(): RedirectResponse
    {
        UserNotification::query()->where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }

    public function destroy(UserNotification $notification): RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->authorizeOwner($notification);
        $notification->update(['dismissed_at' => now()]);
        return back();
    }

    public function clear(): RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        UserNotification::query()->where('user_id', auth()->id())->update(['dismissed_at' => now()]);
        return back()->with('success', 'Đã xóa các thông báo cũ.');
    }

    private function authorizeOwner(UserNotification $notification): void
    {
        abort_unless((int) $notification->user_id === (int) auth()->id(), 403);
    }
}
