<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseLocation extends Model
{
    protected $fillable = ['warehouse_id', 'code', 'name', 'zone'];

    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
}
