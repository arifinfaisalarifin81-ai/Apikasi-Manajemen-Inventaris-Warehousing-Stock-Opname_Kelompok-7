<?php

namespace App\Policies;

use App\Models\StockOut;
use App\Models\User;

class StockOutPolicy
{
    public function viewAny(User $user): bool { return true; }

    public function view(User $user, StockOut $stockOut): bool
    {
        return ! $user->isStaff() || (int) $stockOut->created_by === (int) $user->id;
    }

    public function create(User $user): bool { return $user->can('catat barang keluar'); }

    public function cancel(User $user, StockOut $stockOut): bool
    {
        return $user->can('batalkan transaksi') && $stockOut->status === 'selesai';
    }
}
