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
        $customer->load([
            'transactions'=>fn($q)=>$q->with('items')->latest('transaction_date')->latest('id')->take(20),
            'eyeExaminations.examiner',
        ]);
        // Timeline pemeriksaan: rekam medis + resep dari transaksi, terbaru dulu.
        $timeline = collect()
            ->concat($customer->eyeExaminations->map(fn ($e) => (object) [
                'type'=>'rekam_medis','date'=>$e->examined_at,'examination'=>$e,'transaction'=>null]))
            ->concat($customer->transactions
                ->filter(fn ($t) => collect(['od_sph','od_cyl','os_sph','os_cyl','pd'])
                    ->contains(fn ($f) => $t->{$f} !== null))
                ->map(fn ($t) => (object) [
                    'type'=>'transaksi','date'=>$t->transaction_date,'examination'=>null,'transaction'=>$t]))
            ->sortByDesc(fn ($row) => $row->date->timestamp)->values();
        return view('customers.show', compact('customer','timeline'));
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
