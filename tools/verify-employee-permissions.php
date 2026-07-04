<?php

use App\Http\Middleware\ProtectEmployeeDeletes;
use App\Models\EquipmentUsage;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpKernel\Exception\HttpException;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::beginTransaction();
try {
    $employee = User::query()->create([
        'name' => 'Employee permission verification',
        'email' => 'employee-permission-' . uniqid() . '@example.test',
        'password' => 'temporary-password',
        'role' => 'employee',
    ]);

    $router = app('router');
    $adminRoutes = [
        'warehouses.index',
        'warehouses.store',
        'warehouses.update',
        'warehouse-transfers.index',
        'warehouse-transfers.store',
        'equipment.store',
        'equipment.return',
    ];

    foreach ($adminRoutes as $name) {
        $route = $router->getRoutes()->getByName($name);
        if (! $route || ! in_array('role:admin', $route->gatherMiddleware(), true)) {
            throw new RuntimeException("Route {$name} is not restricted to administrators.");
        }
    }

    foreach ($router->getRoutes() as $route) {
        if (in_array('DELETE', $route->methods(), true)
            && ! in_array('protect.employee.deletes', $route->gatherMiddleware(), true)) {
            throw new RuntimeException('DELETE route is missing employee protection: ' . ($route->getName() ?: $route->uri()));
        }
    }

    $deleteRequest = Request::create('/verification-delete', 'DELETE');
    $deleteRequest->setUserResolver(fn () => $employee);
    try {
        app(ProtectEmployeeDeletes::class)->handle($deleteRequest, fn () => response('unexpected'));
        throw new RuntimeException('Employee DELETE request was not rejected.');
    } catch (HttpException $exception) {
        if ($exception->getStatusCode() !== 403) throw $exception;
    }

    Auth::login($employee);
    view()->share('errors', new ViewErrorBag());
    $items = new LengthAwarePaginator([], 0, 30);
    $payload = [
        'items' => $items,
        'users' => User::query()->orderBy('name')->get(),
        'warehouses' => Warehouse::query()->where('active', true)->get(),
    ];
    $employeeEquipment = view('equipment.index', $payload)->render();
    foreach (['id="equipment-form"', 'Xuất làm vật tư', 'Trả kho</button>'] as $forbidden) {
        if (str_contains($employeeEquipment, $forbidden)) {
            throw new RuntimeException('Employee equipment page exposes a write action: ' . $forbidden);
        }
    }
    if (! str_contains($employeeEquipment, 'chỉ được xem danh sách vật tư')) {
        throw new RuntimeException('Employee read-only equipment notice is missing.');
    }

    $employeeLayout = view('layouts.app')->render();
    foreach ([route('warehouses.index'), route('warehouse-transfers.index')] as $forbiddenUrl) {
        if (str_contains($employeeLayout, 'href="' . $forbiddenUrl . '"')) {
            throw new RuntimeException('Employee menu exposes an administrative warehouse link: ' . $forbiddenUrl);
        }
    }
    if (! str_contains($employeeLayout, 'href="' . route('inventory.index') . '"')) {
        throw new RuntimeException('Employee inventory link is missing.');
    }

    Auth::login(User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail());
    $adminEquipment = view('equipment.index', $payload)->render();
    if (! str_contains($adminEquipment, 'id="equipment-form"')) {
        throw new RuntimeException('Administrator equipment controls are missing.');
    }

    echo "Employee permission verification passed: warehouse read-only, equipment read-only, all deletes blocked.\n";
} finally {
    DB::rollBack();
}

