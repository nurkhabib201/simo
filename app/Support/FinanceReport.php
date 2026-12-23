<?php
namespace App\Support;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan keuangan periode tertentu.
 * - Penjualan bersih: total nota non-batal (sudah dikurangi diskon; item
 *   refund sudah dikeluarkan dari total nota saat refund).
 * - HPP: snapshot cost_price item terjual (non-refund, nota non-batal);
 *   item lama tanpa snapshot memakai harga beli produk saat ini.
 * - Refund: nilai item yang di-refund pada periode (berdasarkan refunded_at).
 * - Penerimaan: pembayaran tercatat per metode + bank/provider (paid_at).
 */
class FinanceReport {
    public static function summary(string $from, string $to): array {
        $base = Transaction::where('status','!=','batal')->whereDate('transaction_date','>=',$from)->whereDate('transaction_date','<=',$to);
        $gross = (float) (clone $base)->sum('subtotal');
        $discount = (float) (clone $base)->sum('discount');
        $net = (float) (clone $base)->sum('total');
        $hpp = (float) TransactionItem::join('transactions','transactions.id','=','transaction_items.transaction_id')
            ->leftJoin('products','products.id','=','transaction_items.product_id')
            ->where('transactions.status','!=','batal')
            ->whereNull('transaction_items.refunded_at')
            ->whereDate('transactions.transaction_date','>=',$from)->whereDate('transactions.transaction_date','<=',$to)
            ->sum(DB::raw('COALESCE(NULLIF(transaction_items.cost_price,0), products.purchase_price, 0) * transaction_items.qty'));
        $refund = (float) TransactionItem::whereNotNull('refunded_at')
            ->whereDate('refunded_at','>=',$from)->whereDate('refunded_at','<=',$to)
            ->sum('refund_amount');
        $profit = $net - $hpp;
        return [
            'count' => (clone $base)->count(),
            'gross_sales' => $gross,
            'discount' => $discount,
            'net_sales' => $net,
            'hpp' => $hpp,
            'gross_profit' => $profit,
            'margin_percent' => $net > 0 ? round($profit / $net * 100, 2) : 0.0,
            'refund_total' => $refund,
            'paid' => (float) (clone $base)->sum('paid_amount'),
            'remaining' => (float) (clone $base)->sum('remaining'),
        ];
    }

    /** Penerimaan per metode + bank/provider dalam periode (paid_at). */
    public static function receiptsByMethodBank(string $from, string $to) {
        $methodKey = "CASE WHEN payments.payment_method = 'tunai' THEN 'tunai'"
            ." WHEN payments.payment_method = 'qris' THEN 'qris'"
            ." WHEN payments.payment_method IN ('edc','kartu') THEN 'edc'"
            ." WHEN payments.payment_method = 'transfer' THEN 'transfer'"
            ." ELSE 'lainnya' END";
        $rows = Payment::join('transactions','transactions.id','=','payments.transaction_id')
            ->where('transactions.status','!=','batal')
            ->whereDate('payments.paid_at','>=',$from)->whereDate('payments.paid_at','<=',$to)
            ->select(DB::raw($methodKey.' as method_key'),
                DB::raw("COALESCE(NULLIF(payments.provider,''),'-') as provider"),
                DB::raw('COUNT(*) as frekuensi'), DB::raw('SUM(payments.amount) as total_nilai'))
            ->groupBy('method_key','provider')
            ->orderBy('method_key')->orderByDesc('total_nilai')->get();
        return $rows->map(fn ($r) => (object) [
            'method' => $r->method_key,
            'label' => Payment::METHODS[$r->method_key] ?? 'Lainnya / Tanpa Metode',
            'provider' => $r->provider,
            'frekuensi' => (int) $r->frekuensi,
            'total_nilai' => (float) $r->total_nilai,
        ]);
    }

    /** Tren harian penjualan bersih + laba (diisi 0 untuk hari kosong). */
    public static function dailyTrend(string $from, string $to): array {
        $sales = Transaction::where('status','!=','batal')
            ->whereDate('transaction_date','>=',$from)->whereDate('transaction_date','<=',$to)
            ->select('transaction_date', DB::raw('COUNT(*) as total_trx'), DB::raw('SUM(total) as total_nilai'))
            ->groupBy('transaction_date')->get()->keyBy(fn ($r) => Carbon::parse($r->transaction_date)->toDateString());
        $hpp = TransactionItem::join('transactions','transactions.id','=','transaction_items.transaction_id')
            ->leftJoin('products','products.id','=','transaction_items.product_id')
            ->where('transactions.status','!=','batal')
            ->whereNull('transaction_items.refunded_at')
            ->whereDate('transactions.transaction_date','>=',$from)->whereDate('transactions.transaction_date','<=',$to)
            ->select('transactions.transaction_date',
                DB::raw('SUM(COALESCE(NULLIF(transaction_items.cost_price,0), products.purchase_price, 0) * transaction_items.qty) as hpp'))
            ->groupBy('transactions.transaction_date')->get()
            ->keyBy(fn ($r) => Carbon::parse($r->transaction_date)->toDateString());
        $labels = []; $net = []; $profit = []; $rows = [];
        $cursor = Carbon::parse($from); $end = Carbon::parse($to);
        // Batasi titik grafik agar custom range sangat panjang tetap ringan.
        while ($cursor->lte($end) && count($labels) < 366) {
            $key = $cursor->toDateString();
            $sale = (float) ($sales[$key]->total_nilai ?? 0);
            $cost = (float) ($hpp[$key]->hpp ?? 0);
            $labels[] = $cursor->locale('id')->translatedFormat('d/m');
            $net[] = $sale; $profit[] = $sale - $cost;
            $rows[] = (object) ['date'=>$key,'count'=>(int) ($sales[$key]->total_trx ?? 0),
                'net_sales'=>$sale,'hpp'=>$cost,'gross_profit'=>$sale - $cost];
            $cursor->addDay();
        }
        return ['labels'=>$labels,'net'=>$net,'profit'=>$profit,'rows'=>collect($rows)];
    }
}
