<?php
namespace App\Providers;
use App\Models\Product;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
    public function register(): void {}
    public function boot(): void {
        Paginator::useBootstrapFive();
        // Alert stok < 5 untuk lonceng di topbar layout.
        View::composer('layouts.app', function ($view) {
            $lowStockProducts = collect();
            try {
                if (Schema::hasTable('products')) {
                    $lowStockProducts = Product::with('categoryMaster')->lowStockAlert()
                        ->orderBy('stock')->orderBy('name')->get();
                }
            } catch (\Throwable) { /* layout tetap tampil */ }
            $view->with('lowStockProducts', $lowStockProducts);
            $view->with('lowStockCount', $lowStockProducts->count());
        });
    }
}
