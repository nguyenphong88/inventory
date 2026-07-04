<?php

namespace Database\Seeders;

use App\Models\Unit;
use App\Models\User;
use App\Models\Warranty;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(['email' => 'admin@inventory.local'], ['name' => 'Administrator', 'password' => 'ChangeMe123!', 'role' => 'super_admin', 'active' => true]);
        Unit::query()->firstOrCreate(['name' => 'Chiếc'], ['serial_factor' => 1]);
        Unit::query()->firstOrCreate(['name' => 'Cặp'], ['serial_factor' => 2]);
        foreach ([['Không bảo hành', 0], ['1 Tháng', 1], ['3 Tháng', 3], ['6 Tháng', 6], ['1 Năm', 12], ['3 Năm', 36]] as [$name, $months]) {
            Warranty::query()->firstOrCreate(compact('name'), compact('months'));
        }
        foreach ([
            'store_name' => 'Inventory Management', 'store_address' => '', 'store_phone' => '', 'store_footer' => '',
            'vat_enabled' => '0', 'used_new_enabled' => '0', 'internal_chat_enabled' => '0', 'inventory_alert_days' => '30',
            'inventory_alert_quantity' => '5', 'print_template' => '2', 'logo_width' => '100', 'logo_height' => '80',
        ] as $key => $value) {
            DB::table('settings')->insertOrIgnore(['key' => $key, 'value' => $value, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
