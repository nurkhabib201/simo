<?php
namespace App\Http\Controllers;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ReportController extends Controller {
    public function index(Request $request) {
        [$from, $to] = $this->range($request);
        $base = Transaction::where('status','!=','batal')->whereBetween('transaction_date',[$from,$to]);
        $summary = [
            'count' => (clone $base)->count(),
            'revenue' => (clone $base)->sum('total'),
            'paid' => (clone $base)->sum('paid_amount'),
            'remaining' => (clone $base)->sum('remaining'),
            'discount' => (clone $base)->sum('discount'),
        ];
        $byPayment = (clone $base)->select('payment_status', DB::raw('COUNT(*) as total_trx'), DB::raw('SUM(total) as total_nilai'))
            ->groupBy('payment_status')->get();
        $byStatus = Transaction::whereBetween('transaction_date',[$from,$to])
            ->select('status', DB::raw('COUNT(*) as total_trx'), DB::raw('SUM(total) as total_nilai'))
            ->groupBy('status')->get();
        $topProducts = TransactionItem::join('transactions','transactions.id','=','transaction_items.transaction_id')
            ->where('transactions.status','!=','batal')->whereNull('transaction_items.refunded_at')->whereBetween('transactions.transaction_date',[$from,$to])
            ->select('transaction_items.product_name','transaction_items.category',
                DB::raw('SUM(transaction_items.qty) as qty'), DB::raw('SUM(transaction_items.subtotal) as nilai'))
            ->groupBy('transaction_items.product_name','transaction_items.category')
            ->orderByDesc('qty')->take(10)->get();
        $daily = (clone $base)->select('transaction_date', DB::raw('COUNT(*) as total_trx'), DB::raw('SUM(total) as total_nilai'))
            ->groupBy('transaction_date')->orderBy('transaction_date')->get();
        return view('reports.index', compact('from','to','summary','byPayment','byStatus','topProducts','daily'));
    }
    public function exportCsv(Request $request) {
        [$from, $to] = $this->range($request);
        $rows = Transaction::with('customer')->whereBetween('transaction_date',[$from,$to])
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
    private function range(Request $request): array {
        $from = $request->query('from') ?: Carbon::today()->startOfMonth()->toDateString();
        $to = $request->query('to') ?: Carbon::today()->toDateString();
        if ($from > $to) [$from,$to] = [$to,$from];
        return [$from,$to];
    }
}
