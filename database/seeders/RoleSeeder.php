<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** RBAC (Modul 5): permission dikelompokkan ke role; pengguna cukup diberi role. */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'kelola master', 'kelola pengguna', 'lihat supplier',
            'catat barang masuk', 'catat barang keluar', 'batalkan transaksi',
            'ajukan transfer', 'setujui transfer', 'terima transfer',
            'hitung opname', 'setujui opname',
            'lihat laporan lengkap', 'lihat semua gudang',
        ];
        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'])->syncPermissions([
            'kelola master', 'kelola pengguna', 'lihat supplier', 'catat barang masuk', 'catat barang keluar',
            'batalkan transaksi', 'ajukan transfer', 'terima transfer', 'hitung opname',
            'lihat laporan lengkap', 'lihat semua gudang',
        ]);

        // Kepala Gudang = pengawas: satu-satunya yang menyetujui opname & transfer (pemisahan tugas)
        Role::firstOrCreate(['name' => 'kepala_gudang', 'guard_name' => 'web'])->syncPermissions([
            'lihat supplier', 'setujui transfer', 'setujui opname', 'lihat laporan lengkap', 'lihat semua gudang',
        ]);

        Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web'])->syncPermissions([
            'catat barang masuk', 'catat barang keluar', 'ajukan transfer', 'terima transfer', 'hitung opname',
        ]);
    }
}
