<?php
namespace App\Http\Controllers;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\Request;
class ProductController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->query('q')); $category = $request->query('category');
        $products = Product::when($q, fn($query)=>$query->where(fn($w)=>
                $w->where('name','like',"%$q%")->orWhere('sku','like',"%$q%")->orWhere('brand','like',"%$q%")))
            ->when($category, fn($query)=>$query->where('category',$category))
            ->latest()->paginate(12)->withQueryString();
        return view('products.index', compact('products','q','category'));
    }
    public function create() { return view('products.form', ['product'=>new Product(['unit'=>'pcs','min_stock'=>3,'is_active'=>true])]); }
    public function store(ProductRequest $request) {
        Product::create($request->validated());
        return redirect()->route('products.index')->with('success','Produk berhasil ditambahkan.');
    }
    public function show(Product $product) { return redirect()->route('products.edit', $product); }
    public function edit(Product $product) { return view('products.form', compact('product')); }
    public function update(ProductRequest $request, Product $product) {
        $product->update($request->validated());
        return redirect()->route('products.index')->with('success','Produk berhasil diperbarui.');
    }
    public function destroy(Product $product) {
        $product->delete();
        return redirect()->route('products.index')->with('success','Produk berhasil dihapus.');
    }
}
