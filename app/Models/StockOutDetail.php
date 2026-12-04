<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOutDetail extends Model
{
    public $timestamps = false;
    protected $fillable = ['stock_out_id', 'item_id', 'quantity'];

    public function item(): BelongsTo { return $this->belongsTo(Item::class)->withTrashed(); }
}
