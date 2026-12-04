<?php

use App\Http\Controllers\Api\V1\{AuthController, DashboardController, ItemController, OpnameController, StockController,
    StockInController, StockOutController, TransferController};
use App\Models\{StockIn, StockOut, StockTransfer};
use Illuminate\Support\Facades\Route;

/*
| REST API v1 (Modul 4). Autentikasi: token Bearer Sanctum (aplikasi pihak ketiga) ATAU
| cookie sesi untuk SPA Inertia di domain yang sama (Modul 7).
| Header: Accept: application/json, Authorization: Bearer <token>
*/
Route::prefix('v1')->name('v1.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-login')->name('login');

    Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::apiResource('items', ItemController::class)->only(['index', 'show']);
        Route::get('/stocks', [StockController::class, 'index'])->name('stocks.index');

        // Barang masuk/keluar: baca semua role; tulis dibatasi Policy + middleware can: (Modul 6.8.5)
        Route::post('/stock-ins', [StockInController::class, 'store'])->middleware('can:create,'.StockIn::class)->name('stock-ins.store');
        Route::apiResource('stock-ins', StockInController::class)->only(['index', 'show']);
        Route::post('/stock-outs', [StockOutController::class, 'store'])->middleware('can:create,'.StockOut::class)->name('stock-outs.store');
        Route::apiResource('stock-outs', StockOutController::class)->only(['index', 'show']);

        // Transfer antar gudang
        Route::post('/transfers', [TransferController::class, 'store'])->middleware('can:create,'.StockTransfer::class)->name('transfers.store');
        Route::apiResource('transfers', TransferController::class)->only(['index', 'show']);
        Route::post('/transfers/{transfer}/approve', [TransferController::class, 'approve'])->name('transfers.approve');
        Route::post('/transfers/{transfer}/reject', [TransferController::class, 'reject'])->name('transfers.reject');
        Route::post('/transfers/{transfer}/receive', [TransferController::class, 'receive'])->name('transfers.receive');
        Route::post('/transfers/{transfer}/cancel', [TransferController::class, 'cancel'])->name('transfers.cancel');

        Route::get('/opnames', [OpnameController::class, 'index'])->name('opnames.index');

        Route::get('/warehouses/{warehouse}/items', [ItemController::class, 'getByWarehouse']);
    });
});
