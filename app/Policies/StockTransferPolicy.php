<?php

namespace App\Policies;

use App\Models\StockTransfer;
use App\Models\User;

class StockTransferPolicy
{
    public function viewAny(User $user): bool { return true; }

    /** Staff hanya boleh melihat transfer yang melibatkan gudangnya (kirim atau terima). */
    public function view(User $user, StockTransfer $transfer): bool
    {
        return ! $user->isStaff()
            || in_array((int) $user->warehouse_id, [(int) $transfer->from_warehouse_id, (int) $transfer->to_warehouse_id], true);
    }

    public function create(User $user): bool { return $user->can('ajukan transfer'); }

    /** Hanya Kepala Gudang, hanya saat status "diajukan". */
    public function approve(User $user, StockTransfer $transfer): bool
    {
        return $user->can('setujui transfer') && $transfer->status === 'diajukan';
    }

    /** Staff gudang TUJUAN (atau Admin) saat barang "dalam_perjalanan". */
    public function receive(User $user, StockTransfer $transfer): bool
    {
        return $user->can('terima transfer')
            && $transfer->status === 'dalam_perjalanan'
            && $user->canOperateWarehouse($transfer->to_warehouse_id);
    }

    public function cancel(User $user, StockTransfer $transfer): bool
    {
        $privileged = $user->isAdmin() || $user->isKepala();
        return match ($transfer->status) {
            'diajukan'         => $privileged || (int) $transfer->created_by === (int) $user->id,
            'dalam_perjalanan' => $privileged,
            default            => false,
        };
    }
}
