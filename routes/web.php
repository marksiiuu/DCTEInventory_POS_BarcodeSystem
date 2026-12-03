<?php

use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockMovementController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('inventory', ProductController::class)
        ->parameters(['inventory' => 'product'])
        ->names('products');

    // Stock Management: stock in, stock out, stock count, and the movement history
    Route::get('/stock', [StockMovementController::class, 'index'])->name('stock.index');
    Route::get('/stock/create', [StockMovementController::class, 'create'])->name('stock.create');
    Route::get('/stock/find', [StockMovementController::class, 'find'])->name('stock.find');
    Route::post('/stock', [StockMovementController::class, 'store'])->name('stock.store');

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
