<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockInRequest;
use App\Http\Resources\V1\StockTransactionResource;
use App\Models\StockIn;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StockInController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', StockIn::class);
        return StockTransactionResource::collection(StockIn::with('warehouse')->visibleTo($request->user())->latest('id')->paginate(20));
    }

    public function store(StoreStockInRequest $request, InventoryService $svc)
    {
        $rec = $svc->createStockIn($request->user(), $request->validated());
        return (new StockTransactionResource($rec->load(['warehouse', 'details.item'])))->response()->setStatusCode(201);
    }

    public function show(StockIn $stockIn)
    {
        Gate::authorize('view', $stockIn);
        return new StockTransactionResource($stockIn->load(['warehouse', 'details.item']));
    }
}
