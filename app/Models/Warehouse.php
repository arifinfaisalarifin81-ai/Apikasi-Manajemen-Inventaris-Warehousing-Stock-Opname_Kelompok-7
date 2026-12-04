<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'city', 'address', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    // Query Scope (Modul 2)
    public function scopeAktif($query) { return $query->where('is_active', true); }

    public function locations(): HasMany { return $this->hasMany(WarehouseLocation::class); }
    public function stocks(): HasMany { return $this->hasMany(Stock::class); }

    /** Many-to-many ke barang, tabel pivot = stocks (menyimpan quantity). */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'stocks')->withPivot('quantity')->withTimestamps();
    }

    /** Many-to-many ke kategori yang diizinkan di gudang ini (tabel pivot = category_warehouse). */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_warehouse')->withTimestamps();
    }
}