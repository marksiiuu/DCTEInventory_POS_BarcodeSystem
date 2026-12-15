<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PcBundleController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    // Shared authenticated staff pages (Admin, Manager, Cashier, Inventory Staff)
    Route::middleware('role:Admin|Manager|Cashier|Inventory Staff')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/barcode-scanner', [BarcodeController::class, 'index'])->name('barcode.index');
        Route::get('/barcode-scanner/lookup', [BarcodeController::class, 'lookup'])->name('barcode.lookup');
    });

    // Inventory, Catalog & Stock Management (Admin, Manager, Inventory Staff)
    Route::middleware('role:Admin|Manager|Inventory Staff')->group(function () {
        Route::get('/pre-owned', [ProductController::class, 'preOwned'])->name('pre-owned.index');
        Route::post('/bundles/{id}/restore', [PcBundleController::class, 'restore'])->name('bundles.restore');
        Route::resource('bundles', PcBundleController::class);

        Route::post('/inventory/{id}/restore', [ProductController::class, 'restore'])->name('products.restore');
        Route::resource('inventory', ProductController::class)
            ->parameters(['inventory' => 'product'])
            ->names('products');
        Route::post('/inventory/{product}/barcodes', [ProductController::class, 'storeBarcode'])
            ->name('products.barcodes.store');
        Route::patch('/inventory/{product}/barcodes/{barcode}/primary', [ProductController::class, 'makePrimaryBarcode'])
            ->name('products.barcodes.primary');
        Route::delete('/inventory/{product}/barcodes/{barcode}', [ProductController::class, 'destroyBarcode'])
            ->name('products.barcodes.destroy');

        Route::post('/barcode-scanner/quick-stock', [BarcodeController::class, 'quickStock'])->name('barcode.quick-stock');

        Route::get('/stock', [StockMovementController::class, 'index'])->name('stock.index');
        Route::get('/stock/create', [StockMovementController::class, 'create'])->name('stock.create');
        Route::get('/stock/find', [StockMovementController::class, 'find'])->name('stock.find');
        Route::post('/stock', [StockMovementController::class, 'store'])->name('stock.store');

        Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');

        Route::resource('categories', CategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['categories' => 'id']);
        Route::resource('brands', BrandController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['brands' => 'id']);
    });

    // Point of Sale & Sales Receipts (Admin, Manager, Cashier)
    Route::middleware('role:Admin|Manager|Cashier')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/pos/products', [PosController::class, 'products'])->name('pos.products');
        Route::post('/pos/override-price', [PosController::class, 'overridePrice'])
            ->middleware('can:override price')
            ->name('pos.override-price');
        Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    });

    // Void/Return, Permanent Product Deletion, Audit Logs & Sales Reports (Admin, Manager)
    Route::middleware('role:Admin|Manager')->group(function () {
        Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::delete('/inventory/{id}/force', [ProductController::class, 'forceDestroy'])->name('products.force-destroy');
        Route::delete('/bundles/{id}/force', [PcBundleController::class, 'forceDestroy'])->name('bundles.force-destroy');
    });

    // Administration (Admin only)
    Route::middleware('role:Admin')->group(function () {
        Route::post('/users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');
        Route::delete('/users/{id}/force', [UserController::class, 'forceDestroy'])->name('users.force-destroy');
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
