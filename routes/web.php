<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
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
    Route::resource('customers', CustomerController::class);
    Route::resource('products', ProductController::class);
    Route::get('/transactions', [TransactionController::class,'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class,'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class,'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [TransactionController::class,'show'])->name('transactions.show');
    Route::get('/transactions/{transaction}/print', [TransactionController::class,'print'])->name('transactions.print');
    Route::patch('/transactions/{transaction}/status', [TransactionController::class,'updateStatus'])->name('transactions.status');
    Route::post('/transactions/{transaction}/payments', [TransactionController::class,'addPayment'])->name('transactions.payments.store');
    Route::delete('/transactions/{transaction}', [TransactionController::class,'destroy'])->name('transactions.destroy');
    Route::get('/reports', [ReportController::class,'index'])->name('reports.index');
    Route::get('/reports/export-csv', [ReportController::class,'exportCsv'])->name('reports.export');
});
