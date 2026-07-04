<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('super_admin','admin','employee') NOT NULL DEFAULT 'employee'");
        }
        if (! Schema::hasColumn('users', 'active')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->boolean('active')->default(true)->after('role');
            });
        }
        DB::table('users')->whereNull('active')->update(['active' => true]);
        $firstAdmin = DB::table('users')->whereIn('role', ['super_admin', 'admin'])->orderBy('id')->value('id');
        if ($firstAdmin && ! DB::table('users')->where('role', 'super_admin')->exists()) {
            DB::table('users')->where('id', $firstAdmin)->update(['role' => 'super_admin', 'active' => true]);
        }
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin']);
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin','employee') NOT NULL DEFAULT 'employee'");
        }
        if (Schema::hasColumn('users', 'active')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('active');
            });
        }
    }
};
