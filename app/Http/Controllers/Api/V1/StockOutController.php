<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockOutRequest;
use App\Http\Resources\V1\StockTransactionResource;
use App\Models\StockOut;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StockOutController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', StockOut::class);
        return StockTransactionResource::collection(StockOut::with('warehouse')->visibleTo($request->user())->latest('id')->paginate(20));
    }

    public function store(StoreStockOutRequest $request, InventoryService $svc)
    {
        $rec = $svc->createStockOut($request->user(), $request->validated());
        return (new StockTransactionResource($rec->load(['warehouse', 'details.item'])))->response()->setStatusCode(201);
    }

    public function show(StockOut $stockOut)
    {
        Gate::authorize('view', $stockOut);
        return new StockTransactionResource($stockOut->load(['warehouse', 'details.item']));
    }
}
