<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameDetail extends Model
{
    public $timestamps = false;
    protected $fillable = ['stock_opname_id', 'item_id', 'system_qty', 'physical_qty', 'difference', 'note'];

    public function item(): BelongsTo { return $this->belongsTo(Item::class)->withTrashed(); }
}
