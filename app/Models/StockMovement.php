<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['item_id', 'warehouse_id', 'type', 'quantity', 'balance_after', 'reference_type',
        'reference_id', 'reference_code', 'notes', 'user_id', 'created_at'];

    public function item(): BelongsTo { return $this->belongsTo(Item::class)->withTrashed(); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
