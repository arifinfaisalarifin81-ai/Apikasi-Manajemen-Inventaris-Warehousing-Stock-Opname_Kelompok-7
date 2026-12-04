<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $pw = 'Password123!';   // akun demo - GANTI sebelum produksi
        $bkl = Warehouse::where('code', 'GDG-BKL')->value('id');
        $sby = Warehouse::where('code', 'GDG-SBY')->value('id');

        $rows = [
            ['admin@wms.test', 'Administrator', 'admin', null],
            ['kepala@wms.test', 'Kepala Gudang', 'kepala_gudang', null],
            ['staff.bkl@wms.test', 'Staff Bangkalan', 'staff', $bkl],
            ['staff.sby@wms.test', 'Staff Surabaya', 'staff', $sby],
        ];
        foreach ($rows as [$email, $name, $role, $wh]) {
            $u = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => $pw, 'warehouse_id' => $wh]);
            $u->syncRoles($role);
        }
    }
}
