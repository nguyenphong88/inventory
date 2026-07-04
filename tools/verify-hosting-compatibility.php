<?php

use App\Http\Controllers\NotificationController;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$admin = User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail();
Auth::login($admin);

DB::beginTransaction();
try {
    $notification = UserNotification::query()->create([
        'user_id' => (string) $admin->id,
        'notification_key' => 'hosting-verification-'.uniqid(),
        'title' => 'Hosting verification',
        'message' => 'Temporary notification',
        'url' => route('dashboard'),
    ]);

    app(NotificationController::class)->destroy($notification);
    if ($notification->fresh()->dismissed_at === null) {
        throw new RuntimeException('Notification was not dismissed.');
    }
} finally {
    DB::rollBack();
}

foreach ([storage_path('app/dompdf/temp'), storage_path('app/dompdf/fonts')] as $directory) {
    if (! is_dir($directory) || ! is_writable($directory)) {
        throw new RuntimeException("PDF directory is not writable: {$directory}");
    }
}

echo "Hosting compatibility verification passed: notification ownership and PDF storage are writable.\n";

