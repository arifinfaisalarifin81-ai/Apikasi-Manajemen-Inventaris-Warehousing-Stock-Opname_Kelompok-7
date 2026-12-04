<?php

namespace App\Policies;

use App\Models\StockOpname;
use App\Models\User;

class StockOpnamePolicy
{
    public function viewAny(User $user): bool { return true; }

    public function view(User $user, StockOpname $opname): bool
    {
        return $user->canViewWarehouse($opname->warehouse_id);
    }

    public function create(User $user): bool { return $user->can('hitung opname'); }

    /** Input hitung fisik: hanya saat draft/ditolak dan di gudang tugasnya. */
    public function update(User $user, StockOpname $opname): bool
    {
        return $user->can('hitung opname') && $opname->isEditable() && $user->canOperateWarehouse($opname->warehouse_id);
    }

    /** Persetujuan: hanya Kepala Gudang. */
    public function review(User $user, StockOpname $opname): bool
    {
        return $user->can('setujui opname') && $opname->status === 'diajukan';
    }
}
