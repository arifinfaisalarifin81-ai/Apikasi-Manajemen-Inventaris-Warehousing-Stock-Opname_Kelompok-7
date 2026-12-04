<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\StockResource;
use App\Models\Stock;
use Illuminate\Http\Request;

class StockController extends Controller
{
    /** Staff otomatis dikunci ke gudangnya (anti-IDOR); Admin/Kepala boleh memfilter gudang. */
    public function index(Request $request)
    {
        $request->validate([
            'q'            => ['nullable', 'string', 'max:60'],
            'warehouse_id' => ['nullable', 'integer'],
            'category_id'  => ['nullable', 'integer'],
            'low'          => ['nullable', 'boolean'],
            'per_page'     => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);
        $wid = $request->user()->scopedWarehouseId() ?? ($request->filled('warehouse_id') ? $request->integer('warehouse_id') : null);

        $stocks = Stock::query()
            ->join('items', 'items.id', '=', 'stocks.item_id')->whereNull('items.deleted_at')
            ->select('stocks.*')
            ->with(['item.category', 'item.unit', 'warehouse', 'location'])
            ->diGudang($wid)
            ->when($request->filled('category_id'), fn ($q) => $q->where('items.category_id', $request->integer('category_id')))
            ->when($request->boolean('low'), fn ($q) => $q->whereColumn('stocks.quantity', '<=', 'items.min_stock'))
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%'.addcslashes($request->string('q')->toString(), '%_\\').'%';
                $q->where(fn ($w) => $w->where('items.name', 'like', $like)->orWhere('items.code', 'like', $like));
            })
            ->orderBy('items.code')->paginate($request->integer('per_page', 10000));

        return StockResource::collection($stocks);
    }
}