<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, StockMovement, StockOpname, StockTransfer, User, Warehouse};
use App\Services\DashboardService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard per role = halaman SPA (Inertia + Vue, Modul 7).
 * Controller tetap menangani routing/otorisasi; data dikirim sebagai props.
 */
class DashboardController extends Controller
{
    public function __construct(private DashboardService $dash) {}

    /** Setelah login: arahkan ke dashboard sesuai role. */
    public function redirect(): RedirectResponse
    {
        return match (auth()->user()->roleSlug()) {
            'admin'         => redirect()->route('admin.dashboard'),
            'kepala_gudang' => redirect()->route('kepala.dashboard'),
            'staff'         => redirect()->route('staff.dashboard'),
            default         => abort(403, 'Role tidak dikenali.'),
        };
    }

    public function admin(): Response
    {
        return Inertia::render('Dashboard/Admin', [
            'summary'    => $this->dash->summary(null),
            'chart'      => $this->dash->series(null),
            'warehouses' => $this->dash->perWarehouse(),
            'low'        => $this->dash->lowStock(null),
            'logs'       => $this->logs(8),
            'users'      => User::count(),
            'pending'    => StockOpname::diajukan()->count() + StockTransfer::diajukan()->count(),
        ]);
    }

    public function kepala(): Response
    {
        return Inertia::render('Dashboard/Kepala', [
            'summary'    => $this->dash->summary(null),
            'chart'      => $this->dash->series(null),
            'warehouses' => $this->dash->perWarehouse(),
            'low'        => $this->dash->lowStock(null),
            'opnames'    => StockOpname::with(['warehouse', 'creator'])->diajukan()->latest('id')->limit(6)->get()
                ->map(fn ($o) => ['id' => $o->id, 'code' => $o->code, 'sub' => $o->warehouse->name.' · '.$o->creator->name])->all(),
            'transfers'  => StockTransfer::with(['fromWarehouse', 'toWarehouse', 'creator'])->diajukan()->latest('id')->limit(6)->get()
                ->map(fn ($t) => ['id' => $t->id, 'code' => $t->code, 'sub' => $t->fromWarehouse->name.' → '.$t->toWarehouse->name.' · '.$t->creator->name])->all(),
            'transit'    => StockTransfer::with(['fromWarehouse', 'toWarehouse'])->dalamPerjalanan()->latest('id')->limit(5)->get()
                ->map(fn ($t) => ['id' => $t->id, 'code' => $t->code, 'sub' => $t->fromWarehouse->name.' → '.$t->toWarehouse->name])->all(),
            'discrepancy' => StockTransfer::where('has_discrepancy', true)->count(),
            'logs'       => $this->logs(6),
        ]);
    }

    public function staff(): Response
    {
        $u = auth()->user();
        $wid = $u->scopedWarehouseId();
        $opname = StockOpname::where('warehouse_id', $wid)->berjalan()->latest('id')->first();

        return Inertia::render('Dashboard/Staff', [
            'warehouse' => Warehouse::find($wid)?->name,
            'summary'   => $this->dash->summary($wid),
            'chart'     => $this->dash->series($wid),
            'low'       => $this->dash->lowStock($wid),
            'incoming'  => StockTransfer::with('fromWarehouse')->where('to_warehouse_id', $wid)->dalamPerjalanan()->latest('id')->get()
                ->map(fn ($t) => ['id' => $t->id, 'code' => $t->code, 'sub' => 'dari '.$t->fromWarehouse->name])->all(),
            'outgoing'  => StockTransfer::with('toWarehouse')->where('from_warehouse_id', $wid)->whereIn('status', ['diajukan', 'dalam_perjalanan'])->latest('id')->limit(5)->get()
                ->map(fn ($t) => ['id' => $t->id, 'code' => $t->code, 'sub' => '→ '.$t->toWarehouse->name, 'status' => $t->status])->all(),
            'opname'    => $opname ? ['id' => $opname->id, 'code' => $opname->code, 'date' => $opname->opname_date->format('d M Y'), 'status' => $opname->status, 'editable' => $opname->isEditable()] : null,
            'mine'      => StockMovement::with('item')->where('user_id', $u->id)->latest('id')->limit(8)->get()
                ->map(fn ($m) => ['id' => $m->id, 'time' => $m->created_at->format('d M H:i'), 'item' => $m->item->name, 'type' => strtoupper(str_replace('_', ' ', $m->type)), 'qty' => $m->quantity])->all(),
        ]);
    }

    private function logs(int $n): array
    {
        return ActivityLog::with('user')->latest('id')->limit($n)->get()
            ->map(fn ($l) => ['id' => $l->id, 'time' => $l->created_at->format('d M H:i'), 'user' => $l->user?->name ?? 'Sistem', 'action' => $l->action, 'description' => $l->description])->all();
    }
}
