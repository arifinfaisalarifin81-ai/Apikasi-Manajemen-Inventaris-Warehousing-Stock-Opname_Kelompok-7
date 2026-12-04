<?php

namespace App\Http\Controllers;

use App\Models\{Category, Warehouse};
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman Stok Gudang = SPA Inertia. Datanya diambil di sisi klien lewat REST API
 * (GET /api/v1/stocks) memakai Fetch + async/await (Modul 4 & 7).
 */
class StockController extends Controller
{
    public function index(Request $request): Response
    {
        $u = $request->user();
        return Inertia::render('Stocks/Index', [
            'isStaff'    => $u->isStaff(),
            'warehouses' => $u->isStaff() ? [] : Warehouse::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
