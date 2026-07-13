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

        return redirect()
            ->to($notification->url)
            ->with('workspace_reopen_url', $notification->url);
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

        return back()->with('success', __('ui.notifications.read_all'));
    }

    public function destroy(UserNotification $notification): RedirectResponse
    {
        abort_unless(auth()->user()?->canDo('logs', 'delete'), 403);
        $this->authorizeOwner($notification);
        $notification->update(['dismissed_at' => now()]);

        return back();
    }

    public function clear(): RedirectResponse
    {
        abort_unless(auth()->user()?->canDo('logs', 'delete'), 403);
        UserNotification::query()->where('user_id', auth()->id())->update(['dismissed_at' => now()]);

        return back()->with('success', __('ui.notifications.cleared'));
    }

    private function authorizeOwner(UserNotification $notification): void
    {
        abort_unless((int) $notification->user_id === (int) auth()->id(), 403);
    }
}
