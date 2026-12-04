<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransfer extends Model
{
    protected $fillable = ['code', 'from_warehouse_id', 'to_warehouse_id', 'transfer_date', 'status', 'notes',
        'created_by', 'approved_by', 'approved_at', 'approval_notes', 'received_by', 'received_at', 'receive_notes',
        'has_discrepancy', 'cancelled_by', 'cancelled_at', 'cancel_reason'];

    protected function casts(): array
    {
        return [
        'transfer_date' => 'date', 'approved_at' => 'datetime', 'received_at' => 'datetime',
        'cancelled_at' => 'datetime', 'has_discrepancy' => 'boolean',
    ];
    }

    // Query Scope (Modul 2)
    public function scopeDiajukan(Builder $q): Builder { return $q->where('status', 'diajukan'); }
    public function scopeDalamPerjalanan(Builder $q): Builder { return $q->where('status', 'dalam_perjalanan'); }

    public function fromWarehouse(): BelongsTo { return $this->belongsTo(Warehouse::class, 'from_warehouse_id'); }
    public function toWarehouse(): BelongsTo { return $this->belongsTo(Warehouse::class, 'to_warehouse_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function receiver(): BelongsTo { return $this->belongsTo(User::class, 'received_by'); }
    public function canceller(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by'); }
    public function details(): HasMany { return $this->hasMany(StockTransferDetail::class); }

    /** Staff hanya melihat transfer yang melibatkan gudangnya (kirim atau terima). */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return $u->isStaff()
            ? $q->where(fn ($w) => $w->where('from_warehouse_id', $u->warehouse_id)->orWhere('to_warehouse_id', $u->warehouse_id))
            : $q;
    }
}
