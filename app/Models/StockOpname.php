<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    protected $fillable = ['code', 'warehouse_id', 'opname_date', 'status', 'notes', 'created_by', 'submitted_at',
        'reviewed_by', 'reviewed_at', 'review_notes'];

    protected function casts(): array
    {
        return ['opname_date' => 'date', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    // Query Scope (Modul 2)
    public function scopeDiajukan(Builder $q): Builder { return $q->where('status', 'diajukan'); }
    public function scopeBerjalan(Builder $q): Builder { return $q->whereIn('status', ['draft', 'diajukan', 'ditolak']); }

    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function details(): HasMany { return $this->hasMany(StockOpnameDetail::class); }

    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return $u->isStaff() ? $q->where('warehouse_id', $u->warehouse_id) : $q;
    }

    public function isEditable(): bool { return in_array($this->status, ['draft', 'ditolak'], true); }
}
