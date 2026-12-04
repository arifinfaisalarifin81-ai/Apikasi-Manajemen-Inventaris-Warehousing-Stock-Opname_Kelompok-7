<?php

namespace App\Http\Controllers;

use App\Http\Requests\{ReviewRequest, SaveOpnameRequest};
use App\Models\{StockOpname, Warehouse};
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OpnameController extends Controller
{
    public function __construct(private InventoryService $svc) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', StockOpname::class);
        $u = $request->user();
        $rows = StockOpname::with(['warehouse', 'creator'])
            ->withCount(['details as diff_count' => fn ($q) => $q->where('difference', '!=', 0)])
            ->visibleTo($u)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest('id')->paginate(12)->withQueryString();

        return view('opnames.index', ['rows' => $rows, 'canCreate' => $u->can('create', StockOpname::class)]);
    }

    public function create(Request $request)
    {
        Gate::authorize('create', StockOpname::class);
        $wid = $request->user()->scopedWarehouseId();
        return view('opnames.create', ['warehouses' => $wid ? Warehouse::whereKey($wid)->get() : Warehouse::aktif()->get()]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', StockOpname::class);
        $data = $request->validate(['warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'], 'notes' => ['nullable', 'string', 'max:500']]);
        $op = $this->svc->createOpname($request->user(), $data['warehouse_id'] ?? null, $data['notes'] ?? null);
        return redirect()->route('opnames.show', $op)->with('success', "Opname {$op->code} dimulai. Silakan input hasil hitung fisik.");
    }

    public function show(Request $request, StockOpname $opname)
    {
        Gate::authorize('view', $opname);   // anti-IDOR
        $opname->load(['warehouse', 'creator', 'reviewer', 'details.item.unit']);
        return view('opnames.show', [
            'op' => $opname,
            'canEdit' => $request->user()->can('update', $opname),
            'canReview' => $request->user()->can('review', $opname),
        ]);
    }

    /** PUT /opnames/{opname}: simpan draft atau kirim ke Kepala Gudang. */
    public function update(SaveOpnameRequest $request, StockOpname $opname)
    {
        Gate::authorize('update', $opname);
        $submit = $request->input('action') === 'submit';
        $this->svc->saveOpname($request->user(), $opname, $request->input('rows'), $submit);
        return redirect()->route('opnames.show', $opname)->with('success', $submit ? 'Hasil opname dikirim ke Kepala Gudang.' : 'Draft opname tersimpan.');
    }

    public function review(ReviewRequest $request, StockOpname $opname)
    {
        Gate::authorize('review', $opname);
        $request->validate(['decision' => ['required', 'in:approve,reject']]);
        $approve = $request->input('decision') === 'approve';
        $this->svc->reviewOpname($request->user(), $opname, $approve, $request->input('review_notes'));
        return redirect()->route('opnames.show', $opname)->with('success', $approve ? 'Opname disetujui, stok disesuaikan.' : 'Opname ditolak dan dikembalikan ke staff.');
    }
}
