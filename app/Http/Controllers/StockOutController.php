<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockOutRequest;
use App\Models\StockOut;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StockOutController extends StockTransactionController
{
    protected function kind(): string { return 'out'; }

    public function store(StoreStockOutRequest $request)
    {
        $rec = $this->svc->createStockOut($request->user(), $request->validated());
        return redirect()->route('stock-outs.show', $rec)->with('success', "Transaksi {$rec->code} berhasil disimpan.");
    }

    public function show(StockOut $stockOut) { return $this->render($stockOut); }

    public function cancel(Request $request, StockOut $stockOut)
    {
        Gate::authorize('cancel', $stockOut);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']]);
        $this->svc->cancelStockOut($request->user(), $stockOut, $data['reason']);
        return back()->with('success', 'Transaksi dibatalkan dan stok dikoreksi.');
    }
}
