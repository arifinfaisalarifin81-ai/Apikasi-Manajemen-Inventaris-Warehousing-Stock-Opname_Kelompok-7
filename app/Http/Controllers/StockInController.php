<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockInRequest;
use App\Models\StockIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StockInController extends StockTransactionController
{
    protected function kind(): string { return 'in'; }

    public function store(StoreStockInRequest $request)
    {
        $rec = $this->svc->createStockIn($request->user(), $request->validated());
        return redirect()->route('stock-ins.show', $rec)->with('success', "Transaksi {$rec->code} berhasil disimpan.");
    }

    public function show(StockIn $stockIn) { return $this->render($stockIn); }

    public function cancel(Request $request, StockIn $stockIn)
    {
        Gate::authorize('cancel', $stockIn);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']]);
        $this->svc->cancelStockIn($request->user(), $stockIn, $data['reason']);
        return back()->with('success', 'Transaksi dibatalkan dan stok dikoreksi.');
    }
}
