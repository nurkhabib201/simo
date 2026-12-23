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
use App\Http\Controllers\UpdateController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class,'showLogin'])->name('login');
    Route::post('/login', [AuthController::class,'login'])->name('login.store');
});

/*
 * Role:
 * - Admin (petugas RO): akses penuh.
 * - Kasir (magang SMK/mahasiswa): dashboard, transaksi + pembayaran,
 *   pelanggan lihat/tambah, lihat produk/stok. Sisanya khusus admin (403).
 */
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class,'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class,'index'])->name('dashboard');

    // Pelanggan: kasir boleh lihat + tambah
    Route::get('/customers', [CustomerController::class,'index'])->name('customers.index');
    Route::get('/customers/create', [CustomerController::class,'create'])->name('customers.create');
    Route::post('/customers', [CustomerController::class,'store'])->name('customers.store');
    Route::get('/customers/{customer}', [CustomerController::class,'show'])->whereNumber('customer')->name('customers.show');
    // Produk & stok: kasir hanya lihat
    Route::get('/products', [ProductController::class,'index'])->name('products.index');
    Route::get('/products/{product}', [ProductController::class,'show'])->whereNumber('product')->name('products.show');

    // Transaksi + pembayaran: kasir boleh
    Route::get('/transactions', [TransactionController::class,'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class,'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class,'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [TransactionController::class,'show'])->name('transactions.show');
    Route::get('/transactions/{transaction}/print', [TransactionController::class,'print'])->name('transactions.print');
    Route::patch('/transactions/{transaction}/status', [TransactionController::class,'updateStatus'])->name('transactions.status');
    Route::post('/transactions/{transaction}/payments', [TransactionController::class,'addPayment'])->name('transactions.payments.store');

    // Khusus Admin (petugas RO)
    Route::middleware('admin')->group(function () {
        Route::get('/customers/{customer}/edit', [CustomerController::class,'edit'])->name('customers.edit');
        Route::match(['put','patch'], '/customers/{customer}', [CustomerController::class,'update'])->name('customers.update');
        Route::delete('/customers/{customer}', [CustomerController::class,'destroy'])->name('customers.destroy');

        Route::resource('categories', CategoryController::class);
        Route::resource('suppliers', SupplierController::class);
        Route::get('/products/create', [ProductController::class,'create'])->name('products.create');
        Route::post('/products', [ProductController::class,'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class,'edit'])->name('products.edit');
        Route::match(['put','patch'], '/products/{product}', [ProductController::class,'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class,'destroy'])->name('products.destroy');
        Route::get('/stock-opnames', [StockOpnameController::class,'index'])->name('stock-opnames.index');
        Route::get('/stock-opnames/create', [StockOpnameController::class,'create'])->name('stock-opnames.create');
        Route::post('/stock-opnames', [StockOpnameController::class,'store'])->name('stock-opnames.store');

        // Refund & hapus transaksi khusus admin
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
        Route::resource('/settings/users', UserManagementController::class)
            ->names('settings.users')->except(['show']);
        Route::get('/settings/update', [UpdateController::class,'index'])->name('settings.update');
        Route::post('/settings/update', [UpdateController::class,'run'])->name('settings.update.run');
        Route::get('/settings/backup', [BackupController::class,'index'])->name('settings.backup');
        Route::get('/settings/backup/download', [BackupController::class,'download'])->name('settings.backup.download');
        Route::post('/settings/backup/restore', [BackupController::class,'restore'])->name('settings.backup.restore');
        Route::get('/settings/activity-logs', [ActivityLogController::class,'index'])->name('settings.activity-logs');
    });
});
