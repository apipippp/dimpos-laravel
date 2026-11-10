<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('pos.index') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Increment 1: Core POS & Takeaway + Struk Thermal
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/orders', [PosController::class, 'storeOrder'])->name('pos.orders.store');

    Route::get('/struk/{order}', [ReceiptController::class, 'show'])->name('receipt.show');
    Route::post('/struk/{order}/escpos', [ReceiptController::class, 'printEscPos'])->name('receipt.escpos');
    Route::get('/struk/{order}/pdf', [ReceiptController::class, 'pdf'])->name('receipt.pdf');

    // Khusus Admin: CRUD Kategori & Produk/Menu
    Route::middleware('role:admin')->group(function () {
        Route::get('/menu', [MenuController::class, 'index'])->name('menus.index');
        Route::post('/menu', [MenuController::class, 'store'])->name('menus.store');
        Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('menus.update');
        Route::patch('/menu/{menu}/toggle', [MenuController::class, 'toggle'])->name('menus.toggle');
        Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');

        Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });
});
