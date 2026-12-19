<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BorrowRequestController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('password', [LoginController::class, 'password'])->name('password.edit');
    Route::put('password', [LoginController::class, 'updatePassword'])->name('password.update');

    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Catalog and the borrower's own requests
    Route::get('catalog', [CatalogController::class, 'index'])->name('catalog');
    Route::get('catalog/{item}', [CatalogController::class, 'show'])->name('catalog.show');
    Route::get('cart', [CartController::class, 'show'])->name('cart');
    Route::post('cart/{item}', [CartController::class, 'add'])->name('cart.add');
    Route::delete('cart/{item}', [CartController::class, 'remove'])->name('cart.remove');
    Route::get('requests', [BorrowRequestController::class, 'index'])->name('requests.index');
    Route::post('requests', [BorrowRequestController::class, 'store'])->name('requests.store');
    Route::get('requests/{borrowRequest}', [BorrowRequestController::class, 'show'])->name('requests.show');
    Route::post('requests/{borrowRequest}/cancel', [BorrowRequestController::class, 'cancel'])->name('requests.cancel');

    // Custodian and admin
    Route::middleware('role:custodian,admin')->group(function () {
        Route::post('requests/{borrowRequest}/approve', [BorrowRequestController::class, 'approve'])->name('requests.approve');
        Route::post('requests/{borrowRequest}/reject', [BorrowRequestController::class, 'reject'])->name('requests.reject');
        Route::post('lines/{line}/release', [BorrowRequestController::class, 'release'])->name('lines.release');

        Route::get('requests/{borrowRequest}/checkout', [HandoverController::class, 'checkoutForm'])->name('checkout.create');
        Route::post('requests/{borrowRequest}/checkout', [HandoverController::class, 'checkout'])->name('checkout.store');
        Route::get('requests/{borrowRequest}/return', [HandoverController::class, 'returnForm'])->name('returns.create');
        Route::post('requests/{borrowRequest}/return', [HandoverController::class, 'receive'])->name('returns.store');

        Route::resource('items', ItemController::class)->except('show');
        Route::post('items/{item}/status', [ItemController::class, 'status'])->name('items.status');
        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{type}', [ReportController::class, 'download'])->name('reports.download');
    });

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('audit-logs', AuditLogController::class)->name('audit.index');
    });
});
