<?php

use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\DistributionController as AdminDistributionController;
use App\Http\Controllers\Api\Admin\IncomingStockController as AdminIncomingStockController;
use App\Http\Controllers\Api\Admin\OutgoingStockController as AdminOutgoingStockController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\Admin\PurchaseController as AdminPurchaseController;
use App\Http\Controllers\Api\Admin\StockController as AdminStockController;
use App\Http\Controllers\Api\Admin\SupplierController as AdminSupplierController;
<<<<<<< HEAD
use App\Http\Controllers\Api\Manager\CategoryController as ManagerCategoryController;
use App\Http\Controllers\Api\Manager\ProductController as ManagerProductController;
use App\Http\Controllers\Api\Manager\ReportController as ManagerReportController;
use App\Http\Controllers\Api\Manager\StockController as ManagerStockController;
use App\Http\Controllers\Api\Manager\SupplierController as ManagerSupplierController;
=======
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransactionItemController;
use App\Http\Controllers\Api\TransactionPaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TransiStock REST API
|--------------------------------------------------------------------------
|
| Autentikasi memakai session login aplikasi (session key `auth_user` yang
| diisi oleh AuthController@login), sehingga request API dari halaman Kasir
| cukup membawa cookie session + header X-CSRF-TOKEN.
|
| Middleware:
|   api.auth  -> 401 bila belum login
|   api.role  -> 403 bila role tidak sesuai
|
| Pembagian akses:
|   - Transaksi (baca) : kasir, admin, manager.
|                        Kasir dibatasi hanya transaksi miliknya sendiri
|                        (diterapkan di ApiController::findTransaksi).
|   - Transaksi (tulis): kasir saja (transaksi miliknya sendiri).
|   - Modul Admin      : admin saja (CRUD penuh master data, persediaan,
|                        pemesanan, dan penyesuaian stok).
<<<<<<< HEAD
|   - Modul Manager    : manager saja (CRUD penuh master data barang,
|                        kategori, supplier + monitoring stok, riwayat
|                        mutasi, penyesuaian stok, laporan penjualan, dan
|                        performa produk).
=======
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
|
| Karena memakai cookie session, request tulis wajib menyertakan header
| X-CSRF-TOKEN (token tersedia di <meta name="csrf-token"> halaman aplikasi).
|
*/

Route::prefix('v1')->middleware(['api.auth'])->group(function () {
    // ------------------------------------------------------------- Baca (R)
    Route::middleware(['api.role:kasir,admin,manager'])->group(function () {
        Route::get('/transactions', [TransactionController::class, 'index'])->name('api.transactions.index');
        Route::get('/transactions/{id}', [TransactionController::class, 'show'])->whereNumber('id')->name('api.transactions.show');

        Route::get('/transactions/{id_transaksi}/items', [TransactionItemController::class, 'index'])->whereNumber('id_transaksi')->name('api.transaction-items.index');
        Route::get('/transactions/{id_transaksi}/items/{id_detail}', [TransactionItemController::class, 'show'])->whereNumber(['id_transaksi', 'id_detail'])->name('api.transaction-items.show');

        Route::get('/transactions/{id_transaksi}/payments', [TransactionPaymentController::class, 'index'])->whereNumber('id_transaksi')->name('api.transaction-payments.index');
        Route::get('/transactions/{id_transaksi}/payments/{id_pembayaran}', [TransactionPaymentController::class, 'show'])->whereNumber(['id_transaksi', 'id_pembayaran'])->name('api.transaction-payments.show');
    });

    // --------------------------------------------------- Tulis (C, U, D) — Kasir
    Route::middleware(['api.role:kasir'])->group(function () {
        Route::post('/transactions', [TransactionController::class, 'store'])->name('api.transactions.store');
        Route::match(['put', 'patch'], '/transactions/{id}', [TransactionController::class, 'update'])->whereNumber('id')->name('api.transactions.update');
        Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->whereNumber('id')->name('api.transactions.destroy');
        Route::post('/transactions/{id}/finalize', [TransactionController::class, 'finalize'])->whereNumber('id')->name('api.transactions.finalize');
        Route::post('/transactions/{id}/cancel', [TransactionController::class, 'cancel'])->whereNumber('id')->name('api.transactions.cancel');

        Route::post('/transactions/{id_transaksi}/items', [TransactionItemController::class, 'store'])->whereNumber('id_transaksi')->name('api.transaction-items.store');
        Route::match(['put', 'patch'], '/transactions/{id_transaksi}/items/{id_detail}', [TransactionItemController::class, 'update'])->whereNumber(['id_transaksi', 'id_detail'])->name('api.transaction-items.update');
        Route::delete('/transactions/{id_transaksi}/items/{id_detail}', [TransactionItemController::class, 'destroy'])->whereNumber(['id_transaksi', 'id_detail'])->name('api.transaction-items.destroy');

        Route::post('/transactions/{id_transaksi}/payments', [TransactionPaymentController::class, 'store'])->whereNumber('id_transaksi')->name('api.transaction-payments.store');
        Route::match(['put', 'patch'], '/transactions/{id_transaksi}/payments/{id_pembayaran}', [TransactionPaymentController::class, 'update'])->whereNumber(['id_transaksi', 'id_pembayaran'])->name('api.transaction-payments.update');
        Route::delete('/transactions/{id_transaksi}/payments/{id_pembayaran}', [TransactionPaymentController::class, 'destroy'])->whereNumber(['id_transaksi', 'id_pembayaran'])->name('api.transaction-payments.destroy');
    });

    // ------------------------------------------------------- Modul Admin (CRUD)
    Route::prefix('admin')->middleware(['api.role:admin'])->name('api.admin.')->group(function () {
        // Master data — Barang
        Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
        Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
        Route::get('/products/{id}', [AdminProductController::class, 'show'])->whereNumber('id')->name('products.show');
        Route::match(['put', 'patch'], '/products/{id}', [AdminProductController::class, 'update'])->whereNumber('id')->name('products.update');
        Route::delete('/products/{id}', [AdminProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');

        // Master data — Kategori
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{id}', [AdminCategoryController::class, 'show'])->whereNumber('id')->name('categories.show');
        Route::match(['put', 'patch'], '/categories/{id}', [AdminCategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
        Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');

        // Master data — Supplier
        Route::get('/suppliers', [AdminSupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [AdminSupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{id}', [AdminSupplierController::class, 'show'])->whereNumber('id')->name('suppliers.show');
        Route::match(['put', 'patch'], '/suppliers/{id}', [AdminSupplierController::class, 'update'])->whereNumber('id')->name('suppliers.update');
        Route::delete('/suppliers/{id}', [AdminSupplierController::class, 'destroy'])->whereNumber('id')->name('suppliers.destroy');

        // Persediaan — Barang masuk
        Route::get('/incoming-stocks', [AdminIncomingStockController::class, 'index'])->name('incoming-stocks.index');
        Route::post('/incoming-stocks', [AdminIncomingStockController::class, 'store'])->name('incoming-stocks.store');
        Route::get('/incoming-stocks/{id}', [AdminIncomingStockController::class, 'show'])->whereNumber('id')->name('incoming-stocks.show');
        Route::match(['put', 'patch'], '/incoming-stocks/{id}', [AdminIncomingStockController::class, 'update'])->whereNumber('id')->name('incoming-stocks.update');
        Route::delete('/incoming-stocks/{id}', [AdminIncomingStockController::class, 'destroy'])->whereNumber('id')->name('incoming-stocks.destroy');

        // Persediaan — Barang keluar
        Route::get('/outgoing-stocks', [AdminOutgoingStockController::class, 'index'])->name('outgoing-stocks.index');
        Route::post('/outgoing-stocks', [AdminOutgoingStockController::class, 'store'])->name('outgoing-stocks.store');
        Route::get('/outgoing-stocks/{id}', [AdminOutgoingStockController::class, 'show'])->whereNumber('id')->name('outgoing-stocks.show');
        Route::match(['put', 'patch'], '/outgoing-stocks/{id}', [AdminOutgoingStockController::class, 'update'])->whereNumber('id')->name('outgoing-stocks.update');
        Route::delete('/outgoing-stocks/{id}', [AdminOutgoingStockController::class, 'destroy'])->whereNumber('id')->name('outgoing-stocks.destroy');

        // Persediaan — Distribusi stok (gudang -> kasir)
        Route::get('/distributions', [AdminDistributionController::class, 'index'])->name('distributions.index');
        Route::post('/distributions', [AdminDistributionController::class, 'store'])->name('distributions.store');
        Route::get('/distributions/{id}', [AdminDistributionController::class, 'show'])->whereNumber('id')->name('distributions.show');
        Route::match(['put', 'patch'], '/distributions/{id}', [AdminDistributionController::class, 'update'])->whereNumber('id')->name('distributions.update');
        Route::delete('/distributions/{id}', [AdminDistributionController::class, 'destroy'])->whereNumber('id')->name('distributions.destroy');

        // Pemesanan supplier + pemeriksaan barang datang
        Route::get('/purchases', [AdminPurchaseController::class, 'index'])->name('purchases.index');
        Route::post('/purchases', [AdminPurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/{id}', [AdminPurchaseController::class, 'show'])->whereNumber('id')->name('purchases.show');
        Route::match(['put', 'patch'], '/purchases/{id}', [AdminPurchaseController::class, 'update'])->whereNumber('id')->name('purchases.update');
        Route::delete('/purchases/{id}', [AdminPurchaseController::class, 'destroy'])->whereNumber('id')->name('purchases.destroy');
        Route::post('/purchases/{id}/inspect', [AdminPurchaseController::class, 'inspect'])->whereNumber('id')->name('purchases.inspect');
        Route::post('/purchases/{id}/cancel', [AdminPurchaseController::class, 'cancel'])->whereNumber('id')->name('purchases.cancel');

        // Monitoring & penyesuaian stok
        Route::get('/stocks', [AdminStockController::class, 'index'])->name('stocks.index');
        Route::get('/stocks/movements', [AdminStockController::class, 'movements'])->name('stocks.movements');
        Route::put('/stocks/{id_stok}', [AdminStockController::class, 'adjust'])->whereNumber('id_stok')->name('stocks.adjust');
    });
<<<<<<< HEAD

    // ----------------------------------------------------- Modul Manager (CRUD)
    Route::prefix('manager')->middleware(['api.role:manager'])->name('api.manager.')->group(function () {
        // Master data — Barang (CRUD lengkap)
        Route::get('/products', [ManagerProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ManagerProductController::class, 'store'])->name('products.store');
        Route::get('/products/{id}', [ManagerProductController::class, 'show'])->whereNumber('id')->name('products.show');
        Route::match(['put', 'patch'], '/products/{id}', [ManagerProductController::class, 'update'])->whereNumber('id')->name('products.update');
        Route::delete('/products/{id}', [ManagerProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');

        // Master data — Kategori (CRUD lengkap)
        Route::get('/categories', [ManagerCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [ManagerCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{id}', [ManagerCategoryController::class, 'show'])->whereNumber('id')->name('categories.show');
        Route::match(['put', 'patch'], '/categories/{id}', [ManagerCategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
        Route::delete('/categories/{id}', [ManagerCategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');

        // Master data — Supplier (CRUD lengkap)
        Route::get('/suppliers', [ManagerSupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [ManagerSupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{id}', [ManagerSupplierController::class, 'show'])->whereNumber('id')->name('suppliers.show');
        Route::match(['put', 'patch'], '/suppliers/{id}', [ManagerSupplierController::class, 'update'])->whereNumber('id')->name('suppliers.update');
        Route::delete('/suppliers/{id}', [ManagerSupplierController::class, 'destroy'])->whereNumber('id')->name('suppliers.destroy');

        // Monitoring stok, riwayat mutasi, dan penyesuaian stok
        Route::get('/stocks', [ManagerStockController::class, 'index'])->name('stocks.index');
        Route::get('/stock-movements', [ManagerStockController::class, 'movements'])->name('stocks.movements');
        Route::get('/stocks/{id_barang}', [ManagerStockController::class, 'show'])->whereNumber('id_barang')->name('stocks.show');
        Route::put('/stocks/{id_stok}/adjust', [ManagerStockController::class, 'adjust'])->whereNumber('id_stok')->name('stocks.adjust');

        // Laporan penjualan & performa produk
        Route::get('/reports/sales', [ManagerReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/performance', [ManagerReportController::class, 'performance'])->name('reports.performance');
    });
=======
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
});
