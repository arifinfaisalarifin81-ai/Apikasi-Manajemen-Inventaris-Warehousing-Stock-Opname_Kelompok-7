<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['code', 'name', 'category_id', 'unit_id', 'description', 'min_stock', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'min_stock' => 'integer'];
    }

    // Query Scope (Modul 2): Item::aktif()->get()
    public function scopeAktif($query) { return $query->where('is_active', true); }

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function stocks(): HasMany { return $this->hasMany(Stock::class); }

    public function warehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class, 'stocks')->withPivot('quantity')->withTimestamps();
    }
}
