<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SalesController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/quick-login/{role}', [AuthController::class, 'quickLogin'])->name('quick-login');

// Root — tampilkan halaman login sebagai tampilan awal (atau dashboard bila sudah masuk)
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
})->name('home');

// Protected Routes (wajib login)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Sales Module
    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [SalesController::class, 'index'])->name('index');
        Route::post('/store', [SalesController::class, 'store'])->name('store');
        Route::post('/lead/{code}/convert', [SalesController::class, 'convertLead'])->name('convert-lead');
        Route::post('/lead/store', [SalesController::class, 'storeLead'])->name('lead-store');
        Route::post('/return/store', [SalesController::class, 'storeReturn'])->name('return-store');
        Route::get('/customer/{id}', [SalesController::class, 'customerShow'])->name('customer-show');
        Route::get('/invoice/{invoiceId}/print', [SalesController::class, 'printInvoice'])->name('invoice.print');
        Route::get('/{id}', [SalesController::class, 'show'])->name('show');
        Route::post('/{id}/confirm', [SalesController::class, 'confirm'])->name('confirm');
        Route::post('/{id}/approve-discount', [SalesController::class, 'approveDiscount'])->name('approve-discount');
        Route::post('/{id}/deliver', [SalesController::class, 'deliver'])->name('deliver');
        Route::post('/{id}/invoice', [SalesController::class, 'invoice'])->name('invoice');
        Route::post('/{id}/cancel', [SalesController::class, 'cancel'])->name('cancel');
        Route::post('/{id}/confirm-payment', [SalesController::class, 'confirmPayment'])->name('confirm-payment');
        Route::post('/{id}/complete', [SalesController::class, 'complete'])->name('complete');
    });

    // Inventory Module
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::post('/product/store', [InventoryController::class, 'storeProduct'])->name('product-store');
        Route::post('/transfer', [InventoryController::class, 'transfer'])->name('transfer');
        Route::post('/receive', [InventoryController::class, 'receive'])->name('receive');
        Route::post('/stock/update', [InventoryController::class, 'updateStock'])->name('stock-update');
    });

    // Purchase Module
    Route::prefix('purchase')->name('purchase.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::post('/store', [PurchaseController::class, 'store'])->name('store');
        Route::get('/{id}', [PurchaseController::class, 'show'])->name('show');
        Route::post('/{id}/confirm', [PurchaseController::class, 'confirm'])->name('confirm');
        Route::post('/{id}/create-bill', [PurchaseController::class, 'createBill'])->name('create-bill');
        Route::post('/vendor/store', [PurchaseController::class, 'storeVendor'])->name('vendor-store');
        Route::post('/vendor/{id}/update', [PurchaseController::class, 'updateVendor'])->name('vendor-update');
        Route::post('/vendor/{id}/delete', [PurchaseController::class, 'deleteVendor'])->name('vendor-delete');
    });

    // Point of Sale Module
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout');
        Route::post('/close-session', [PosController::class, 'closeSession'])->name('close-session');
    });

    // Accounting & Invoicing Module
    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::get('/', [AccountingController::class, 'index'])->name('index');
        Route::post('/payment', [AccountingController::class, 'registerPayment'])->name('payment');
        Route::post('/manual-journal', [AccountingController::class, 'storeManualJournal'])->name('manual-journal');
        Route::post('/customer/store', [AccountingController::class, 'storeCustomer'])->name('customer-store');
        Route::post('/customer/{id}/update', [AccountingController::class, 'updateCustomer'])->name('customer-update');
        Route::post('/customer/{id}/delete', [AccountingController::class, 'deleteCustomer'])->name('customer-delete');
        Route::get('/bill/{id}/print', [AccountingController::class, 'printBill'])->name('bill.print');
    });
});
