<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class StockOpnameController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->query('q'));
        $opnames = StockOpname::with(['product','user'])
            ->when($q, fn($query)=>$query->whereHas('product', fn($p)=>
                $p->where('name','like',"%$q%")->orWhere('sku','like',"%$q%")))
            ->latest('opname_date')->latest('id')->paginate(15)->withQueryString();
        $lowStock = Product::lowStockAlert()->orderBy('stock')->orderBy('name')->get();
        return view('stock-opnames.index', compact('opnames','q','lowStock'));
    }
    public function create(Request $request) {
        $products = Product::active()->orderBy('name')->get();
        $selected = null;
        if ($request->query('product_id')) {
            $selected = Product::find($request->query('product_id'));
        }
        return view('stock-opnames.create', compact('products','selected'));
    }
    public function store(Request $request) {
        $data = $request->validate([
            'product_id'=>'required|exists:products,id',
            'physical_stock'=>'required|integer|min:0',
            'reason'=>['required', Rule::in(array_keys(StockOpname::REASONS))],
            'notes'=>'nullable|string|max:1000',
            'opname_date'=>'nullable|date|before_or_equal:today',
        ], [
            'product_id.required'=>'Produk wajib dipilih.',
            'physical_stock.required'=>'Stok fisik wajib diisi.',
            'physical_stock.min'=>'Stok fisik tidak boleh negatif.',
            'reason.required'=>'Alasan opname wajib dipilih.',
            'opname_date.before_or_equal'=>'Tanggal opname tidak boleh melebihi hari ini.',
        ]);
        $opname = DB::transaction(function () use ($data, $request) {
            $product = Product::whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $system = (int) $product->stock;
            $physical = (int) $data['physical_stock'];
            $opname = StockOpname::create([
                'product_id'=>$product->id,
                'system_stock'=>$system,
                'physical_stock'=>$physical,
                'difference'=>$physical - $system,
                'reason'=>$data['reason'],
                'notes'=>$data['notes'] ?? null,
                'user_id'=>$request->user()?->id,
                'opname_date'=>$data['opname_date'] ?? now()->toDateString(),
            ]);
            $product->update(['stock'=>$physical]);
            ActivityLog::record('stok_opname',
                "Stok opname {$product->name} ({$product->sku}): {$system} → {$physical} ".
                "(".($physical-$system >= 0 ? '+' : '').($physical-$system)."), alasan: ".$opname->reason_label.".");
            return $opname;
        });
        return redirect()->route('stock-opnames.index')
            ->with('success','Stok opname tersimpan. Stok '.$opname->product->name.' sekarang '.$opname->physical_stock.' '.$opname->product->unit.'.');
    }
}
