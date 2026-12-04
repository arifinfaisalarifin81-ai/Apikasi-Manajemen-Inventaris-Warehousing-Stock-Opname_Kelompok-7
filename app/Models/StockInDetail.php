<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockInDetail extends Model
{
    public $timestamps = false;
    protected $fillable = ['stock_in_id', 'item_id', 'location_id', 'quantity'];

    public function item(): BelongsTo { return $this->belongsTo(Item::class)->withTrashed(); }
    public function location(): BelongsTo { return $this->belongsTo(WarehouseLocation::class, 'location_id'); }
}
