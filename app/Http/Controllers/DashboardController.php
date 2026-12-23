<?php
namespace App\Http\Controllers;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Support\FinanceReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
class DashboardController extends Controller {
    public function index(Request $request) {
        $today = Carbon::today();
        $isAdmin = (bool) $request->user()?->isAdmin();
        $base = Transaction::where('status','!=','batal');
        // Kasir: dashboard operasional sederhana saja — tanpa omzet/penjualan,
        // jumlah pelanggan/produk, atau sisa tagihan keseluruhan.
        $stats = [
            'transactions_today' => (clone $base)->whereDate('transaction_date',$today)->count(),
            'ready_pickup' => Transaction::where('status','selesai')->count(),
            'low_stock' => Product::lowStockAlert()->count(),
            'not_picked' => Transaction::whereIn('status',['diterima','diproses','selesai'])->count(),
        ];
        $chartLabels = []; $chartData = [];
        if ($isAdmin) {
            $stats += [
                'sales_today' => (clone $base)->whereDate('transaction_date',$today)->sum('total'),
                'sales_month' => (clone $base)->whereYear('transaction_date',$today->year)->whereMonth('transaction_date',$today->month)->sum('total'),
                'transactions' => (clone $base)->count(),
                'customers' => Customer::count(),
                'products' => Product::active()->count(),
                'unpaid' => Transaction::where('status','!=','batal')->where('payment_status','!=','lunas')->sum('remaining'),
            ];
            for ($i = 6; $i >= 0; $i--) {
                $d = $today->copy()->subDays($i);
                $chartLabels[] = $d->locale('id')->translatedFormat('D d/m');
                $chartData[] = (float) Transaction::where('status','!=','batal')->whereDate('transaction_date',$d)->sum('total');
            }
        }
        // Ringkasan keuangan hari ini khusus admin (kasir tanpa laba/HPP).
        $financeToday = $isAdmin ? FinanceReport::summary($today->toDateString(), $today->toDateString()) : null;
        $recent = Transaction::with('customer')->latest('transaction_date')->latest('id')->take(8)->get();
        $lowStock = Product::with('categoryMaster')->lowStockAlert()->orderBy('stock')->orderBy('name')->get();
        $pickups = Transaction::with('customer')->whereIn('status',['diterima','diproses','selesai'])
            ->whereNotNull('pickup_date')->orderBy('pickup_date')->take(8)->get();
        return view('dashboard', compact('stats','chartLabels','chartData','recent','lowStock','pickups','isAdmin','financeToday'));
    }
}
