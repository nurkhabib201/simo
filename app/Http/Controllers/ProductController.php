<?php
namespace App\Http\Controllers;
use App\Http\Requests\ProductRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockOpname;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ProductController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->query('q'));
        $category = $request->query('category_id');
        $supplier = $request->query('supplier_id');
        $products = Product::with(['categoryMaster','supplier'])
            ->when($q, fn($query)=>$query->where(fn($w)=>
                $w->where('name','like',"%$q%")->orWhere('sku','like',"%$q%")->orWhere('brand','like',"%$q%")))
            ->when($category, fn($query)=>$query->where('category_id',$category))
            ->when($supplier, fn($query)=>$query->where('supplier_id',$supplier))
            ->latest()->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();
        return view('products.index', compact('products','q','category','supplier','categories','suppliers'));
    }
    public function create() {
        return view('products.form', [
            'product'=>new Product(['unit'=>'pcs','min_stock'=>3,'is_active'=>true,'stock'=>0]),
            'categories'=>Category::active()->orderBy('name')->get(),
            'suppliers'=>Supplier::active()->orderBy('name')->get(),
        ]);
    }
    public function store(ProductRequest $request) {
        $data = $request->validated();
        $initialStock = (int) ($data['initial_stock'] ?? 0);
        unset($data['initial_stock']);
        $product = DB::transaction(function () use ($data, $initialStock, $request) {
            $product = Product::create($data + ['stock'=>$initialStock]);
            if ($initialStock > 0) {
                StockOpname::create([
                    'product_id'=>$product->id,'system_stock'=>0,'physical_stock'=>$initialStock,
                    'difference'=>$initialStock,'reason'=>'stok_awal',
                    'notes'=>'Stok awal saat produk dibuat.','user_id'=>$request->user()?->id,
                    'opname_date'=>now()->toDateString(),
                ]);
            }
            return $product;
        });
        ActivityLog::record('produk', "Menambah produk \"{$product->name}\" ({$product->sku}) dengan stok awal {$initialStock}.");
        return redirect()->route('products.index')->with('success','Produk berhasil ditambahkan.');
    }
    public function show(Product $product) { return redirect()->route('products.edit', $product); }
    public function edit(Product $product) {
        $product->load(['categoryMaster','supplier']);
        // Kategori/supplier nonaktif yang sedang dipakai tetap ditampilkan agar tidak hilang.
        $categories = Category::where('is_active',true)->orWhere('id',$product->category_id)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active',true)->orWhere('id',$product->supplier_id)->orderBy('name')->get();
        return view('products.form', compact('product','categories','suppliers'));
    }
    public function update(ProductRequest $request, Product $product) {
        $data = $request->validated();
        unset($data['initial_stock']); // stok tidak berubah lewat form produk
        $product->update($data);
        ActivityLog::record('produk', "Memperbarui produk \"{$product->name}\" ({$product->sku}).");
        return redirect()->route('products.index')->with('success','Produk berhasil diperbarui. Stok tidak diubah dari form ini — gunakan Stok Opname.');
    }
    public function destroy(Product $product) {
        $label = "{$product->name} ({$product->sku})";
        $product->delete();
        ActivityLog::record('produk', "Menghapus produk \"{$label}\".");
        return redirect()->route('products.index')->with('success','Produk berhasil dihapus.');
    }
}
