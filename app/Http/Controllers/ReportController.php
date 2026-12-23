<?php
namespace App\Http\Controllers;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Support\FinanceReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ReportController extends Controller {
    public function index(Request $request) {
        [$from, $to, $preset] = $this->range($request);
        $base = Transaction::where('status','!=','batal')->whereDate('transaction_date','>=',$from)->whereDate('transaction_date','<=',$to);
        $summary = [
            'count' => (clone $base)->count(),
            'revenue' => (clone $base)->sum('total'),
            'paid' => (clone $base)->sum('paid_amount'),
            'remaining' => (clone $base)->sum('remaining'),
            'discount' => (clone $base)->sum('discount'),
        ];
        // Keuangan: penjualan bersih, HPP (snapshot harga beli), laba kotor,
        // margin, refund, penerimaan per metode/bank, tren harian.
        $finance = FinanceReport::summary($from, $to);
        $byMethodBank = FinanceReport::receiptsByMethodBank($from, $to);
        $trend = FinanceReport::dailyTrend($from, $to);
        $byPayment = (clone $base)->select('payment_status', DB::raw('COUNT(*) as total_trx'), DB::raw('SUM(total) as total_nilai'))
            ->groupBy('payment_status')->get();
        $byStatus = Transaction::whereDate('transaction_date','>=',$from)->whereDate('transaction_date','<=',$to)
            ->select('status', DB::raw('COUNT(*) as total_trx'), DB::raw('SUM(total) as total_nilai'))
            ->groupBy('status')->get();
        $topProducts = TransactionItem::join('transactions','transactions.id','=','transaction_items.transaction_id')
            ->where('transactions.status','!=','batal')->whereNull('transaction_items.refunded_at')->whereDate('transactions.transaction_date','>=',$from)->whereDate('transactions.transaction_date','<=',$to)
            ->select('transaction_items.product_name','transaction_items.category',
                DB::raw('SUM(transaction_items.qty) as qty'), DB::raw('SUM(transaction_items.subtotal) as nilai'))
            ->groupBy('transaction_items.product_name','transaction_items.category')
            ->orderByDesc('qty')->take(10)->get();
        $daily = (clone $base)->select('transaction_date', DB::raw('COUNT(*) as total_trx'), DB::raw('SUM(total) as total_nilai'))
            ->groupBy('transaction_date')->orderBy('transaction_date')->get();
        // Penerimaan kasir per metode: dari catatan pembayaran (paid_at dalam
        // periode filter), nota batal tidak dihitung, metode lama 'kartu'
        // digabung ke EDC Bank, 'lainnya'/kosong ditampilkan terpisah bila ada.
        $methodKey = "CASE WHEN payments.payment_method = 'tunai' THEN 'tunai'"
            ." WHEN payments.payment_method = 'qris' THEN 'qris'"
            ." WHEN payments.payment_method IN ('edc','kartu') THEN 'edc'"
            ." WHEN payments.payment_method = 'transfer' THEN 'transfer'"
            ." ELSE 'lainnya' END";
        $byMethodRaw = Payment::join('transactions','transactions.id','=','payments.transaction_id')
            ->where('transactions.status','!=','batal')
            ->whereDate('payments.paid_at','>=',$from)->whereDate('payments.paid_at','<=',$to)
            ->select(DB::raw($methodKey.' as method_key'),
                DB::raw('COUNT(*) as frekuensi'), DB::raw('SUM(payments.amount) as total_nilai'))
            ->groupBy('method_key')->get()->keyBy('method_key');
        $byMethod = collect(Payment::METHODS)->map(fn ($label, $key) => (object) [
            'method' => $key, 'label' => $label,
            'frekuensi' => (int) ($byMethodRaw[$key]->frekuensi ?? 0),
            'total_nilai' => (float) ($byMethodRaw[$key]->total_nilai ?? 0),
        ]);
        if (isset($byMethodRaw['lainnya'])) {
            $byMethod->push((object) ['method'=>'lainnya','label'=>'Lainnya / Tanpa Metode',
                'frekuensi'=>(int) $byMethodRaw['lainnya']->frekuensi,
                'total_nilai'=>(float) $byMethodRaw['lainnya']->total_nilai]);
        }
        $byMethodTotal = $byMethod->sum('total_nilai');
        return view('reports.index', compact('from','to','preset','summary','finance','byMethodBank','trend','byPayment','byStatus','topProducts','daily','byMethod','byMethodTotal'));
    }
    /** Laporan Keuangan: halaman yang sama, preset bawaan harian (hari ini). */
    public function finance(Request $request) {
        if (!$request->query('preset') && !$request->query('from')) {
            $request->merge(['preset' => 'harian']);
        }
        return $this->index($request);
    }
    public function exportCsv(Request $request) {
        [$from, $to] = $this->range($request);
        $rows = Transaction::with('customer')->whereDate('transaction_date','>=',$from)->whereDate('transaction_date','<=',$to)
            ->orderBy('transaction_date')->get();
        $filename = 'laporan-transaksi-simo-'.$from.'-sd-'.$to.'.csv';
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output','w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Kode','Tanggal','Pelanggan','No HP','Status Pengerjaan','Status Bayar','Subtotal','Diskon','Total','Dibayar','Sisa','Metode Bayar','Tanggal Ambil'], ';');
            foreach ($rows as $t) {
                fputcsv($out, [$t->code,$t->transaction_date->format('Y-m-d'),$t->customer?->name,$t->customer?->phone,
                    status_label($t->status),status_label($t->payment_status),(float)$t->subtotal,(float)$t->discount,
                    (float)$t->total,(float)$t->paid_amount,(float)$t->remaining,status_label($t->payment_method),
                    $t->pickup_date?->format('Y-m-d')], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type'=>'text/csv; charset=UTF-8']);
    }
    /** CSV keuangan: ringkasan, tren harian, penerimaan per metode/bank. */
    public function exportFinanceCsv(Request $request) {
        [$from, $to] = $this->range($request);
        $finance = FinanceReport::summary($from, $to);
        $trend = FinanceReport::dailyTrend($from, $to);
        $byMethodBank = FinanceReport::receiptsByMethodBank($from, $to);
        $filename = 'laporan-keuangan-simo-'.$from.'-sd-'.$to.'.csv';
        return response()->streamDownload(function () use ($from, $to, $finance, $trend, $byMethodBank) {
            $num = fn ($v) => is_numeric($v) && (float) $v === floor((float) $v) ? (int) $v : $v;
            $out = fopen('php://output','w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Laporan Keuangan SIMO', $from, $to], ';');
            fputcsv($out, ['Ringkasan','Nilai'], ';');
            foreach ([
                ['Jumlah Transaksi (non-batal)', $finance['count']],
                ['Penjualan Kotor (subtotal)', $finance['gross_sales']],
                ['Diskon', $finance['discount']],
                ['Penjualan Bersih', $finance['net_sales']],
                ['HPP', $finance['hpp']],
                ['Laba Kotor', $finance['gross_profit']],
                ['Margin (%)', $finance['margin_percent']],
                ['Refund', $finance['refund_total']],
                ['Sudah Dibayar', $finance['paid']],
                ['Sisa Tagihan', $finance['remaining']],
            ] as $row) fputcsv($out, [$row[0], $num($row[1])], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['Tanggal','Transaksi','Penjualan Bersih','HPP','Laba Kotor'], ';');
            foreach ($trend['rows'] as $r) {
                fputcsv($out, [$r->date,$r->count,$num($r->net_sales),$num($r->hpp),$num($r->gross_profit)], ';');
            }
            fputcsv($out, [], ';');
            fputcsv($out, ['Metode','Bank/Provider','Frekuensi','Jumlah Diterima'], ';');
            foreach ($byMethodBank as $r) {
                fputcsv($out, [$r->label,$r->provider,$r->frekuensi,$num($r->total_nilai)], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type'=>'text/csv; charset=UTF-8']);
    }
    /** Preset: harian (hari ini), mingguan (Senin–Minggu ini), bulanan
     *  (bulan ini), custom (from/to). Tanpa preset + ada from/to = custom;
     *  tanpa keduanya = bulanan (perilaku lama). */
    private function range(Request $request): array {
        $preset = $request->query('preset');
        $today = Carbon::today();
        if ($preset === 'harian') {
            return [$today->toDateString(), $today->toDateString(), 'harian'];
        }
        if ($preset === 'mingguan') {
            return [$today->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
                    $today->copy()->endOfWeek(Carbon::SUNDAY)->toDateString(), 'mingguan'];
        }
        if ($preset === 'bulanan') {
            return [$today->copy()->startOfMonth()->toDateString(),
                    $today->copy()->endOfMonth()->toDateString(), 'bulanan'];
        }
        if ($request->query('from') || $request->query('to') || $preset === 'custom') {
            $from = $request->query('from') ?: $today->startOfMonth()->toDateString();
            $to = $request->query('to') ?: $today->toDateString();
            if ($from > $to) [$from,$to] = [$to,$from];
            return [$from, $to, 'custom'];
        }
        return [$today->copy()->startOfMonth()->toDateString(), $today->toDateString(), 'bulanan'];
    }
}
