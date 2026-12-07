<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PublicStorageController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('pos.index') : redirect()->route('login'));

// Fallback aman untuk aset /storage/* (foto menu & QRIS) jika NTFS junction tidak terbaca oleh server PHP bawaan Windows
Route::get('/storage/{path}', PublicStorageController::class)
    ->where('path', '.*')
    ->name('storage.public');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Increment 1 & 2: Core POS (Takeaway & Delivery + Multi-Order Drafts) + Struk Thermal
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/orders', [PosController::class, 'storeOrder'])->name('pos.orders.store');
    Route::post('/pos/drafts', [PosController::class, 'saveDraft'])->name('pos.drafts.save');
    Route::delete('/pos/drafts/{order}', [PosController::class, 'destroyDraft'])->name('pos.drafts.destroy');

    Route::get('/struk/{order}', [ReceiptController::class, 'show'])->name('receipt.show');
    Route::post('/struk/{order}/escpos', [ReceiptController::class, 'printEscPos'])->name('receipt.escpos');
    Route::get('/struk/{order}/pdf', [ReceiptController::class, 'pdf'])->name('receipt.pdf');

    // Increment 2: Log Transaksi & Status Pesanan
    Route::get('/transaksi', [OrderController::class, 'index'])->name('orders.index');
    Route::patch('/transaksi/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');

    // Increment 3: Laporan Harian & Ekspor Resmi PDF
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');

    // Khusus Admin: CRUD Kategori & Menu, Backup SQL, Pengaturan & Pengguna
    Route::middleware('role:admin')->group(function () {
        Route::get('/menu', [MenuController::class, 'index'])->name('menus.index');
        Route::post('/menu', [MenuController::class, 'store'])->name('menus.store');
        Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('menus.update');
        Route::patch('/menu/{menu}/toggle', [MenuController::class, 'toggle'])->name('menus.toggle');
        Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');

        Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
        Route::post('/backup/download', [BackupController::class, 'download'])->name('backup.download');

        Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/pengaturan/users', [SettingController::class, 'storeUser'])->name('settings.users.store');
        Route::patch('/pengaturan/users/{user}/password', [SettingController::class, 'updateUserPassword'])->name('settings.users.password');
        Route::delete('/pengaturan/users/{user}', [SettingController::class, 'destroyUser'])->name('settings.users.destroy');
    });
});
