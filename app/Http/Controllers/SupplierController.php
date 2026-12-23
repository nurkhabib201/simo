<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\Supplier;
use Illuminate\Http\Request;
class SupplierController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->query('q'));
        $suppliers = Supplier::when($q, fn($query)=>$query->where(fn($w)=>
                $w->where('name','like',"%$q%")->orWhere('contact_person','like',"%$q%")
                  ->orWhere('phone','like',"%$q%")->orWhere('city','like',"%$q%")))
            ->withCount('products')->orderBy('name')->paginate(12)->withQueryString();
        return view('suppliers.index', compact('suppliers','q'));
    }
    public function create() { return view('suppliers.form', ['supplier'=>new Supplier(['is_active'=>true])]); }
    public function store(Request $request) {
        $supplier = Supplier::create($this->validated($request));
        ActivityLog::record('supplier', "Menambah supplier \"{$supplier->name}\".");
        return redirect()->route('suppliers.index')->with('success','Supplier berhasil ditambahkan.');
    }
    public function show(Supplier $supplier) { return redirect()->route('suppliers.edit', $supplier); }
    public function edit(Supplier $supplier) { return view('suppliers.form', compact('supplier')); }
    public function update(Request $request, Supplier $supplier) {
        $supplier->update($this->validated($request));
        ActivityLog::record('supplier', "Memperbarui supplier \"{$supplier->name}\".");
        return redirect()->route('suppliers.index')->with('success','Supplier berhasil diperbarui.');
    }
    public function destroy(Supplier $supplier) {
        if ($supplier->products()->exists()) {
            return back()->with('error','Supplier tidak bisa dihapus karena masih dipakai '.$supplier->products()->count().' produk. Pindahkan produk ke supplier lain dulu, atau nonaktifkan supplier ini.');
        }
        $name = $supplier->name;
        $supplier->delete();
        ActivityLog::record('supplier', "Menghapus supplier \"{$name}\".");
        return redirect()->route('suppliers.index')->with('success','Supplier berhasil dihapus.');
    }
    private function validated(Request $request): array {
        $data = $request->validate([
            'name'=>'required|string|max:150',
            'contact_person'=>'nullable|string|max:150',
            'phone'=>'nullable|string|max:30',
            'email'=>'nullable|email|max:150',
            'address'=>'nullable|string|max:1000',
            'city'=>'nullable|string|max:100',
            'notes'=>'nullable|string|max:1000',
            'is_active'=>'nullable|boolean',
        ], ['name.required'=>'Nama supplier wajib diisi.','email.email'=>'Format email supplier tidak valid.']);
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
