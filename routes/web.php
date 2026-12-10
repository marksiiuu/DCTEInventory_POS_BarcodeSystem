<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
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
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('inventory', ProductController::class)
        ->parameters(['inventory' => 'product'])
        ->names('products');
    Route::post('/inventory/{product}/serials', [ProductController::class, 'storeSerial'])
        ->name('products.serials.store');
    Route::post('/inventory/{product}/barcodes', [ProductController::class, 'storeBarcode'])
        ->name('products.barcodes.store');
    Route::patch('/inventory/{product}/barcodes/{barcode}/primary', [ProductController::class, 'makePrimaryBarcode'])
        ->name('products.barcodes.primary');
    Route::delete('/inventory/{product}/barcodes/{barcode}', [ProductController::class, 'destroyBarcode'])
        ->name('products.barcodes.destroy');

    // Barcode Scanner
    Route::get('/barcode-scanner', [BarcodeController::class, 'index'])->name('barcode.index');
    Route::get('/barcode-scanner/lookup', [BarcodeController::class, 'lookup'])->name('barcode.lookup');
    Route::post('/barcode-scanner/quick-stock', [BarcodeController::class, 'quickStock'])->name('barcode.quick-stock');

    // Stock Management: stock in, stock out, stock count, and the movement history
    Route::get('/stock', [StockMovementController::class, 'index'])->name('stock.index');
    Route::get('/stock/create', [StockMovementController::class, 'create'])->name('stock.create');
    Route::get('/stock/find', [StockMovementController::class, 'find'])->name('stock.find');
    Route::post('/stock', [StockMovementController::class, 'store'])->name('stock.store');

    // Point of Sale (POS) & Sales Transactions
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');

    // Reports
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');

    // Administration (Admin only)
    Route::middleware('role:Admin')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    // Categories and brands used by the product form
    Route::resource('categories', CategoryController::class)
        ->only(['index', 'store', 'update', 'destroy'])->parameters(['categories' => 'id']);
    Route::resource('brands', BrandController::class)
        ->only(['index', 'store', 'update', 'destroy'])->parameters(['brands' => 'id']);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
