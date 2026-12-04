<?php

namespace Tests\Feature;

use App\Models\{Item, Stock, User, Warehouse};
use App\Services\InventoryService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Alur transfer: ajukan -> setujui (stok asal turun) -> terima (stok tujuan naik). */
class TransferFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_transfer_antar_gudang(): void
    {
        $this->seed(RoleSeeder::class);
        $a = Warehouse::factory()->create();
        $b = Warehouse::factory()->create();
        $item = Item::factory()->create();
        Stock::create(['item_id' => $item->id, 'warehouse_id' => $a->id, 'quantity' => 50]);

        $staff = User::factory()->create(['warehouse_id' => $a->id]); $staff->assignRole('staff');
        $kepala = User::factory()->create(); $kepala->assignRole('kepala_gudang');
        $tujuan = User::factory()->create(['warehouse_id' => $b->id]); $tujuan->assignRole('staff');

        $svc = app(InventoryService::class);
        $t = $svc->createTransfer($staff, ['to_warehouse_id' => $b->id, 'transfer_date' => today()->toDateString(),
            'items' => [['item_id' => $item->id, 'quantity' => 20]]]);
        $this->assertSame('diajukan', $t->status);
        $this->assertSame(50, (int) Stock::where('warehouse_id', $a->id)->value('quantity'));   // belum berubah

        $svc->approveTransfer($kepala, $t, null);
        $this->assertSame(30, (int) Stock::where('warehouse_id', $a->id)->value('quantity'));   // asal berkurang

        $t->refresh();
        $svc->receiveTransfer($tujuan, $t, [$t->details->first()->id => 18], 'Rusak 2 pcs');
        $this->assertSame(18, (int) Stock::where('warehouse_id', $b->id)->value('quantity'));   // tujuan bertambah
        $this->assertTrue($t->fresh()->has_discrepancy);
    }

    public function test_staff_tidak_boleh_menyetujui_transfer(): void
    {
        $this->seed(RoleSeeder::class);
        $a = Warehouse::factory()->create();
        $b = Warehouse::factory()->create();
        $item = Item::factory()->create();
        Stock::create(['item_id' => $item->id, 'warehouse_id' => $a->id, 'quantity' => 10]);
        $staff = User::factory()->create(['warehouse_id' => $a->id]); $staff->assignRole('staff');

        $svc = app(InventoryService::class);
        $t = $svc->createTransfer($staff, ['to_warehouse_id' => $b->id, 'transfer_date' => today()->toDateString(),
            'items' => [['item_id' => $item->id, 'quantity' => 5]]]);

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $svc->approveTransfer($staff, $t, null);
    }
}
