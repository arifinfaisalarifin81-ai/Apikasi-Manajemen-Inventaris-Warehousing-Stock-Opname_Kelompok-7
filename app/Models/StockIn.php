<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockIn extends Model
{
    protected $fillable = ['code', 'warehouse_id', 'supplier_id', 'transaction_date', 'notes', 'status', 'created_by',
        'cancelled_by', 'cancelled_at', 'cancel_reason'];

    protected function casts(): array
    {
        return ['transaction_date' => 'date', 'cancelled_at' => 'datetime'];
    }

    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function canceller(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by'); }
    public function details(): HasMany { return $this->hasMany(StockInDetail::class); }

    /** Staff hanya melihat transaksi miliknya sendiri (anti-IDOR). */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return $u->isStaff() ? $q->where('created_by', $u->id) : $q;
    }
}
