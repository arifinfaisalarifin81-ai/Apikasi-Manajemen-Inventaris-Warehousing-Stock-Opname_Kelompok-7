<?php

namespace App\Http\Controllers;

use App\Models\{Item, Stock, Supplier, Warehouse, WarehouseLocation};
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Basis Resource Controller untuk Barang Masuk (StockInController) & Keluar (StockOutController).
 * Route Model Binding + Policy (Gate::authorize) dipakai pada tiap method.
 */
abstract class StockTransactionController extends Controller
{
    public function __construct(protected InventoryService $svc) {}

    abstract protected function kind(): string;   // 'in' | 'out'

    protected function model(): string { return $this->kind() === 'in' ? \App\Models\StockIn::class : \App\Models\StockOut::class; }
    protected function slug(): string { return $this->kind() === 'in' ? 'stock-ins' : 'stock-outs'; }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', $this->model());
        $u = $request->user();

        $rows = $this->model()::query()->with(['warehouse', 'creator', 'details'])->visibleTo($u)
            ->when($u->scopedWarehouseId() === null && $request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('transaction_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('transaction_date', '<=', $request->date('to')))
            ->when($request->filled('q'), fn ($q) => $q->where('code', 'like', '%'.addcslashes($request->string('q')->toString(), '%_\\').'%'))
            ->latest('id')->paginate(12)->withQueryString();

        return view('transactions.index', [
            'kind' => $this->kind(), 'slug' => $this->slug(), 'rows' => $rows,
            'warehouses' => $u->isStaff() ? collect() : Warehouse::orderBy('name')->get(),
            'canCreate' => $u->can('create', $this->model()),
        ]);
    }

    public function create(Request $request)
    {
        Gate::authorize('create', $this->model());
        $wid = $request->user()->scopedWarehouseId();

        return view('transactions.create', [
            'kind' => $this->kind(), 'slug' => $this->slug(),
            'warehouses' => $wid ? Warehouse::whereKey($wid)->get() : Warehouse::aktif()->orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'items' => Item::with('unit')->aktif()->orderBy('code')->get(),
            'locations' => WarehouseLocation::orderBy('code')->get(['id', 'code', 'name', 'warehouse_id']),
            'stockMap' => Stock::when($wid, fn ($q) => $q->where('warehouse_id', $wid))->get(['item_id', 'warehouse_id', 'quantity'])
                ->groupBy('warehouse_id')->map(fn ($g) => $g->pluck('quantity', 'item_id'))->all(),
        ]);
    }

    protected function render($record)
    {
        Gate::authorize('view', $record);   // anti-IDOR: Policy memeriksa kepemilikan
        $with = ['warehouse', 'creator', 'canceller', 'details.item.unit'];
        if ($this->kind() === 'in') { $with[] = 'supplier'; $with[] = 'details.location'; }
        return view('transactions.show', ['kind' => $this->kind(), 'slug' => $this->slug(), 'rec' => $record->load($with)]);
    }
}
