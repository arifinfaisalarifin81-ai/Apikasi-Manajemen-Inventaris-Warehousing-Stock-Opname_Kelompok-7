<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\{ReceiveTransferRequest, ReviewRequest, StoreTransferRequest};
use App\Http\Resources\V1\TransferResource;
use App\Models\StockTransfer;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TransferController extends Controller
{
    public function __construct(private InventoryService $svc) {}

    private function res(StockTransfer $t): TransferResource
    {
        return new TransferResource($t->load(['fromWarehouse', 'toWarehouse', 'details.item']));
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', StockTransfer::class);
        return TransferResource::collection(
            StockTransfer::with(['fromWarehouse', 'toWarehouse'])->visibleTo($request->user())
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
                ->latest('id')->paginate(20)
        );
    }

    public function show(StockTransfer $transfer)
    {
        Gate::authorize('view', $transfer);
        return $this->res($transfer);
    }

    public function store(StoreTransferRequest $request)
    {
        return $this->res($this->svc->createTransfer($request->user(), $request->validated()))->response()->setStatusCode(201);
    }

    public function approve(ReviewRequest $request, StockTransfer $transfer)
    {
        Gate::authorize('approve', $transfer);
        return $this->res($this->svc->approveTransfer($request->user(), $transfer, $request->input('notes')));
    }

    public function reject(ReviewRequest $request, StockTransfer $transfer)
    {
        Gate::authorize('approve', $transfer);
        $request->validate(['notes' => ['required', 'string', 'min:5', 'max:500']]);
        return $this->res($this->svc->rejectTransfer($request->user(), $transfer, $request->input('notes')));
    }

    public function receive(ReceiveTransferRequest $request, StockTransfer $transfer)
    {
        Gate::authorize('receive', $transfer);
        return $this->res($this->svc->receiveTransfer($request->user(), $transfer, $request->input('received'), $request->input('receive_notes')));
    }

    public function cancel(ReviewRequest $request, StockTransfer $transfer)
    {
        Gate::authorize('cancel', $transfer);
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']]);
        return $this->res($this->svc->cancelTransfer($request->user(), $transfer, $request->input('reason')));
    }
}
