<?php

use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::beginTransaction();
try {
    $super = User::query()->create([
        'name' => 'QA Super Admin',
        'email' => 'qa-super-'.uniqid().'@example.test',
        'password' => 'old-password',
        'role' => 'super_admin',
        'active' => true,
    ]);
    $admin = User::query()->create([
        'name' => 'QA Admin',
        'email' => 'qa-admin-'.uniqid().'@example.test',
        'password' => 'admin-password',
        'role' => 'admin',
        'active' => true,
    ]);

    $controller = app(UserController::class);

    $newEmail = 'qa-super-new-'.uniqid().'@example.test';
    $selfUpdate = Request::create('/system/users/'.$super->id, 'PUT', [
        'name' => 'QA Super Admin Updated',
        'email' => $newEmail,
        'role' => 'super_admin',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);
    $selfUpdate->setUserResolver(fn () => $super);
    $controller->update($selfUpdate, $super);
    $super->refresh();

    if ($super->email !== $newEmail || ! Hash::check('new-password', $super->password) || ! $super->active) {
        throw new RuntimeException('Super admin could not update own email/password while keeping active status.');
    }

    $adminCreateSuper = Request::create('/system/users', 'POST', [
        'name' => 'Blocked Super',
        'email' => 'blocked-super-'.uniqid().'@example.test',
        'role' => 'super_admin',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);
    $adminCreateSuper->setUserResolver(fn () => $admin);
    try {
        $controller->store($adminCreateSuper);
        throw new RuntimeException('Admin was allowed to create a super admin.');
    } catch (Illuminate\Validation\ValidationException) {
        // Expected.
    }

    $adminEditSuper = Request::create('/system/users/'.$super->id.'/edit', 'GET');
    $adminEditSuper->setUserResolver(fn () => $admin);
    try {
        $controller->edit($adminEditSuper, $super);
        throw new RuntimeException('Admin was allowed to edit a super admin.');
    } catch (HttpException $exception) {
        if ($exception->getStatusCode() !== 403) {
            throw $exception;
        }
    }

    $adminUpdateSuper = Request::create('/system/users/'.$super->id, 'PUT', [
        'name' => 'Blocked Update',
        'email' => $super->email,
        'role' => 'admin',
    ]);
    $adminUpdateSuper->setUserResolver(fn () => $admin);
    try {
        $controller->update($adminUpdateSuper, $super);
        throw new RuntimeException('Admin was allowed to update a super admin.');
    } catch (HttpException $exception) {
        if ($exception->getStatusCode() !== 403) {
            throw $exception;
        }
    }

    echo "Super admin user verification passed.\n";
} finally {
    DB::rollBack();
}
