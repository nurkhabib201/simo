<?php
namespace App\Http\Controllers;
use App\Http\Requests\CustomerRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use Illuminate\Http\Request;
class CustomerController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->query('q'));
        $customers = Customer::when($q, fn($query) => $query->where(fn($w) =>
                $w->where('name','like',"%$q%")->orWhere('phone','like',"%$q%")->orWhere('email','like',"%$q%")))
            ->withCount('transactions')->latest()->paginate(12)->withQueryString();
        return view('customers.index', compact('customers','q'));
    }
    public function create() { return view('customers.form', ['customer'=>new Customer]); }
    public function store(CustomerRequest $request) {
        $customer = Customer::create($request->validated());
        ActivityLog::record('pelanggan', "Menambah pelanggan \"{$customer->name}\".");
        return redirect()->route('customers.index')->with('success','Pelanggan berhasil ditambahkan.');
    }
    public function show(Customer $customer) {
        $customer->load(['transactions'=>fn($q)=>$q->latest('transaction_date')->take(10)]);
        return view('customers.show', compact('customer'));
    }
    public function edit(Customer $customer) { return view('customers.form', compact('customer')); }
    public function update(CustomerRequest $request, Customer $customer) {
        $customer->update($request->validated());
        ActivityLog::record('pelanggan', "Memperbarui pelanggan \"{$customer->name}\".");
        return redirect()->route('customers.index')->with('success','Data pelanggan berhasil diperbarui.');
    }
    public function destroy(Customer $customer) {
        if ($customer->transactions()->exists()) {
            return back()->with('error','Pelanggan tidak bisa dihapus karena sudah memiliki transaksi.');
        }
        $name = $customer->name;
        $customer->delete();
        ActivityLog::record('pelanggan', "Menghapus pelanggan \"{$name}\".");
        return redirect()->route('customers.index')->with('success','Pelanggan berhasil dihapus.');
    }
}
