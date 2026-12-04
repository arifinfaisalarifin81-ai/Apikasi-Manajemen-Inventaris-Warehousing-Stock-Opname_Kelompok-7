<?php

namespace App\Policies;

use App\Models\StockIn;
use App\Models\User;

/** Policy (Modul 6): "bolehkah pengguna ini melakukan aksi ini pada objek ini?" -> menutup IDOR. */
class StockInPolicy
{
    public function viewAny(User $user): bool { return true; }

    /** Admin/Kepala: semua; Staff: hanya transaksi buatannya sendiri. */
    public function view(User $user, StockIn $stockIn): bool
    {
        return ! $user->isStaff() || (int) $stockIn->created_by === (int) $user->id;
    }

    public function create(User $user): bool { return $user->can('catat barang masuk'); }

    public function cancel(User $user, StockIn $stockIn): bool
    {
        return $user->can('batalkan transaksi') && $stockIn->status === 'selesai';
    }
}
