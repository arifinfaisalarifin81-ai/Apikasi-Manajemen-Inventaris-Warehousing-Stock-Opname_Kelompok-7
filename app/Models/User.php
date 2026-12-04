<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    // Mass assignment (Modul 3): hanya kolom ini yang boleh diisi.
    // Role TIDAK ada di sini: role diatur lewat Spatie (assignRole/syncRoles).
    protected $fillable = ['name', 'email', 'password', 'warehouse_id', 'phone', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }

    // ---- Role (Spatie Laravel-Permission, Modul 5) ----
    private ?string $roleCache = null;

    public function roleSlug(): ?string
    {
        return $this->roleCache ??= $this->getRoleNames()->first();
    }

    public function getRoleAttribute(): ?string { return $this->roleSlug(); }

    public function getRoleLabelAttribute(): string
    {
        return config('wms.roles')[$this->roleSlug()] ?? '-';
    }

    public function isAdmin(): bool { return $this->hasRole('admin'); }
    public function isKepala(): bool { return $this->hasRole('kepala_gudang'); }
    public function isStaff(): bool { return $this->hasRole('staff'); }

    /** Admin & Kepala Gudang boleh melihat semua gudang; Staff hanya gudangnya. */
    public function canViewWarehouse(int $warehouseId): bool
    {
        return ! $this->isStaff() || (int) $this->warehouse_id === $warehouseId;
    }

    /** Hanya Admin (semua gudang) dan Staff (gudang tugas) yang boleh bertransaksi. */
    public function canOperateWarehouse(int $warehouseId): bool
    {
        return $this->isAdmin() || ($this->isStaff() && (int) $this->warehouse_id === $warehouseId);
    }

    /** ID gudang yang dikunci untuk user (null = semua gudang). */
    public function scopedWarehouseId(): ?int
    {
        return $this->isStaff() ? (int) $this->warehouse_id : null;
    }
}
