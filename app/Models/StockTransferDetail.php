<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransferDetail extends Model
{
    public $timestamps = false;
    protected $fillable = ['stock_transfer_id', 'item_id', 'quantity_sent', 'quantity_received'];

    public function item(): BelongsTo { return $this->belongsTo(Item::class)->withTrashed(); }
}
