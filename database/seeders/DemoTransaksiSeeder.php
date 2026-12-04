<?php

namespace Database\Seeders;

use App\Models\{Item, Stock, StockMovement, User, Warehouse};
use App\Services\InventoryService;
use Illuminate\Database\Seeder;

/** Stok awal + riwayat 7 hari (agar grafik hidup) + contoh transaksi sesuai kategori gudang. */
class DemoTransaksiSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = Warehouse::aktif()->with('categories')->get();
        $admin = User::where('email', 'admin@wms.test')->firstOrFail();
        $kepala = User::where('email', 'kepala@wms.test')->firstOrFail();
        $sBkl = User::where('email', 'staff.bkl@wms.test')->firstOrFail();
        $sSby = User::where('email', 'staff.sby@wms.test')->firstOrFail();
        $bkl = $warehouses->firstWhere('code', 'GDG-BKL');
        $sby = $warehouses->firstWhere('code', 'GDG-SBY');

        mt_srand(2026);
        foreach ($warehouses as $w) {
            // Ambil ID kategori yang hanya diizinkan di gudang ini
            $allowedCatIds = $w->categories->pluck('id')->toArray();
            $allowedItems = Item::aktif()->whereIn('category_id', $allowedCatIds)->orderBy('id')->get();

            foreach ($allowedItems as $it) {
                $bal = mt_rand(5, 150);
                $this->move($it->id, $w->id, 'in', $bal, $bal, now()->subDays(7), $admin->id, 'Stok awal');
                for ($d = 6; $d >= 0; $d--) {
                    $at = now()->subDays($d)->setTime(mt_rand(8, 16), mt_rand(0, 59));
                    if (mt_rand(0, 100) < 65) {
                        $q = mt_rand(3, 30);
                        $bal += $q;
                        $this->move($it->id, $w->id, 'in', $q, $bal, $at, $sBkl->id, 'Penerimaan');
                    }
                    if (mt_rand(0, 100) < 65) {
                        $q = min($bal, mt_rand(2, 25));
                        if ($q > 0) {
                            $bal -= $q;
                            $this->move($it->id, $w->id, 'out', -$q, $bal, $at->copy()->addHour(), $sSby->id, 'Pengeluaran');
                        }
                    }
                }
                Stock::create([
                    'item_id' => $it->id,
                    'warehouse_id' => $w->id,
                    'quantity' => $bal,
                    'location_id' => $w->locations()->inRandomOrder()->value('id'),
                ]);
            }
        }

        $svc = app(InventoryService::class);

        // 1. Barang masuk resmi untuk Gudang Bangkalan (hanya kategori yang diizinkan di Bangkalan)
        $bklCatIds = $bkl->categories->pluck('id')->toArray();
        $bklItems = Item::aktif()->whereIn('category_id', $bklCatIds)->get();
        if ($bklItems->isNotEmpty()) {
            $svc->createStockIn($admin, [
                'warehouse_id' => $bkl->id,
                'supplier_id' => 1,
                'transaction_date' => now()->toDateString(),
                'notes' => 'Penerimaan awal demo Bangkalan',
                'items' => $bklItems->map(fn ($i) => ['item_id' => $i->id, 'quantity' => 40])->all(),
            ]);
        }

        // 2. Barang masuk resmi untuk Gudang Surabaya (hanya kategori yang diizinkan di Surabaya)
        $sbyCatIds = $sby->categories->pluck('id')->toArray();
        $sbyItems = Item::aktif()->whereIn('category_id', $sbyCatIds)->get();
        if ($sbyItems->isNotEmpty()) {
            $svc->createStockIn($admin, [
                'warehouse_id' => $sby->id,
                'supplier_id' => 2,
                'transaction_date' => now()->toDateString(),
                'notes' => 'Penerimaan awal demo Surabaya',
                'items' => $sbyItems->map(fn ($i) => ['item_id' => $i->id, 'quantity' => 40])->all(),
            ]);
        }

        /*
         * CATATAN TRANSFER:
         * Contoh transfer dari Bangkalan ke Surabaya dinonaktifkan karena aturan baru
         * memisahkan kategori barang secara ketat antara Bangkalan dan Surabaya.
         * (Transfer hanya bisa dilakukan jika ada kategori yang sama di kedua gudang).
         */
    }

    private function move(int $item, int $wh, string $type, int $qty, int $bal, $at, int $uid, string $note): void
    {
        StockMovement::create([
            'item_id' => $item,
            'warehouse_id' => $wh,
            'type' => $type,
            'quantity' => $qty,
            'balance_after' => $bal,
            'notes' => $note,
            'user_id' => $uid,
            'created_at' => $at,
        ]);
    }
}