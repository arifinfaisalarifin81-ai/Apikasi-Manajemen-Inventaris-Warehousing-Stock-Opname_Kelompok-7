<?php

namespace App\Http\Controllers;

use App\Http\Requests\{ReceiveTransferRequest, ReviewRequest, StoreTransferRequest};
use App\Models\{Item, Stock, StockMovement, StockTransfer, Warehouse};
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Resource Controller Transfer Antar Gudang (index, create, store, show) + aksi workflow. */
class TransferController extends Controller
{
    public function __construct(private InventoryService $svc) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', StockTransfer::class);
        $u = $request->user();
        $rows = StockTransfer::with(['fromWarehouse', 'toWarehouse', 'creator', 'details'])->visibleTo($u)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('q'), fn ($q) => $q->where('code', 'like', '%'.addcslashes($request->string('q')->toString(), '%_\\').'%'))
            ->latest('id')->paginate(12)->withQueryString();

        return view('transfers.index', ['rows' => $rows, 'canCreate' => $u->can('create', StockTransfer::class)]);
    }

    public function create(Request $request)
    {
        Gate::authorize('create', StockTransfer::class);
        $wid = $request->user()->scopedWarehouseId();

        return view('transfers.create', [
            'fromWarehouses' => $wid ? Warehouse::whereKey($wid)->get() : Warehouse::aktif()->orderBy('name')->get(),
            'allWarehouses'  => Warehouse::aktif()->orderBy('name')->get(),
            'items'    => Item::with('unit')->aktif()->orderBy('code')->get(),
            'stockMap' => Stock::when($wid, fn ($q) => $q->where('warehouse_id', $wid))->get(['item_id', 'warehouse_id', 'quantity'])
                ->groupBy('warehouse_id')->map(fn ($g) => $g->pluck('quantity', 'item_id'))->all(),
        ]);
    }

    public function store(StoreTransferRequest $request)
    {
        $t = $this->svc->createTransfer($request->user(), $request->validated());
        return redirect()->route('transfers.show', $t)->with('success', "Transfer {$t->code} diajukan, menunggu persetujuan Kepala Gudang.");
    }

    public function show(Request $request, StockTransfer $transfer)
    {
        Gate::authorize('view', $transfer);   // anti-IDOR
        $transfer->load(['fromWarehouse', 'toWarehouse', 'creator', 'approver', 'receiver', 'canceller', 'details.item.unit']);
        $u = $request->user();

        return view('transfers.show', [
            't' => $transfer,
            'movements' => StockMovement::with(['item', 'warehouse'])->where('reference_type', 'stock_transfers')->where('reference_id', $transfer->id)->orderBy('id')->get(),
            'canApprove' => $u->can('approve', $transfer),
            'canReceive' => $u->can('receive', $transfer),
            'canCancel'  => $u->can('cancel', $transfer),
        ]);
    }

    public function approve(ReviewRequest $request, StockTransfer $transfer)
    {
        Gate::authorize('approve', $transfer);
        $this->svc->approveTransfer($request->user(), $transfer, $request->input('notes'));
        return back()->with('success', 'Transfer disetujui. Stok gudang asal telah dikurangi, barang berstatus dalam perjalanan.');
    }

    public function reject(ReviewRequest $request, StockTransfer $transfer)
    {
        Gate::authorize('approve', $transfer);
        $request->validate(['notes' => ['required', 'string', 'min:5', 'max:500']]);
        $this->svc->rejectTransfer($request->user(), $transfer, $request->input('notes'));
        return back()->with('success', 'Transfer ditolak.');
    }

    public function receive(ReceiveTransferRequest $request, StockTransfer $transfer)
    {
        Gate::authorize('receive', $transfer);
        $this->svc->receiveTransfer($request->user(), $transfer, $request->input('received'), $request->input('receive_notes'));
        return back()->with('success', 'Penerimaan transfer dikonfirmasi dan stok gudang tujuan diperbarui.');
    }

    public function cancel(ReviewRequest $request, StockTransfer $transfer)
    {
        Gate::authorize('cancel', $transfer);
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']]);
        $this->svc->cancelTransfer($request->user(), $transfer, $request->input('reason'));
        return back()->with('success', 'Transfer dibatalkan.');
    }
}
