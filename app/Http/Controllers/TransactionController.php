<?php
namespace App\Http\Controllers;
use App\Http\Requests\TransactionRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class TransactionController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status'); $payment = $request->query('payment_status');
        $transactions = Transaction::with('customer')
            ->when($q, fn($query)=>$query->where(fn($w)=>$w->where('code','like',"%$q%")
                ->orWhereHas('customer', fn($c)=>$c->where('name','like',"%$q%")->orWhere('phone','like',"%$q%"))))
            ->when($status, fn($query)=>$query->where('status',$status))
            ->when($payment, fn($query)=>$query->where('payment_status',$payment))
            ->latest('transaction_date')->latest('id')->paginate(12)->withQueryString();
        return view('transactions.index', compact('transactions','q','status','payment'));
    }
    public function create() {
        $customers = Customer::orderBy('name')->get();
        $frames = Product::active()->where('category','frame')->where('stock','>',0)->orderBy('name')->get();
        $lenses = Product::active()->whereIn('category',['lensa','softlens'])->where('stock','>',0)->orderBy('name')->get();
        $accessories = Product::active()->where('category','aksesori')->where('stock','>',0)->orderBy('name')->get();
        return view('transactions.create', compact('customers','frames','lenses','accessories'));
    }
    public function store(TransactionRequest $request) {
        $data = $request->validated();
        $ids = array_values(array_filter([$data['frame_id'] ?? null, $data['lens_id'] ?? null, $data['accessory_id'] ?? null]));
        if (count($ids) === 0) {
            throw ValidationException::withMessages(['frame_id'=>'Pilih minimal satu item: frame, lensa, atau aksesori.']);
        }
        $transaction = DB::transaction(function () use ($data, $ids, $request) {
            $products = Product::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            // Hitung qty per produk (jika produk yang sama dipilih dua kali)
            $qtyById = array_count_values($ids);
            $subtotal = 0;
            foreach ($qtyById as $id => $qty) {
                $p = $products[$id] ?? null;
                if (!$p || !$p->is_active) throw ValidationException::withMessages(['frame_id'=>'Salah satu produk tidak aktif / tidak ditemukan.']);
                if ($p->stock < $qty) throw ValidationException::withMessages(['frame_id'=>"Stok {$p->name} tidak cukup (tersisa {$p->stock})."]);
                $subtotal += (float) $p->selling_price * $qty;
            }
            $discount = (float) ($data['discount'] ?? 0);
            if ($discount > $subtotal) throw ValidationException::withMessages(['discount'=>'Diskon tidak boleh melebihi subtotal.']);
            $total = $subtotal - $discount;
            $paid = (float) ($data['paid_amount'] ?? 0);
            if ($paid > $total) throw ValidationException::withMessages(['paid_amount'=>'Uang dibayar tidak boleh melebihi total ('.rupiah($total).').']);
            $date = Carbon::parse($data['transaction_date']);
            $seq = Transaction::whereDate('created_at', Carbon::today())->count() + 1;
            do { $code = 'TRX-'.$date->format('Ymd').'-'.str_pad((string)$seq, 4, '0', STR_PAD_LEFT); $seq++; }
            while (Transaction::where('code',$code)->exists());
            $trx = new Transaction([
                'code'=>$code,'customer_id'=>$data['customer_id'],'user_id'=>$request->user()?->id,
                'transaction_date'=>$data['transaction_date'],'pickup_date'=>$data['pickup_date'] ?? null,
                'status'=>'diterima','subtotal'=>$subtotal,'discount'=>$discount,'total'=>$total,
                'paid_amount'=>$paid,'payment_method'=>$data['payment_method'] ?? null,
                'od_sph'=>$data['od_sph'] ?? null,'od_cyl'=>$data['od_cyl'] ?? null,'od_axis'=>$data['od_axis'] ?? null,'od_add'=>$data['od_add'] ?? null,
                'os_sph'=>$data['os_sph'] ?? null,'os_cyl'=>$data['os_cyl'] ?? null,'os_axis'=>$data['os_axis'] ?? null,'os_add'=>$data['os_add'] ?? null,
                'pd'=>$data['pd'] ?? null,'notes'=>$data['notes'] ?? null,
            ]);
            $trx->refreshPaymentStatus();
            $trx->save();
            foreach ($qtyById as $id => $qty) {
                $p = $products[$id];
                $trx->items()->create(['product_id'=>$p->id,'product_name'=>trim(($p->brand ? $p->brand.' ' : '').$p->name),
                    'category'=>$p->category_name,'price'=>$p->selling_price,'qty'=>$qty,'subtotal'=>(float)$p->selling_price*$qty]);
                $p->decrement('stock', $qty);
            }
            if ($paid > 0) {
                $trx->payments()->create(['amount'=>$paid,'payment_method'=>$data['payment_method'] ?? null,
                    'paid_at'=>$data['transaction_date'],'notes'=>'Pembayaran awal / DP']);
            }
            return $trx;
        });
        ActivityLog::record('transaksi', 'Membuat transaksi '.$transaction->code.' untuk '.($transaction->customer?->name ?? 'pelanggan').' senilai '.rupiah($transaction->total).'.');
        return redirect()->route('transactions.show', $transaction)
            ->with('success','Transaksi '.$transaction->code.' berhasil dibuat. Stok sudah dikurangi.');
    }
    public function show(Transaction $transaction) {
        $transaction->load(['customer','items.product','payments','user']);
        return view('transactions.show', compact('transaction'));
    }
    public function print(Transaction $transaction) {
        $transaction->load(['customer','items','payments']);
        $settings = Setting::allValues();
        return view('transactions.print', compact('transaction','settings'));
    }
    public function updateStatus(Request $request, Transaction $transaction) {
        $data = $request->validate(['status'=>['required', Rule::in(array_keys(Transaction::STATUSES))]],
            ['status.required'=>'Status wajib dipilih.']);
        if ($transaction->status === 'batal' && $data['status'] !== 'batal') {
            return back()->with('error','Transaksi yang sudah batal tidak bisa diaktifkan kembali. Buat transaksi baru.');
        }
        DB::transaction(function () use ($transaction, $data) {
            if ($data['status'] === 'batal') $transaction->restoreStock();
            $transaction->status = $data['status'];
            $transaction->save();
        });
        ActivityLog::record('transaksi', 'Mengubah status transaksi '.$transaction->code.' menjadi '.status_label($data['status']).'.');
        return back()->with('success','Status pengerjaan diubah menjadi '.status_label($data['status']).'.');
    }
    public function addPayment(Request $request, Transaction $transaction) {
        if ($transaction->status === 'batal') return back()->with('error','Transaksi batal tidak bisa menerima pembayaran.');
        $data = $request->validate([
            'amount'=>'required|numeric|min:1',
            'payment_method'=>['nullable', Rule::in(array_keys(Transaction::PAYMENT_METHODS))],
            'paid_at'=>'nullable|date','notes'=>'nullable|string|max:500',
        ], ['amount.required'=>'Nominal pembayaran wajib diisi.','amount.min'=>'Nominal pembayaran harus lebih dari 0.']);
        if ((float)$data['amount'] > (float)$transaction->remaining) {
            return back()->withErrors(['amount'=>'Nominal melebihi sisa tagihan ('.rupiah($transaction->remaining).').'])->withInput();
        }
        DB::transaction(function () use ($transaction, $data) {
            $transaction->payments()->create(['amount'=>$data['amount'],'payment_method'=>$data['payment_method'] ?? null,
                'paid_at'=>$data['paid_at'] ?? now()->toDateString(),'notes'=>$data['notes'] ?? 'Pembayaran / pelunasan']);
            $transaction->paid_amount = (float)$transaction->paid_amount + (float)$data['amount'];
            if (!empty($data['payment_method'])) $transaction->payment_method = $data['payment_method'];
            $transaction->refreshPaymentStatus();
            $transaction->save();
        });
        ActivityLog::record('pembayaran', 'Mencatat pembayaran '.rupiah($data['amount']).' untuk transaksi '.$transaction->code.'.');
        return back()->with('success','Pembayaran berhasil dicatat. Status bayar: '.status_label($transaction->fresh()->payment_status).'.');
    }
    public function destroy(Transaction $transaction) {
        $code = $transaction->code;
        DB::transaction(function () use ($transaction) {
            $transaction->restoreStock();
            $transaction->save();
            $transaction->delete();
        });
        ActivityLog::record('transaksi', 'Menghapus transaksi '.$code.' (stok item aktif dikembalikan bila belum).');
        return redirect()->route('transactions.index')->with('success','Transaksi dihapus dan stok dikembalikan.');
    }

    /** Refund satu item: stok kembali, total nota dihitung ulang. Anti dobel via refunded_at. */
    public function refundItem(Request $request, Transaction $transaction, TransactionItem $item) {
        abort_unless($item->transaction_id === $transaction->id, 404);
        $data = $request->validate(['reason'=>'required|string|max:1000'],
            ['reason.required'=>'Alasan refund wajib diisi.']);
        if ($transaction->status === 'batal') {
            return back()->with('error','Transaksi sudah batal/refund penuh, item tidak bisa di-refund lagi.');
        }
        if ($item->is_refunded) {
            return back()->with('error','Item ini sudah pernah di-refund, tidak bisa di-refund dua kali.');
        }
        DB::transaction(function () use ($transaction, $item, $data) {
            $fresh = TransactionItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ($fresh->is_refunded) return; // anti dobel saat request bersamaan
            $fresh->update([
                'refunded_at'=>now(),
                'refund_amount'=>$fresh->subtotal,
                'refund_reason'=>$data['reason'],
            ]);
            if ($fresh->product_id) {
                Product::whereKey($fresh->product_id)->increment('stock', $fresh->qty);
            }
            $transaction->recalculateTotals();
            $transaction->save();
        });
        ActivityLog::record('refund_item', 'Refund item "'.$item->product_name.'" pada transaksi '.$transaction->code.
            ' senilai '.rupiah($item->subtotal).'. Alasan: '.$data['reason']);
        $msg = 'Item '.$item->product_name.' berhasil di-refund ('.rupiah($item->subtotal).'), stok dikembalikan.';
        if ($transaction->fresh()->overpaid > 0) {
            $msg .= ' Kelebihan bayar '.rupiah($transaction->fresh()->overpaid).' perlu dikembalikan ke pelanggan.';
        }
        return back()->with('success', $msg);
    }

    /** Refund / batal semua 1 nota: semua item aktif di-refund, stok kembali sekali, status batal. */
    public function refundAll(Request $request, Transaction $transaction) {
        $data = $request->validate(['reason'=>'required|string|max:1000'],
            ['reason.required'=>'Alasan refund/batal nota wajib diisi.']);
        if ($transaction->status === 'batal' || !$transaction->has_active_items) {
            return back()->with('error','Nota ini sudah batal / refund penuh, tidak bisa di-refund lagi.');
        }
        $refundTotal = 0;
        DB::transaction(function () use ($transaction, $data, &$refundTotal) {
            $items = $transaction->items()->whereNull('refunded_at')->lockForUpdate()->get();
            foreach ($items as $item) {
                $refundTotal += (float) $item->subtotal;
                $item->update([
                    'refunded_at'=>now(),
                    'refund_amount'=>$item->subtotal,
                    'refund_reason'=>$data['reason'],
                ]);
                if ($item->product_id) {
                    Product::whereKey($item->product_id)->increment('stock', $item->qty);
                }
            }
            $transaction->status = 'batal';
            $transaction->refunded_at = now();
            $transaction->refund_reason = $data['reason'];
            // Semua stok sudah kembali lewat refund item di atas; tandai agar
            // batal/hapus berikutnya tidak mengembalikan stok dua kali.
            $transaction->stock_restored = true;
            $transaction->recalculateTotals();
            $transaction->save();
        });
        ActivityLog::record('refund_nota', 'Refund/batal semua nota '.$transaction->code.
            ' senilai '.rupiah($refundTotal).'. Alasan: '.$data['reason']);
        $msg = 'Nota '.$transaction->code.' berhasil di-refund/batal semua ('.rupiah($refundTotal).'), semua stok dikembalikan.';
        if ($transaction->fresh()->overpaid > 0) {
            $msg .= ' Kelebihan bayar '.rupiah($transaction->fresh()->overpaid).' perlu dikembalikan ke pelanggan.';
        }
        return back()->with('success', $msg);
    }
}
