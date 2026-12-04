<?php

namespace App\Services;

use App\Models\{Item, Stock, StockIn, StockMovement, StockOpname, StockOut, StockTransfer, User, Warehouse, WarehouseLocation};
use App\Support\DocNo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seluruh logika bisnis stok ada di sini (dipakai web & API).
 * - Semua perubahan stok dalam DB transaction + row lock (cegah race condition & stok negatif).
 * - Setiap perubahan tercatat di stock_movements dan activity_logs.
 */
class InventoryService
{
    // ------------------------------------------------------------------ inti
    public function adjust(
        int $itemId, int $warehouseId, int $delta, string $type,
        string $refType, int $refId, string $refCode, ?int $userId,
        ?string $notes = null, ?int $locationId = null
    ): StockMovement {
        Stock::firstOrCreate(['item_id' => $itemId, 'warehouse_id' => $warehouseId], ['quantity' => 0]);
        $stock = Stock::where('item_id', $itemId)->where('warehouse_id', $warehouseId)->lockForUpdate()->firstOrFail();

        $new = (int) $stock->quantity + $delta;
        if ($new < 0) {
            $name = Item::withTrashed()->find($itemId)?->name ?? "#$itemId";
            throw ValidationException::withMessages([
                'items' => "Stok \"$name\" tidak mencukupi (tersedia {$stock->quantity}, dibutuhkan ".abs($delta).').',
            ]);
        }

        $stock->quantity = $new;
        if ($locationId) {
            $stock->location_id = $locationId;
        }
        $stock->save();

        return StockMovement::create([
            'item_id' => $itemId, 'warehouse_id' => $warehouseId, 'type' => $type, 'quantity' => $delta,
            'balance_after' => $new, 'reference_type' => $refType, 'reference_id' => $refId,
            'reference_code' => $refCode, 'notes' => $notes, 'user_id' => $userId,
        ]);
    }

    private function deny(string $msg = 'Anda tidak berwenang melakukan aksi ini.'): never
    {
        throw new AuthorizationException($msg);
    }

    private function resolveWarehouse(User $u, ?int $requested): int
    {
        $wid = $u->isStaff() ? (int) $u->warehouse_id : (int) $requested;
        if (! $wid || ! $u->canOperateWarehouse($wid)) {
            $this->deny('Anda tidak berwenang bertransaksi di gudang ini.');
        }
        return $wid;
    }

    private function sortedItems(array $rows)
    {
        return collect($rows)->sortBy('item_id')->values(); // urutan lock konsisten -> cegah deadlock
    }

    private function assertLocations(int $warehouseId, array $rows): void
    {
        $ids = collect($rows)->pluck('location_id')->filter()->unique();
        if ($ids->isNotEmpty()
            && WarehouseLocation::whereIn('id', $ids)->where('warehouse_id', $warehouseId)->count() !== $ids->count()) {
            throw ValidationException::withMessages(['items' => 'Lokasi penyimpanan tidak sesuai dengan gudang.']);
        }
    }

    /** Memastikan kategori seluruh barang yang diinput diizinkan pada gudang terkait. */
    private function assertAllowedCategories(int $warehouseId, array $rows): void
    {
        $warehouse = Warehouse::findOrFail($warehouseId);
        $allowedCatIds = $warehouse->categories()->pluck('categories.id')->toArray();

        $itemIds = collect($rows)->pluck('item_id')->unique();
        $items = Item::with('category')->whereIn('id', $itemIds)->get();

        foreach ($items as $item) {
            if (! in_array($item->category_id, $allowedCatIds)) {
                $catName = $item->category->name ?? 'Tanpa Kategori';
                throw ValidationException::withMessages([
                    'items' => "{$warehouse->name} tidak diizinkan menyimpan barang \"{$item->name}\" (Kategori: {$catName}).",
                ]);
            }
        }
    }

    // ------------------------------------------------------------ barang masuk
    public function createStockIn(User $u, array $d): StockIn
    {
        $wid = $this->resolveWarehouse($u, $d['warehouse_id'] ?? null);
        $this->assertLocations($wid, $d['items']);
        $this->assertAllowedCategories($wid, $d['items']);

        return DB::transaction(function () use ($u, $d, $wid) {
            $in = StockIn::create([
                'code' => DocNo::make('MSK'), 'warehouse_id' => $wid, 'supplier_id' => $d['supplier_id'] ?? null,
                'transaction_date' => $d['transaction_date'], 'notes' => $d['notes'] ?? null,
                'status' => 'selesai', 'created_by' => $u->id,
            ]);
            foreach ($this->sortedItems($d['items']) as $r) {
                $in->details()->create(['item_id' => $r['item_id'], 'quantity' => $r['quantity'], 'location_id' => $r['location_id'] ?? null]);
                $this->adjust($r['item_id'], $wid, (int) $r['quantity'], 'in', 'stock_ins', $in->id, $in->code, $u->id, $d['notes'] ?? null, $r['location_id'] ?? null);
            }
            ActivityLogger::log('stock_in.create', "Mencatat barang masuk {$in->code}", $in, $u->id);
            return $in;
        });
    }

    public function cancelStockIn(User $u, StockIn $in, string $reason): StockIn
    {
        if (! $u->isAdmin()) $this->deny();
        return DB::transaction(function () use ($u, $in, $reason) {
            $in = StockIn::lockForUpdate()->findOrFail($in->id);
            if ($in->status !== 'selesai') {
                throw ValidationException::withMessages(['reason' => 'Transaksi sudah dibatalkan.']);
            }
            foreach ($in->details->sortBy('item_id') as $d) {
                $this->adjust($d->item_id, $in->warehouse_id, -$d->quantity, 'cancel_in', 'stock_ins', $in->id, $in->code, $u->id, "Pembatalan: $reason");
            }
            $in->update(['status' => 'dibatalkan', 'cancelled_by' => $u->id, 'cancelled_at' => now(), 'cancel_reason' => $reason]);
            ActivityLogger::log('stock_in.cancel', "Membatalkan barang masuk {$in->code}: $reason", $in, $u->id);
            return $in;
        });
    }

    // ------------------------------------------------------------ barang keluar
    public function createStockOut(User $u, array $d): StockOut
    {
        $wid = $this->resolveWarehouse($u, $d['warehouse_id'] ?? null);
        $this->assertAllowedCategories($wid, $d['items']);

        return DB::transaction(function () use ($u, $d, $wid) {
            $out = StockOut::create([
                'code' => DocNo::make('KLR'), 'warehouse_id' => $wid, 'destination' => $d['destination'],
                'transaction_date' => $d['transaction_date'], 'notes' => $d['notes'] ?? null,
                'status' => 'selesai', 'created_by' => $u->id,
            ]);
            foreach ($this->sortedItems($d['items']) as $r) {
                $out->details()->create(['item_id' => $r['item_id'], 'quantity' => $r['quantity']]);
                $this->adjust($r['item_id'], $wid, -(int) $r['quantity'], 'out', 'stock_outs', $out->id, $out->code, $u->id, $d['destination']);
            }
            ActivityLogger::log('stock_out.create', "Mencatat barang keluar {$out->code}", $out, $u->id);
            return $out;
        });
    }

    public function cancelStockOut(User $u, StockOut $out, string $reason): StockOut
    {
        if (! $u->isAdmin()) $this->deny();
        return DB::transaction(function () use ($u, $out, $reason) {
            $out = StockOut::lockForUpdate()->findOrFail($out->id);
            if ($out->status !== 'selesai') {
                throw ValidationException::withMessages(['reason' => 'Transaksi sudah dibatalkan.']);
            }
            foreach ($out->details->sortBy('item_id') as $d) {
                $this->adjust($d->item_id, $out->warehouse_id, $d->quantity, 'cancel_out', 'stock_outs', $out->id, $out->code, $u->id, "Pembatalan: $reason");
            }
            $out->update(['status' => 'dibatalkan', 'cancelled_by' => $u->id, 'cancelled_at' => now(), 'cancel_reason' => $reason]);
            ActivityLogger::log('stock_out.cancel', "Membatalkan barang keluar {$out->code}: $reason", $out, $u->id);
            return $out;
        });
    }

    // ----------------------------------------------------------------- transfer
    /** Staff gudang asal / Admin mengajukan transfer. Stok BELUM berubah. */
    public function createTransfer(User $u, array $d): StockTransfer
    {
        $from = $this->resolveWarehouse($u, $d['from_warehouse_id'] ?? null);
        $to = (int) $d['to_warehouse_id'];
        if ($from === $to) {
            throw ValidationException::withMessages(['to_warehouse_id' => 'Gudang tujuan harus berbeda dari gudang asal.']);
        }

        // Validasi kategori barang harus diizinkan di gudang asal MAUPUN gudang tujuan
        $this->assertAllowedCategories($from, $d['items']);
        $this->assertAllowedCategories($to, $d['items']);

        // Cek awal ketersediaan (pengecekan final tetap dilakukan saat persetujuan)
        $stocks = Stock::where('warehouse_id', $from)->whereIn('item_id', collect($d['items'])->pluck('item_id'))->pluck('quantity', 'item_id');
        foreach ($d['items'] as $r) {
            if ((int) ($stocks[$r['item_id']] ?? 0) < (int) $r['quantity']) {
                $name = Item::find($r['item_id'])?->name;
                throw ValidationException::withMessages(['items' => "Stok \"$name\" di gudang asal tidak mencukupi."]);
            }
        }

        return DB::transaction(function () use ($u, $d, $from, $to) {
            $t = StockTransfer::create([
                'code' => DocNo::make('TRF'), 'from_warehouse_id' => $from, 'to_warehouse_id' => $to,
                'transfer_date' => $d['transfer_date'], 'notes' => $d['notes'] ?? null,
                'status' => 'diajukan', 'created_by' => $u->id,
            ]);
            foreach ($d['items'] as $r) {
                $t->details()->create(['item_id' => $r['item_id'], 'quantity_sent' => $r['quantity']]);
            }
            ActivityLogger::log('transfer.create', "Mengajukan transfer {$t->code}", $t, $u->id);
            return $t;
        });
    }

    /** Kepala Gudang menyetujui -> stok gudang asal berkurang, status "dalam_perjalanan". */
    public function approveTransfer(User $u, StockTransfer $t, ?string $notes): StockTransfer
    {
        if (! $u->isKepala()) $this->deny('Hanya Kepala Gudang yang dapat menyetujui transfer.');
        return DB::transaction(function () use ($u, $t, $notes) {
            $t = StockTransfer::lockForUpdate()->findOrFail($t->id);
            $this->mustBe($t, 'diajukan');
            foreach ($t->details->sortBy('item_id') as $d) {
                $this->adjust($d->item_id, $t->from_warehouse_id, -$d->quantity_sent, 'transfer_out', 'stock_transfers', $t->id, $t->code, $u->id, "Transfer ke gudang tujuan");
            }
            $t->update(['status' => 'dalam_perjalanan', 'approved_by' => $u->id, 'approved_at' => now(), 'approval_notes' => $notes]);
            ActivityLogger::log('transfer.approve', "Menyetujui transfer {$t->code}", $t, $u->id);
            return $t;
        });
    }

    public function rejectTransfer(User $u, StockTransfer $t, string $notes): StockTransfer
    {
        if (! $u->isKepala()) $this->deny('Hanya Kepala Gudang yang dapat menolak transfer.');
        return DB::transaction(function () use ($u, $t, $notes) {
            $t = StockTransfer::lockForUpdate()->findOrFail($t->id);
            $this->mustBe($t, 'diajukan');
            $t->update(['status' => 'ditolak', 'approved_by' => $u->id, 'approved_at' => now(), 'approval_notes' => $notes]);
            ActivityLogger::log('transfer.reject', "Menolak transfer {$t->code}: $notes", $t, $u->id);
            return $t;
        });
    }

    /** Staff gudang tujuan konfirmasi penerimaan; stok gudang tujuan bertambah sesuai jumlah diterima. */
    public function receiveTransfer(User $u, StockTransfer $t, array $received, ?string $notes): StockTransfer
    {
        if (! $u->canOperateWarehouse($t->to_warehouse_id)) $this->deny('Hanya staff gudang tujuan yang dapat menerima transfer.');
        return DB::transaction(function () use ($u, $t, $received, $notes) {
            $t = StockTransfer::lockForUpdate()->findOrFail($t->id);
            $this->mustBe($t, 'dalam_perjalanan');

            $disc = false;
            foreach ($t->details->sortBy('item_id') as $d) {
                $qty = (int) ($received[$d->id] ?? -1);
                if ($qty < 0 || $qty > $d->quantity_sent) {
                    throw ValidationException::withMessages(['received' => 'Jumlah diterima harus antara 0 dan jumlah dikirim.']);
                }
                if ($qty < $d->quantity_sent) $disc = true;
                $d->update(['quantity_received' => $qty]);
                if ($qty > 0) {
                    $this->adjust($d->item_id, $t->to_warehouse_id, $qty, 'transfer_in', 'stock_transfers', $t->id, $t->code, $u->id, 'Penerimaan transfer');
                }
            }
            if ($disc && ! $notes) {
                throw ValidationException::withMessages(['receive_notes' => 'Ada selisih jumlah: catatan penerimaan wajib diisi.']);
            }
            $t->update(['status' => 'diterima', 'received_by' => $u->id, 'received_at' => now(), 'receive_notes' => $notes, 'has_discrepancy' => $disc]);
            ActivityLogger::log('transfer.receive', "Menerima transfer {$t->code}".($disc ? ' (ADA SELISIH)' : ''), $t, $u->id);
            return $t;
        });
    }

    public function cancelTransfer(User $u, StockTransfer $t, string $reason): StockTransfer
    {
        return DB::transaction(function () use ($u, $t, $reason) {
            $t = StockTransfer::lockForUpdate()->findOrFail($t->id);
            $privileged = $u->isAdmin() || $u->isKepala();

            if ($t->status === 'diajukan') {
                if (! ($privileged || (int) $t->created_by === (int) $u->id)) $this->deny();
            } elseif ($t->status === 'dalam_perjalanan') {
                if (! $privileged) $this->deny('Hanya Admin/Kepala Gudang yang dapat membatalkan transfer yang sedang dikirim.');
                foreach ($t->details->sortBy('item_id') as $d) {   // kembalikan stok ke gudang asal
                    $this->adjust($d->item_id, $t->from_warehouse_id, $d->quantity_sent, 'transfer_cancel', 'stock_transfers', $t->id, $t->code, $u->id, "Pembatalan: $reason");
                }
            } else {
                $this->mustBe($t, 'diajukan');
            }
            $t->update(['status' => 'dibatalkan', 'cancelled_by' => $u->id, 'cancelled_at' => now(), 'cancel_reason' => $reason]);
            ActivityLogger::log('transfer.cancel', "Membatalkan transfer {$t->code}: $reason", $t, $u->id);
            return $t;
        });
    }

    private function mustBe(StockTransfer $t, string $status): void
    {
        if ($t->status !== $status) {
            throw ValidationException::withMessages(['status' => "Status transfer saat ini \"{$t->status}\"; aksi tidak dapat dilakukan."]);
        }
    }

    // ------------------------------------------------------------- stock opname
    public function createOpname(User $u, ?int $warehouseId, ?string $notes): StockOpname
    {
        $wid = $this->resolveWarehouse($u, $warehouseId);
        if (StockOpname::where('warehouse_id', $wid)->whereIn('status', ['draft', 'diajukan', 'ditolak'])->exists()) {
            throw ValidationException::withMessages(['warehouse_id' => 'Masih ada opname yang belum selesai di gudang ini.']);
        }
        return DB::transaction(function () use ($u, $wid, $notes) {
            $op = StockOpname::create([
                'code' => DocNo::make('OPN'), 'warehouse_id' => $wid, 'opname_date' => now()->toDateString(),
                'status' => 'draft', 'notes' => $notes, 'created_by' => $u->id,
            ]);
            
            $stocks = Stock::where('warehouse_id', $wid)->pluck('quantity', 'item_id');
            
            // Hanya mengambil barang aktif yang kategorinya terdaftar di gudang ini
            $allowedCatIds = Warehouse::findOrFail($wid)->categories()->pluck('categories.id');
            $items = Item::where('is_active', true)->whereIn('category_id', $allowedCatIds)->orderBy('code')->get(['id']);

            foreach ($items as $item) {
                $op->details()->create(['item_id' => $item->id, 'system_qty' => (int) ($stocks[$item->id] ?? 0)]);
            }
            ActivityLogger::log('opname.create', "Memulai stock opname {$op->code}", $op, $u->id);
            return $op;
        });
    }

    /** $rows: [detail_id => ['physical' => int|null, 'note' => string|null]] */
    public function saveOpname(User $u, StockOpname $op, array $rows, bool $submit): StockOpname
    {
        if (! $u->canOperateWarehouse($op->warehouse_id)) $this->deny();
        if (! $op->isEditable()) {
            throw ValidationException::withMessages(['status' => 'Opname tidak dapat diubah pada status ini.']);
        }
        return DB::transaction(function () use ($u, $op, $rows, $submit) {
            foreach ($op->details as $d) {                       // hanya detail milik opname ini (anti-IDOR)
                $r = $rows[$d->id] ?? null;
                $phys = ($r && isset($r['physical']) && $r['physical'] !== '') ? (int) $r['physical'] : null;
                if ($submit && $phys === null) {
                    throw ValidationException::withMessages(['rows' => 'Semua barang harus diisi jumlah fisiknya sebelum dikirim.']);
                }
                $d->update([
                    'physical_qty' => $phys,
                    'difference'   => $phys === null ? 0 : $phys - $d->system_qty,
                    'note'         => $r['note'] ?? null,
                ]);
            }
            $op->update(['status' => $submit ? 'diajukan' : 'draft', 'submitted_at' => $submit ? now() : null, 'review_notes' => $submit ? null : $op->review_notes]);
            ActivityLogger::log($submit ? 'opname.submit' : 'opname.save', ($submit ? 'Mengirim' : 'Menyimpan').' hasil opname '.$op->code, $op, $u->id);
            return $op;
        });
    }

    /** Hanya Kepala Gudang. Disetujui -> selisih dijadikan penyesuaian stok + tercatat di movement. */
    public function reviewOpname(User $u, StockOpname $op, bool $approve, ?string $notes): StockOpname
    {
        if (! $u->isKepala()) $this->deny('Hanya Kepala Gudang yang dapat menyetujui/menolak opname.');
        return DB::transaction(function () use ($u, $op, $approve, $notes) {
            $op = StockOpname::lockForUpdate()->findOrFail($op->id);
            if ($op->status !== 'diajukan') {
                throw ValidationException::withMessages(['status' => 'Opname tidak berstatus "diajukan".']);
            }
            if ($approve) {
                foreach ($op->details->where('difference', '!=', 0)->sortBy('item_id') as $d) {
                    $this->adjust($d->item_id, $op->warehouse_id, $d->difference, 'opname_adjust', 'stock_opnames', $op->id, $op->code, $u->id, 'Penyesuaian hasil stock opname');
                }
            } elseif (! $notes) {
                throw ValidationException::withMessages(['review_notes' => 'Alasan penolakan wajib diisi.']);
            }
            $op->update(['status' => $approve ? 'disetujui' : 'ditolak', 'reviewed_by' => $u->id, 'reviewed_at' => now(), 'review_notes' => $notes]);
            ActivityLogger::log($approve ? 'opname.approve' : 'opname.reject', ($approve ? 'Menyetujui' : 'Menolak')." opname {$op->code}", $op, $u->id);
            return $op;
        });
    }
}