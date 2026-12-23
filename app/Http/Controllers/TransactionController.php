<?php
namespace App\Http\Controllers;
use App\Http\Requests\TransactionRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\Payment;
use App\Models\TransactionItem;
use App\Support\CashierPayment;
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
        // Produk stok habis tetap ditampilkan di combobox (ditandai & tidak
        // bisa dipilih); validasi server tetap menolak stok tidak cukup.
        $frames = Product::active()->where('category','frame')->orderBy('name')->get();
        $lenses = Product::active()->whereIn('category',['lensa','softlens'])->orderBy('name')->get();
        $accessories = Product::active()->where('category','aksesori')->orderBy('name')->get();
        return view('transactions.create', compact('customers','frames','lenses','accessories'));
    }
    public function store(TransactionRequest $request) {
        $data = $request->validated();
        $ids = array_values(array_filter([$data['frame_id'] ?? null, $data['lens_id'] ?? null, $data['accessory_id'] ?? null]));
        if (count($ids) === 0) {
            throw ValidationException::withMessages(['frame_id'=>'Pilih minimal satu item: frame, lensa, atau aksesori.']);
        }
        [$transaction, $initialPayment, $newCustomer] = DB::transaction(function () use ($data, $ids, $request) {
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
            // Panel kasir: tunai tercatat min(uang diterima,total)+kembalian server;
            // QRIS/EDC/transfer tercatat apa adanya (kelebihan ditolak);
            // nominal kosong = simpan belum bayar.
            $payment = CashierPayment::resolve($data, $total, false, 'paid_amount');
            $paid = $payment ? (float) $payment['amount'] : 0;
            // Pelanggan baru cepat dari form transaksi (kasir tidak punya akses
            // master data pelanggan). Dibuat di dalam transaksi DB yang sama,
            // setelah stok/pembayaran lolos validasi, jadi tidak ada pelanggan
            // yatim bila transaksi gagal. Bila customer_id dipilih, field
            // pelanggan baru diabaikan.
            $customerId = $data['customer_id'] ?? null;
            $newCustomer = null;
            if (empty($customerId)) {
                $newCustomer = Customer::create([
                    'name'=>trim($data['new_customer_name']),
                    'phone'=>trim((string) ($data['new_customer_phone'] ?? '')) ?: null,
                    'address'=>trim((string) ($data['new_customer_address'] ?? '')) ?: null,
                ]);
                $customerId = $newCustomer->id;
            }
            $date = Carbon::parse($data['transaction_date']);
            $seq = Transaction::whereDate('created_at', Carbon::today())->count() + 1;
            do { $code = 'TRX-'.$date->format('Ymd').'-'.str_pad((string)$seq, 4, '0', STR_PAD_LEFT); $seq++; }
            while (Transaction::where('code',$code)->exists());
            $trx = new Transaction([
                'code'=>$code,'customer_id'=>$customerId,'user_id'=>$request->user()?->id,
                'transaction_date'=>$data['transaction_date'],'pickup_date'=>$data['pickup_date'] ?? null,
                'status'=>'diterima','subtotal'=>$subtotal,'discount'=>$discount,'total'=>$total,
                'paid_amount'=>$paid,'payment_method'=>$payment['payment_method'] ?? null,
                'od_sph'=>$data['od_sph'] ?? null,'od_cyl'=>$data['od_cyl'] ?? null,'od_axis'=>$data['od_axis'] ?? null,'od_add'=>$data['od_add'] ?? null,
                'os_sph'=>$data['os_sph'] ?? null,'os_cyl'=>$data['os_cyl'] ?? null,'os_axis'=>$data['os_axis'] ?? null,'os_add'=>$data['os_add'] ?? null,
                'pd'=>$data['pd'] ?? null,'notes'=>$data['notes'] ?? null,
            ]);
            $trx->refreshPaymentStatus();
            $trx->save();
            foreach ($qtyById as $id => $qty) {
                $p = $products[$id];
                $trx->items()->create(['product_id'=>$p->id,'product_name'=>trim(($p->brand ? $p->brand.' ' : '').$p->name),
                    'category'=>$p->category_name,'price'=>$p->selling_price,
                    // Snapshot harga beli untuk HPP/laba historis yang akurat.
                    'cost_price'=>$p->purchase_price,
                    'qty'=>$qty,'subtotal'=>(float)$p->selling_price*$qty]);
                $p->decrement('stock', $qty);
            }
            $paymentRecord = null;
            if ($payment) {
                $paymentRecord = $trx->payments()->create(array_merge($payment, [
                    'paid_at'=>$data['transaction_date'],'user_id'=>$request->user()?->id,
                ]));
            }
            return [$trx, $paymentRecord, $newCustomer];
        });
        if ($newCustomer) {
            ActivityLog::record('pelanggan', 'Menambah pelanggan baru '.$newCustomer->name
                .($newCustomer->phone ? ' ('.$newCustomer->phone.')' : '').' dari form transaksi '.$transaction->code.'.');
        }
        ActivityLog::record('transaksi', 'Membuat transaksi '.$transaction->code.' untuk '.($transaction->customer?->name ?? 'pelanggan').' senilai '.rupiah($transaction->total).'.');
        if ($initialPayment) {
            ActivityLog::record('pembayaran', self::paymentLogDescription($initialPayment, $transaction));
        }
        $message = 'Transaksi '.$transaction->code.' berhasil dibuat. Stok sudah dikurangi.';
        if ($initialPayment && (float) ($initialPayment->change_amount ?? 0) > 0) {
            $message .= ' Kembalian pelanggan '.rupiah($initialPayment->change_amount).'.';
        }
        return redirect()->route('transactions.show', $transaction)->with('success', $message)
            ->with('auto_print_tx', $transaction->id);
    }
    public function show(Transaction $transaction) {
        $transaction->load(['customer','items.product','payments.user','user']);
        $settings = Setting::allValues();
        return view('transactions.show', compact('transaction','settings'));
    }
    public function print(Transaction $transaction) {
        $transaction->load(['customer','items','payments.user','user']);
        $settings = Setting::allValues();
        return view('transactions.print', compact('transaction','settings'));
    }
    public function updateStatus(Request $request, Transaction $transaction) {
        $data = $request->validate(['status'=>['required', Rule::in(array_keys(Transaction::STATUSES))]],
            ['status.required'=>'Status wajib dipilih.']);
        // Anti-fraud: 'batal' mengembalikan stok, jadi hanya Admin RO yang
        // boleh. Kasir hanya status pengerjaan/pengambilan.
        abort_if($data['status'] === 'batal' && !$request->user()?->isAdmin(), 403,
            'Kasir tidak bisa membatalkan transaksi (stok akan kembali). Minta Admin (petugas RO) untuk pembatalan/refund.');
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
        $data = $request->validate(array_merge([
            'amount'=>'nullable|numeric|min:0',
            'payment_method'=>['nullable', Rule::in([...array_keys(Transaction::PAYMENT_METHODS), 'kartu'])],
            'paid_at'=>'nullable|date','notes'=>'nullable|string|max:500',
        ], CashierPayment::rules()), [
            'payment_method.in'=>'Metode pembayaran tidak valid. Pilih Tunai, QRIS, EDC Bank, atau Transfer.',
            'cash_received.numeric'=>'Uang diterima harus berupa angka.',
            'cash_received.min'=>'Uang diterima tidak boleh negatif.',
        ]);
        // Kunci baris transaksi agar sisa yang dipakai validasi adalah yang terbaru.
        $payment = DB::transaction(function () use ($transaction, $data, $request) {
            $fresh = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            if ($fresh->status === 'batal') {
                throw ValidationException::withMessages(['amount'=>'Transaksi batal tidak bisa menerima pembayaran.']);
            }
            $attrs = CashierPayment::resolve($data, (float) $fresh->remaining, true, 'amount');
            $record = $fresh->payments()->create(array_merge($attrs, [
                'paid_at'=>$data['paid_at'] ?? now()->toDateString(),
                'user_id'=>$request->user()?->id,
            ]));
            $fresh->paid_amount = (float) $fresh->paid_amount + (float) $attrs['amount'];
            if (!empty($attrs['payment_method'])) $fresh->payment_method = $attrs['payment_method'];
            $fresh->refreshPaymentStatus();
            $fresh->save();
            $transaction->setRawAttributes($fresh->getAttributes(), true);
            return $record;
        });
        ActivityLog::record('pembayaran', self::paymentLogDescription($payment, $transaction));
        $message = 'Pembayaran '.rupiah($payment->amount).' via '.$payment->summary_label
            .' berhasil dicatat. Status bayar: '.status_label($transaction->fresh()->payment_status).'.';
        if ((float) ($payment->change_amount ?? 0) > 0) {
            $message .= ' Kembalian pelanggan '.rupiah($payment->change_amount).'.';
        }
        return back()->with('success', $message)->with('auto_print_tx', $transaction->id);
    }
    /** Deskripsi log sistem dengan detail pembayaran kasir. */
    private static function paymentLogDescription(Payment $payment, Transaction $transaction): string {
        $parts = ['Mencatat pembayaran '.rupiah($payment->amount).' via '.$payment->summary_label
            .' untuk transaksi '.$transaction->code.'.'];
        foreach ($payment->detail_lines as $line) $parts[] = $line.'.';
        return implode(' ', $parts);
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
