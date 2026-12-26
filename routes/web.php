<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'))->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('role:admin,manager,kasir')->name('logout');

Route::middleware('role:admin,manager,kasir')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/{id}/baca', [NotificationController::class, 'read'])->whereNumber('id')->name('notifications.read');
    Route::patch('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
    Route::get('/catalog/{resource}', [CatalogController::class, 'index'])->whereIn('resource', ['products', 'categories', 'suppliers'])->name('catalog.index');
    Route::get('/suppliers/{id}/history', [CatalogController::class, 'supplierHistory'])->whereNumber('id')->name('suppliers.history');
    Route::get('/catalog/{resource}/create', [CatalogController::class, 'create'])->whereIn('resource', ['products', 'categories', 'suppliers'])->name('catalog.create');
    Route::post('/catalog/{resource}', [CatalogController::class, 'store'])->whereIn('resource', ['products', 'categories', 'suppliers'])->name('catalog.store');
    Route::get('/catalog/{resource}/{id}/edit', [CatalogController::class, 'edit'])->whereIn('resource', ['products', 'categories', 'suppliers'])->whereNumber('id')->name('catalog.edit');
    Route::put('/catalog/{resource}/{id}', [CatalogController::class, 'update'])->whereIn('resource', ['products', 'categories', 'suppliers'])->whereNumber('id')->name('catalog.update');
    Route::delete('/catalog/{resource}/{id}', [CatalogController::class, 'destroy'])->whereIn('resource', ['products', 'categories', 'suppliers'])->whereNumber('id')->name('catalog.destroy');

    Route::get('/stock/{type}', [StockController::class, 'index'])->whereIn('type', ['incoming', 'outgoing', 'distribution'])->name('stock.index');
    Route::get('/stock/{type}/create', [StockController::class, 'create'])->whereIn('type', ['incoming', 'outgoing', 'distribution'])->name('stock.create');
    Route::post('/stock/incoming', [StockController::class, 'storeIncoming'])->name('stock.incoming.store');
    Route::post('/stock/outgoing', [StockController::class, 'storeOutgoing'])->name('stock.outgoing.store');
    Route::post('/stock/distribution', [StockController::class, 'storeDistribution'])->name('stock.distribution.store');

    Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{id}', [PurchaseController::class, 'show'])->whereNumber('id')->name('purchases.show');
    Route::post('/purchases/{id}/inspect', [PurchaseController::class, 'inspect'])->whereNumber('id')->name('purchases.inspect');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
});

Route::prefix('manager')->name('manager.')->middleware('role:manager')->group(function () {
    Route::get('/stock', [ManagerController::class, 'stock'])->name('stock');
    Route::get('/history', [ManagerController::class, 'history'])->name('history');
    Route::get('/reports', [ManagerController::class, 'reports'])->name('reports');
    Route::get('/performance', [ManagerController::class, 'performance'])->name('performance');
<<<<<<< HEAD
    Route::get('/export/{type}', [ManagerController::class, 'export'])->whereIn('type', ['sales', 'stock-history'])->name('export');
=======
    Route::get('/export/{type}', [ManagerController::class, 'export'])
        ->whereIn('type', ['sales', 'stock-history'])
        ->name('export');

    // Manajemen Pengguna
    Route::get('/users', [ManagerController::class, 'users'])->name('users');
    Route::post('/users', [ManagerController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{id}', [ManagerController::class, 'updateUser'])->whereNumber('id')->name('users.update');
    Route::patch('/users/{id}/status', [ManagerController::class, 'updateUserStatus'])->whereNumber('id')->name('users.status');

>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
});

Route::prefix('kasir')->name('kasir.')->middleware('role:kasir')->group(function () {
    Route::get('/pos', [CashierController::class, 'pos'])->name('pos');
    Route::post('/cart', [CashierController::class, 'addToCart'])->name('cart.add');
    Route::patch('/cart/{id}', [CashierController::class, 'updateCart'])->whereNumber('id')->name('cart.update');
    Route::delete('/cart/{id}', [CashierController::class, 'removeFromCart'])->whereNumber('id')->name('cart.remove');
    Route::delete('/cart', [CashierController::class, 'clearCart'])->name('cart.clear');
    Route::post('/checkout', [CashierController::class, 'checkout'])->name('checkout');
    Route::post('/transactions/{id}/cancel', [CashierController::class, 'cancel'])->whereNumber('id')->name('transaction.cancel');
    Route::get('/receipt/{id}', [CashierController::class, 'receipt'])->whereNumber('id')->name('receipt');
    Route::get('/history', [CashierController::class, 'history'])->name('history');
    Route::get('/history/{id}', [CashierController::class, 'detail'])->whereNumber('id')->name('history.detail');
});
