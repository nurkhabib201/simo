<?php
namespace App\Http\Controllers;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use Carbon\Carbon;
class DashboardController extends Controller {
    public function index() {
        $today = Carbon::today();
        $base = Transaction::where('status','!=','batal');
        $stats = [
            'sales_today' => (clone $base)->whereDate('transaction_date',$today)->sum('total'),
            'sales_month' => (clone $base)->whereYear('transaction_date',$today->year)->whereMonth('transaction_date',$today->month)->sum('total'),
            'transactions' => (clone $base)->count(),
            'customers' => Customer::count(),
            'products' => Product::active()->count(),
            'low_stock' => Product::active()->whereColumn('stock','<=','min_stock')->count(),
            'not_picked' => Transaction::whereIn('status',['diterima','diproses','selesai'])->count(),
            'unpaid' => Transaction::where('status','!=','batal')->where('payment_status','!=','lunas')->sum('remaining'),
        ];
        $chartLabels = []; $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $chartLabels[] = $d->locale('id')->translatedFormat('D d/m');
            $chartData[] = (float) Transaction::where('status','!=','batal')->whereDate('transaction_date',$d)->sum('total');
        }
        $recent = Transaction::with('customer')->latest('transaction_date')->latest('id')->take(8)->get();
        $lowStock = Product::active()->whereColumn('stock','<=','min_stock')->orderBy('stock')->take(8)->get();
        $pickups = Transaction::with('customer')->whereIn('status',['diterima','diproses','selesai'])
            ->whereNotNull('pickup_date')->orderBy('pickup_date')->take(8)->get();
        return view('dashboard', compact('stats','chartLabels','chartData','recent','lowStock','pickups'));
    }
}
