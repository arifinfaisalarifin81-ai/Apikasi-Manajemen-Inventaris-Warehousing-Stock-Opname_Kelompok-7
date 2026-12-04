<?php

use App\Models\{Category, Item, Supplier, Unit, User, Warehouse, WarehouseLocation};
use Spatie\Permission\Models\Role;

/*
|--------------------------------------------------------------------------
| Konfigurasi modul master data (CRUD generik, whitelist resource)
|--------------------------------------------------------------------------
| view   : role yang boleh melihat
| manage : role yang boleh tambah/ubah/hapus
*/
$all = ['admin', 'kepala_gudang', 'staff'];

return [
    'roles' => [
        'admin'         => 'Admin',
        'kepala_gudang' => 'Kepala Gudang',
        'staff'         => 'Staff',
    ],

    'master' => [
        'categories' => [
            'model' => Category::class, 'title' => 'Kategori Barang', 'icon' => 'tag',
            'view' => $all, 'manage' => ['admin'], 'search' => ['name'],
            'columns' => ['name' => 'Nama Kategori'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama kategori', 'type' => 'text', 'rules' => 'required|string|max:100|unique:categories,name,{id}'],
            ],
        ],
        'units' => [
            'model' => Unit::class, 'title' => 'Satuan', 'icon' => 'grid',
            'view' => $all, 'manage' => ['admin'], 'search' => ['name', 'symbol'],
            'columns' => ['name' => 'Nama Satuan', 'symbol' => 'Simbol'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama satuan', 'type' => 'text', 'rules' => 'required|string|max:50|unique:units,name,{id}'],
                ['name' => 'symbol', 'label' => 'Simbol', 'type' => 'text', 'rules' => 'required|string|max:15|unique:units,symbol,{id}'],
            ],
        ],
        'suppliers' => [
            'model' => Supplier::class, 'title' => 'Supplier', 'icon' => 'briefcase',
            'view' => ['admin', 'kepala_gudang'], 'manage' => ['admin'], 'search' => ['code', 'name', 'contact_person'],
            'columns' => ['code' => 'Kode', 'name' => 'Nama', 'contact_person' => 'Kontak', 'phone' => 'Telepon'],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode supplier', 'type' => 'text', 'rules' => 'required|alpha_dash|max:30|unique:suppliers,code,{id}'],
                ['name' => 'name', 'label' => 'Nama supplier', 'type' => 'text', 'rules' => 'required|string|max:150'],
                ['name' => 'contact_person', 'label' => 'Kontak person', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
                ['name' => 'phone', 'label' => 'Telepon', 'type' => 'text', 'rules' => 'nullable|regex:/^[0-9+\-\s()]{6,20}$/'],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:150'],
                ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => 'nullable|string|max:500'],
            ],
        ],
        'items' => [
            'model' => Item::class, 'title' => 'Data Barang', 'icon' => 'package',
            'view' => $all, 'manage' => ['admin'], 'search' => ['code', 'name'], 'with' => ['category', 'unit'],
            'columns' => ['code' => 'Kode', 'name' => 'Nama Barang', 'category.name' => 'Kategori', 'unit.symbol' => 'Satuan', 'min_stock' => 'Stok Min', 'is_active' => 'Aktif'],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode barang (unik)', 'type' => 'text', 'rules' => 'required|alpha_dash|max:40|unique:items,code,{id}'],
                ['name' => 'name', 'label' => 'Nama barang', 'type' => 'text', 'rules' => 'required|string|max:150'],
                ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'select', 'options' => ['model' => Category::class, 'label' => 'name'], 'rules' => 'required|integer|exists:categories,id'],
                ['name' => 'unit_id', 'label' => 'Satuan', 'type' => 'select', 'options' => ['model' => Unit::class, 'label' => 'name'], 'rules' => 'required|integer|exists:units,id'],
                ['name' => 'min_stock', 'label' => 'Batas stok minimum', 'type' => 'number', 'rules' => 'required|integer|min:0|max:1000000'],
                ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => 'nullable|string|max:500'],
                ['name' => 'is_active', 'label' => 'Barang aktif', 'type' => 'checkbox'],
            ],
        ],
        'warehouses' => [
            'model' => Warehouse::class, 'title' => 'Gudang', 'icon' => 'home',
            'view' => $all, 'manage' => ['admin'], 'search' => ['code', 'name'],
            'columns' => ['code' => 'Kode', 'name' => 'Nama Gudang', 'city' => 'Kota', 'is_active' => 'Aktif'],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode gudang', 'type' => 'text', 'rules' => 'required|alpha_dash|max:20|unique:warehouses,code,{id}'],
                ['name' => 'name', 'label' => 'Nama gudang', 'type' => 'text', 'rules' => 'required|string|max:100'],
                ['name' => 'city', 'label' => 'Kota', 'type' => 'text', 'rules' => 'required|string|max:80'],
                ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => 'nullable|string|max:500'],
                ['name' => 'is_active', 'label' => 'Gudang aktif', 'type' => 'checkbox'],
            ],
        ],
        'locations' => [
            'model' => WarehouseLocation::class, 'title' => 'Lokasi Penyimpanan', 'icon' => 'pin',
            'view' => $all, 'manage' => ['admin'], 'search' => ['code', 'name', 'zone'], 'with' => ['warehouse'],
            'columns' => ['code' => 'Kode', 'name' => 'Nama Lokasi', 'zone' => 'Zona', 'warehouse.name' => 'Gudang'],
            'fields' => [
                ['name' => 'warehouse_id', 'label' => 'Gudang', 'type' => 'select', 'options' => ['model' => Warehouse::class, 'label' => 'name'], 'rules' => 'required|integer|exists:warehouses,id'],
                ['name' => 'code', 'label' => 'Kode lokasi (mis. BKL-A-01)', 'type' => 'text', 'rules' => 'required|alpha_dash|max:30|unique:warehouse_locations,code,{id}'],
                ['name' => 'name', 'label' => 'Nama lokasi (rak / lorong)', 'type' => 'text', 'rules' => 'required|string|max:100'],
                ['name' => 'zone', 'label' => 'Zona', 'type' => 'text', 'rules' => 'nullable|string|max:50'],
            ],
        ],
        'users' => [
            'model' => User::class, 'title' => 'Pengguna', 'icon' => 'users', 'no_delete' => true,
            'view' => ['admin'], 'manage' => ['admin'], 'search' => ['name', 'email'], 'with' => ['roles', 'warehouse'],
            'columns' => ['name' => 'Nama', 'email' => 'Email', 'role_label' => 'Role', 'warehouse.name' => 'Gudang', 'is_active' => 'Aktif'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama lengkap', 'type' => 'text', 'rules' => 'required|string|max:100'],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'required|email:rfc|max:150|unique:users,email,{id}'],
                ['name' => 'phone', 'label' => 'Telepon', 'type' => 'text', 'rules' => 'nullable|regex:/^[0-9+\-\s()]{6,20}$/'],
                ['name' => 'role', 'label' => 'Role', 'type' => 'select', 'options' => ['model' => Role::class, 'label' => 'name', 'key' => 'name'], 'rules' => 'required|string|in:admin,kepala_gudang,staff'],
                ['name' => 'warehouse_id', 'label' => 'Gudang tugas (wajib untuk Staff)', 'type' => 'select', 'nullable' => true, 'options' => ['model' => Warehouse::class, 'label' => 'name'], 'rules' => 'nullable|integer|exists:warehouses,id'],
                ['name' => 'password', 'label' => 'Password', 'type' => 'password'],
                ['name' => 'is_active', 'label' => 'Akun aktif', 'type' => 'checkbox'],
            ],
        ],
    ],
];
