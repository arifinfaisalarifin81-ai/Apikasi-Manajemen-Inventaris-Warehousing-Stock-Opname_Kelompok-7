<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ItemResource;
use App\Models\Item;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $like = $request->filled('q') ? '%'.addcslashes($request->string('q')->toString(), '%_\\').'%' : null;
        $items = Item::with(['category', 'unit'])
            ->when($like, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like)))
            ->orderBy('code')->paginate(min($request->integer('per_page', 10000), 10000));
        return ItemResource::collection($items);
    }

    public function show(Item $item)
    {
        return new ItemResource($item->load(['category', 'unit']));
    }

    public function getByWarehouse(Warehouse $warehouse)
    {
        // Mengambil barang yang kategorinya terdaftar di gudang tersebut
        $allowedCategoryIds = $warehouse->categories()->pluck('categories.id');
        $items = Item::whereIn('category_id', $allowedCategoryIds)->get();

        return response()->json($items);
    }
}