<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function items(): HasMany { return $this->hasMany(Item::class); }

    /** Many-to-many ke gudang yang menyediakan kategori ini (tabel pivot = category_warehouse). */
    public function warehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class, 'category_warehouse')->withTimestamps();
    }
}