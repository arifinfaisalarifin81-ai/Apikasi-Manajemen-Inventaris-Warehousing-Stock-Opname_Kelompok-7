<?php

use App\Http\Controllers\{DashboardController, MasterController, OpnameController, ProfileController, ReportController,
    StockController, StockInController, StockOutController, TransferController};
use App\Models\{StockIn, StockOut, StockTransfer, StockOpname};
use Illuminate\Support\Facades\Route;

// Parameter model hanya angka (anti tebak-path); implicit Route Model Binding (Modul 3)
Route::pattern('stock_in', '[0-9]+');
Route::pattern('stock_out', '[0-9]+');
Route::pattern('transfer', '[0-9]+');
Route::pattern('opname', '[0-9]+');

Route::view('/', 'welcome')->name('home');
require __DIR__.'/auth.php';

Route::middleware(['auth', 'active'])->group(function () {
    // Setelah login -> dashboard sesuai role (role: = middleware Spatie, Modul 5)
    Route::get('/dashboard', [DashboardController::class, 'redirect'])->name('dashboard');
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])->middleware('role:admin')->name('admin.dashboard');
    Route::get('/kepala/dashboard', [DashboardController::class, 'kepala'])->middleware('role:kepala_gudang')->name('kepala.dashboard');
    Route::get('/staff/dashboard', [DashboardController::class, 'staff'])->middleware('role:staff')->name('staff.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // Master data (whitelist resource; hak akses per role di config/wms.php)
    Route::prefix('master/{resource}')->name('master.')
        ->where(['resource' => 'categories|units|suppliers|items|warehouses|locations|users', 'id' => '[0-9]+'])
        ->group(function () {
            Route::get('/', [MasterController::class, 'index'])->name('index');
            Route::get('/create', [MasterController::class, 'create'])->name('create');
            Route::post('/', [MasterController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [MasterController::class, 'edit'])->name('edit');
            Route::put('/{id}', [MasterController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterController::class, 'destroy'])->name('destroy');
        });

    Route::get('/stocks', [StockController::class, 'index'])->name('stocks.index');

    // Barang masuk & keluar: Resource Controller. create/store dibatasi middleware can: (Modul 6.9);
    // didaftarkan lebih dulu agar /create tidak tertangkap route show.
    Route::resource('stock-ins', StockInController::class)->only(['create', 'store'])->middleware('can:create,'.StockIn::class);
    Route::resource('stock-ins', StockInController::class)->only(['index', 'show']);
    Route::post('stock-ins/{stock_in}/cancel', [StockInController::class, 'cancel'])->middleware('can:cancel,stock_in')->name('stock-ins.cancel');

    Route::resource('stock-outs', StockOutController::class)->only(['create', 'store'])->middleware('can:create,'.StockOut::class);
    Route::resource('stock-outs', StockOutController::class)->only(['index', 'show']);
    Route::post('stock-outs/{stock_out}/cancel', [StockOutController::class, 'cancel'])->middleware('can:cancel,stock_out')->name('stock-outs.cancel');

    // Transfer antar gudang
    Route::resource('transfers', TransferController::class)->only(['create', 'store'])->middleware('can:create,'.StockTransfer::class);
    Route::resource('transfers', TransferController::class)->only(['index', 'show']);
    Route::post('transfers/{transfer}/approve', [TransferController::class, 'approve'])->middleware('can:approve,transfer')->name('transfers.approve');
    Route::post('transfers/{transfer}/reject', [TransferController::class, 'reject'])->middleware('can:approve,transfer')->name('transfers.reject');
    Route::post('transfers/{transfer}/receive', [TransferController::class, 'receive'])->middleware('can:receive,transfer')->name('transfers.receive');
    Route::post('transfers/{transfer}/cancel', [TransferController::class, 'cancel'])->middleware('can:cancel,transfer')->name('transfers.cancel');

    // Stock opname
    Route::resource('opnames', OpnameController::class)->only(['create', 'store'])->middleware('can:create,'.StockOpname::class);
    Route::resource('opnames', OpnameController::class)->only(['index', 'show', 'update']);
    Route::post('opnames/{opname}/review', [OpnameController::class, 'review'])->middleware('can:review,opname')->name('opnames.review');

    // Laporan & log aktivitas
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{type}', [ReportController::class, 'show'])
        ->where('type', 'stock|stock-in|stock-out|opname|movement|transfer|activity')->name('reports.show');
});
