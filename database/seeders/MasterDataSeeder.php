<?php

namespace Database\Seeders;

use App\Models\{Category, Item, Supplier, Unit, Warehouse, WarehouseLocation};
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $bkl = Warehouse::firstOrCreate(
            ['code' => 'GDG-BKL'],
            ['name' => 'Gudang Jaya Abadi - Bangkalan', 'city' => 'Bangkalan', 'address' => 'Kab. Bangkalan, Madura, Jawa Timur']
        );
        $sby = Warehouse::firstOrCreate(
            ['code' => 'GDG-SBY'],
            ['name' => 'Gudang Jaya Abadi - Surabaya', 'city' => 'Surabaya', 'address' => 'Kota Surabaya, Jawa Timur']
        );

        foreach ([[$bkl, 'BKL'], [$sby, 'SBY']] as [$w, $p]) {
            foreach (['A-01' => 'Rak A1', 'A-02' => 'Rak A2', 'B-01' => 'Rak B1', 'C-01' => 'Zona Dingin'] as $code => $name) {
                WarehouseLocation::firstOrCreate(['code' => "$p-$code"], ['warehouse_id' => $w->id, 'name' => $name, 'zone' => substr($code, 0, 1)]);
            }
        }

        // Index kategori:
        // [0] Elektronik         (Khusus Bangkalan)
        // [1] Makanan & Minuman  (Khusus Bangkalan)
        // [2] Alat Tulis         (SAMA - Ada di Bangkalan & Surabaya)
        // [3] Kemasan & Logistik (SAMA - Ada di Bangkalan & Surabaya)
        // [4] Peralatan Rumah    (Khusus Surabaya)
        // [5] Bahan Bangunan     (Khusus Surabaya)
        $cats = collect([
            'Elektronik',
            'Makanan & Minuman',
            'Alat Tulis',
            'Kemasan & Logistik',
            'Peralatan Rumah',
            'Bahan Bangunan',
        ])->map(fn ($n) => Category::firstOrCreate(['name' => $n]));

        // =========================================================================
        // PEMBAGIAN KATEGORI PER GUDANG (2 Sama + 2 Berbeda)
        // =========================================================================
        // Gudang Bangkalan: Elektronik (0), Makanan & Minuman (1), Alat Tulis (2), Kemasan & Logistik (3)
        $bkl->categories()->sync([$cats[0]->id, $cats[1]->id, $cats[2]->id, $cats[3]->id]);

        // Gudang Surabaya: Alat Tulis (2), Kemasan & Logistik (3), Peralatan Rumah (4), Bahan Bangunan (5)
        $sby->categories()->sync([$cats[2]->id, $cats[3]->id, $cats[4]->id, $cats[5]->id]);
        // =========================================================================

        $units = collect([['Pcs', 'pcs'], ['Dus', 'dus'], ['Kilogram', 'kg'], ['Liter', 'ltr']])
            ->map(fn ($u) => Unit::firstOrCreate(['symbol' => $u[1]], ['name' => $u[0]]));

        Supplier::firstOrCreate(['code' => 'SUP-001'], ['name' => 'PT Madura Sejahtera', 'contact_person' => 'Budi', 'phone' => '031-5551234', 'email' => 'sales@maduras.test']);
        Supplier::firstOrCreate(['code' => 'SUP-002'], ['name' => 'CV Surya Abadi', 'contact_person' => 'Sari', 'phone' => '0812-3456-7890', 'email' => 'info@suryaabadi.test']);
        Supplier::factory(2)->create();

        $catalog = [
            // Khusus Bangkalan
            ['ELK-001', 'Lampu LED 12W', 0, 0, 40], ['ELK-002', 'Kabel Roll 50m', 0, 0, 15], ['ELK-003', 'Stop Kontak 4 Lubang', 0, 0, 25],
            ['MKN-001', 'Beras Premium 5kg', 1, 1, 30], ['MKN-002', 'Minyak Goreng 2L', 1, 3, 30], ['MKN-003', 'Gula Pasir 1kg', 1, 2, 40],
            
            // SAMA (Bangkalan & Surabaya)
            ['ATK-001', 'Kertas A4 80gsm', 2, 1, 20], ['ATK-002', 'Pulpen Gel Hitam', 2, 1, 15], ['ATK-003', 'Map Folder', 2, 0, 50],
            ['KMS-001', 'Kardus Packing Besar', 3, 0, 50], ['KMS-002', 'Lakban Bening 48mm', 3, 0, 30], ['KMS-003', 'Bubble Wrap 50m', 3, 0, 15],
            
            // Khusus Surabaya
            ['RMH-001', 'Sapu Ijuk', 4, 0, 10], ['RMH-002', 'Ember Plastik 10L', 4, 0, 12], ['RMH-003', 'Sabun Cuci 800ml', 4, 0, 24],
            ['BGN-001', 'Cat Tembok Putih 5kg', 5, 3, 12], ['BGN-002', 'Semen Instan 40kg', 5, 2, 20], ['BGN-003', 'Pipa PVC 1 Inch', 5, 0, 25],
        ];
        foreach ($catalog as $c) {
            Item::firstOrCreate(['code' => $c[0]], [
                'name' => $c[1], 'category_id' => $cats[$c[2]]->id, 'unit_id' => $units[$c[3]]->id, 'min_stock' => $c[4],
            ]);
        }
        Item::factory(3)->create();
        Item::factory()->nonaktif()->create();
    }
}