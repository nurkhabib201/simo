<?php
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class,'showLogin'])->name('login');
    Route::post('/login', [AuthController::class,'login'])->name('login.store');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class,'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class,'index'])->name('dashboard');

    // Master Data
    Route::resource('customers', CustomerController::class);
    Route::resource('categories', CategoryController::class);
    Route::resource('suppliers', SupplierController::class);
    Route::resource('products', ProductController::class);
    Route::get('/stock-opnames', [StockOpnameController::class,'index'])->name('stock-opnames.index');
    Route::get('/stock-opnames/create', [StockOpnameController::class,'create'])->name('stock-opnames.create');
    Route::post('/stock-opnames', [StockOpnameController::class,'store'])->name('stock-opnames.store');

    // Transaksi
    Route::get('/transactions', [TransactionController::class,'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class,'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class,'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [TransactionController::class,'show'])->name('transactions.show');
    Route::get('/transactions/{transaction}/print', [TransactionController::class,'print'])->name('transactions.print');
    Route::patch('/transactions/{transaction}/status', [TransactionController::class,'updateStatus'])->name('transactions.status');
    Route::post('/transactions/{transaction}/payments', [TransactionController::class,'addPayment'])->name('transactions.payments.store');
    Route::post('/transactions/{transaction}/items/{item}/refund', [TransactionController::class,'refundItem'])->name('transactions.items.refund');
    Route::post('/transactions/{transaction}/refund-all', [TransactionController::class,'refundAll'])->name('transactions.refund-all');
    Route::delete('/transactions/{transaction}', [TransactionController::class,'destroy'])->name('transactions.destroy');

    // Laporan
    Route::get('/reports', [ReportController::class,'index'])->name('reports.index');
    Route::get('/reports/export-csv', [ReportController::class,'exportCsv'])->name('reports.export');

    // Pengaturan
    Route::get('/settings/profile', [SettingController::class,'profile'])->name('settings.profile');
    Route::put('/settings/profile', [SettingController::class,'updateProfile'])->name('settings.profile.update');
    Route::get('/settings/receipt', [SettingController::class,'receipt'])->name('settings.receipt');
    Route::put('/settings/receipt', [SettingController::class,'updateReceipt'])->name('settings.receipt.update');
    Route::get('/settings/backup', [BackupController::class,'index'])->name('settings.backup');
    Route::get('/settings/backup/download', [BackupController::class,'download'])->name('settings.backup.download');
    Route::post('/settings/backup/restore', [BackupController::class,'restore'])->name('settings.backup.restore');
    Route::get('/settings/activity-logs', [ActivityLogController::class,'index'])->name('settings.activity-logs');
});
