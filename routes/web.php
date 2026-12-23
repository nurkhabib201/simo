<?php
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EyeExaminationController;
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
 * - Kasir (magang SMK/mahasiswa): HANYA melayani transaksi — dashboard
 *   sederhana, buat/lihat transaksi, terima pembayaran, cetak nota, ubah
 *   status pengerjaan (selain batal), dan laporan penjualan HARI INI saja
 *   (tanggal dipaksa server, tanpa HPP/laba). Master data (pelanggan,
 *   produk & stok, kategori, supplier, opname), refund/batal, hapus,
 *   laporan lengkap/keuangan + export, dan pengaturan khusus admin (403)
 *   agar kasir tidak bisa memanipulasi stok atau uang (anti-fraud).
 *   Pelanggan baru ditambah cepat dari form transaksi.
 */
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class,'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class,'index'])->name('dashboard');

    // Transaksi + pembayaran: kasir boleh (status 'batal' ditolak 403 untuk
    // kasir di TransactionController::updateStatus karena mengembalikan stok)
    Route::get('/transactions', [TransactionController::class,'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class,'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class,'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [TransactionController::class,'show'])->name('transactions.show');
    Route::get('/transactions/{transaction}/print', [TransactionController::class,'print'])->name('transactions.print');
    Route::patch('/transactions/{transaction}/status', [TransactionController::class,'updateStatus'])->name('transactions.status');
    Route::post('/transactions/{transaction}/payments', [TransactionController::class,'addPayment'])->name('transactions.payments.store');
    // Resep terakhir pelanggan untuk form transaksi: kasir boleh memakai
    // (hanya baca resep), rekam medisnya sendiri khusus admin di bawah.
    Route::get('/customers/{customer}/latest-prescription', [EyeExaminationController::class,'latestPrescription'])
        ->whereNumber('customer')->name('customers.latest-prescription');

    // Laporan penjualan hari ini: kasir + admin. Tanggal dipaksa hari ini
    // di server (parameter tanggal apa pun diabaikan) dan tanpa data
    // HPP/laba/margin/harga beli. Laporan lengkap tetap khusus admin.
    Route::get('/reports/today', [ReportController::class,'today'])->name('reports.today');

    // Khusus Admin (petugas RO)
    Route::middleware('admin')->group(function () {
        // Master data pelanggan & produk/stok: khusus admin, termasuk lihat.
        Route::get('/customers', [CustomerController::class,'index'])->name('customers.index');
        Route::get('/customers/create', [CustomerController::class,'create'])->name('customers.create');
        Route::post('/customers', [CustomerController::class,'store'])->name('customers.store');
        Route::get('/customers/{customer}', [CustomerController::class,'show'])->whereNumber('customer')->name('customers.show');
        Route::get('/customers/{customer}/edit', [CustomerController::class,'edit'])->name('customers.edit');
        Route::match(['put','patch'], '/customers/{customer}', [CustomerController::class,'update'])->name('customers.update');
        Route::delete('/customers/{customer}', [CustomerController::class,'destroy'])->name('customers.destroy');

        Route::resource('eye-examinations', EyeExaminationController::class);
        Route::resource('categories', CategoryController::class);
        Route::resource('suppliers', SupplierController::class);
        Route::get('/products', [ProductController::class,'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class,'create'])->name('products.create');
        Route::get('/products/{product}', [ProductController::class,'show'])->whereNumber('product')->name('products.show');
        Route::post('/products', [ProductController::class,'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class,'edit'])->name('products.edit');
        Route::match(['put','patch'], '/products/{product}', [ProductController::class,'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class,'destroy'])->name('products.destroy');
        Route::get('/stock-opnames', [StockOpnameController::class,'index'])->name('stock-opnames.index');
        Route::get('/stock-opnames/create', [StockOpnameController::class,'create'])->name('stock-opnames.create');
        Route::post('/stock-opnames', [StockOpnameController::class,'store'])->name('stock-opnames.store');

        // Edit, refund & hapus transaksi khusus admin (kasir 403)
        Route::get('/transactions/{transaction}/edit', [TransactionController::class,'edit'])->name('transactions.edit');
        Route::match(['put','patch'], '/transactions/{transaction}', [TransactionController::class,'update'])->name('transactions.update');
        Route::post('/transactions/{transaction}/items/{item}/refund', [TransactionController::class,'refundItem'])->name('transactions.items.refund');
        Route::post('/transactions/{transaction}/refund-all', [TransactionController::class,'refundAll'])->name('transactions.refund-all');
        Route::delete('/transactions/{transaction}', [TransactionController::class,'destroy'])->name('transactions.destroy');

        // Laporan
        Route::get('/reports', [ReportController::class,'index'])->name('reports.index');
        Route::get('/reports/finance', [ReportController::class,'finance'])->name('reports.finance');
        Route::get('/reports/export-csv', [ReportController::class,'exportCsv'])->name('reports.export');
        Route::get('/reports/export-finance-csv', [ReportController::class,'exportFinanceCsv'])->name('reports.export-finance');

        // Pengaturan
        Route::get('/settings/profile', [SettingController::class,'profile'])->name('settings.profile');
        Route::put('/settings/profile', [SettingController::class,'updateProfile'])->name('settings.profile.update');
        Route::get('/settings/receipt', [SettingController::class,'receipt'])->name('settings.receipt');
        Route::put('/settings/receipt', [SettingController::class,'updateReceipt'])->name('settings.receipt.update');
        Route::get('/settings/printer', [SettingController::class,'printer'])->name('settings.printer');
        Route::put('/settings/printer', [SettingController::class,'updatePrinter'])->name('settings.printer.update');
        Route::post('/settings/printer/test-log', [SettingController::class,'printerTestLog'])->name('settings.printer.test-log');
        Route::resource('/settings/users', UserManagementController::class)
            ->names('settings.users')->except(['show']);
        // Karyawan: jabatan, jadwal kerja, evaluasi & kinerja (khusus admin).
        Route::get('/settings/employees', [EmployeeController::class,'index'])->name('settings.employees.index');
        Route::get('/settings/employees/{user}', [EmployeeController::class,'show'])->whereNumber('user')->name('settings.employees.show');
        Route::put('/settings/employees/{user}/position', [EmployeeController::class,'updatePosition'])->whereNumber('user')->name('settings.employees.position');
        Route::put('/settings/employees/{user}/schedules', [EmployeeController::class,'updateSchedules'])->whereNumber('user')->name('settings.employees.schedules');
        Route::post('/settings/employees/{user}/evaluations', [EmployeeController::class,'storeEvaluation'])->whereNumber('user')->name('settings.employees.evaluations.store');
        Route::delete('/settings/employees/{user}/evaluations/{evaluation}', [EmployeeController::class,'destroyEvaluation'])->whereNumber(['user','evaluation'])->name('settings.employees.evaluations.destroy');
        Route::get('/settings/update', [UpdateController::class,'index'])->name('settings.update');
        Route::post('/settings/update', [UpdateController::class,'run'])->name('settings.update.run');
        Route::get('/settings/backup', [BackupController::class,'index'])->name('settings.backup');
        Route::get('/settings/backup/download', [BackupController::class,'download'])->name('settings.backup.download');
        Route::post('/settings/backup/restore', [BackupController::class,'restore'])->name('settings.backup.restore');
        Route::get('/settings/activity-logs', [ActivityLogController::class,'index'])->name('settings.activity-logs');
    });
});
