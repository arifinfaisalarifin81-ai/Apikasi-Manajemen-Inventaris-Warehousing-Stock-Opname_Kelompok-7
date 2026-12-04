<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    protected $fillable = ['item_id', 'warehouse_id', 'location_id', 'quantity'];

    /** Query Scope: stok <= batas minimum (bergabung ke tabel items, tanpa barang terhapus). */
    public function scopeMenipis($query)
    {
        return $query->join('items', 'items.id', '=', 'stocks.item_id')
            ->whereNull('items.deleted_at')
            ->whereColumn('stocks.quantity', '<=', 'items.min_stock')
            ->select('stocks.*');
    }

    public function scopeDiGudang($query, ?int $warehouseId)
    {
        return $query->when($warehouseId, fn ($q) => $q->where('stocks.warehouse_id', $warehouseId));
    }

    public function item(): BelongsTo { return $this->belongsTo(Item::class)->withTrashed(); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function location(): BelongsTo { return $this->belongsTo(WarehouseLocation::class, 'location_id');
    }
    public function getStockStatusAttribute(): string
{
    if ($this->quantity <= 0) {
        return 'kosong';
    }

    if ($this->quantity <= ($this->item->min_stock ?? 0)) {
        return 'menipis';
    }

    return 'aman';
}
}
