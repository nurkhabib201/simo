<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\EmployeeEvaluation;
use App\Models\EyeExamination;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class BackupController extends Controller {
    public function index() {
        $settings = Setting::allValues();
        $counts = [
            'Pelanggan'=>Customer::count(),'Kategori'=>Category::count(),'Supplier'=>Supplier::count(),
            'Produk'=>Product::count(),'Transaksi'=>Transaction::count(),
            'Stok Opname'=>StockOpname::count(),'Rekam Medis'=>EyeExamination::count(),
        ];
        return view('settings.backup', compact('settings','counts'));
    }

    public function download(Request $request) {
        $payload = [
            'app'=>'SIMO','version'=>2,'exported_at'=>now()->toIso8601String(),
            'data'=>[
                'customers'=>Customer::orderBy('id')->get()->toArray(),
                'categories'=>Category::orderBy('id')->get()->toArray(),
                'suppliers'=>Supplier::orderBy('id')->get()->toArray(),
                'products'=>Product::orderBy('id')->get()->toArray(),
                'transactions'=>Transaction::with(['items','payments'])->orderBy('id')->get()->toArray(),
                'stock_opnames'=>StockOpname::orderBy('id')->get()->toArray(),
                'eye_examinations'=>EyeExamination::orderBy('id')->get()->toArray(),
                'work_schedules'=>WorkSchedule::orderBy('id')->get()->toArray(),
                'employee_evaluations'=>EmployeeEvaluation::orderBy('id')->get()->toArray(),
                'settings'=>Setting::allValues(),
            ],
        ];
        Setting::setValues([
            'last_backup_at'=>now()->toDateTimeString(),
            'last_backup_by'=>$request->user()?->name ?? '',
        ]);
        ActivityLog::record('backup', 'Mengunduh backup JSON seluruh data utama SIMO.');
        $filename = 'backup-simo-'.now()->format('Ymd-His').'.json';
        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type'=>'application/json; charset=UTF-8']);
    }

    public function restore(Request $request) {
        $request->validate([
            'backup_file'=>'required|file|max:10240',
            'confirm'=>'required|accepted',
        ], [
            'backup_file.required'=>'File backup JSON wajib dipilih.',
            'backup_file.max'=>'Ukuran file backup maksimal 10 MB.',
            'confirm.accepted'=>'Centang konfirmasi dulu: restore akan mengganti data saat ini.',
        ]);
        $raw = file_get_contents($request->file('backup_file')->getRealPath());
        $payload = json_decode($raw, true);
        if (!is_array($payload) || ($payload['app'] ?? null) !== 'SIMO' || !is_array($payload['data'] ?? null)) {
            return back()->with('error','File tidak valid: bukan file backup SIMO (struktur JSON tidak dikenali).');
        }
        $data = $payload['data'];
        foreach (['customers','categories','suppliers','products','transactions','stock_opnames'] as $key) {
            if (!isset($data[$key]) || !is_array($data[$key])) {
                return back()->with('error',"File backup tidak lengkap: bagian \"{$key}\" tidak ditemukan.");
            }
        }
        try {
            DB::transaction(function () use ($data) {
                Schema::disableForeignKeyConstraints();
                try {
                    foreach (['payments','transaction_items','transactions','stock_opnames','eye_examinations','work_schedules','employee_evaluations','products','suppliers','categories','customers'] as $table) {
                        DB::table($table)->delete();
                    }
                    $insert = function (string $table, array $rows, array $allowed) {
                        foreach ($rows as $row) {
                            if (!is_array($row)) continue;
                            $clean = array_intersect_key($row, array_flip($allowed));
                            DB::table($table)->insert($clean);
                        }
                    };
                    $insert('customers', $data['customers'],
                        ['id','name','phone','email','address','birth_date','notes','created_at','updated_at']);
                    $insert('categories', $data['categories'],
                        ['id','name','slug','description','is_active','created_at','updated_at']);
                    $insert('suppliers', $data['suppliers'],
                        ['id','name','contact_person','phone','email','address','city','notes','is_active','created_at','updated_at']);
                    $insert('products', $data['products'],
                        ['id','sku','name','brand','category','category_id','supplier_id','purchase_price','selling_price','stock','min_stock','unit','description','is_active','created_at','updated_at']);
                    $userIds = User::pluck('id')->all();
                    foreach ($data['transactions'] as $trx) {
                        if (!is_array($trx)) continue;
                        $items = $trx['items'] ?? []; $payments = $trx['payments'] ?? [];
                        unset($trx['items'], $trx['payments'], $trx['customer'], $trx['user']);
                        if (isset($trx['user_id']) && !in_array($trx['user_id'], $userIds)) $trx['user_id'] = null;
                        $allowed = ['id','code','customer_id','user_id','transaction_date','pickup_date','status','payment_status',
                            'subtotal','discount','total','paid_amount','remaining','payment_method',
                            'od_sph','od_cyl','od_axis','od_add','os_sph','os_cyl','os_axis','os_add','pd','notes',
                            'stock_restored','refunded_at','refund_reason','created_at','updated_at'];
                        DB::table('transactions')->insert(array_intersect_key($trx, array_flip($allowed)));
                        $insert('transaction_items', is_array($items) ? $items : [],
                            ['id','transaction_id','product_id','product_name','category','price','cost_price','qty','subtotal','refunded_at','refund_amount','refund_reason','created_at','updated_at']);
                        $paymentRows = [];
                        foreach (is_array($payments) ? $payments : [] as $paymentRow) {
                            if (!is_array($paymentRow)) continue;
                            unset($paymentRow['user']);
                            if (isset($paymentRow['user_id']) && !in_array($paymentRow['user_id'], $userIds)) {
                                $paymentRow['user_id'] = null;
                            }
                            $paymentRows[] = $paymentRow;
                        }
                        $insert('payments', $paymentRows,
                            ['id','transaction_id','amount','payment_method','provider','reference_number',
                             'cash_received','change_amount','card_type','card_last4','paid_at','notes','user_id',
                             'created_at','updated_at']);
                    }
                    foreach ($data['stock_opnames'] as $row) {
                        if (!is_array($row)) continue;
                        if (isset($row['user_id']) && !in_array($row['user_id'], $userIds)) $row['user_id'] = null;
                        $allowed = ['id','product_id','system_stock','physical_stock','difference','reason','notes','user_id','opname_date','created_at','updated_at'];
                        DB::table('stock_opnames')->insert(array_intersect_key($row, array_flip($allowed)));
                    }
                    // Tabel baru bersifat opsional agar backup lama tetap bisa di-restore.
                    foreach ((array) ($data['eye_examinations'] ?? []) as $row) {
                        if (!is_array($row)) continue;
                        if (isset($row['user_id']) && !in_array($row['user_id'], $userIds)) $row['user_id'] = null;
                        $insert('eye_examinations', [$row],
                            ['id','customer_id','user_id','examined_at','complaint','visus_od','visus_os',
                             'od_sph','od_cyl','od_axis','od_add','os_sph','os_cyl','os_axis','os_add','pd',
                             'notes','recommendation','next_control_date','created_at','updated_at']);
                    }
                    foreach (['work_schedules'=>['id','user_id','day_of_week','start_time','end_time','is_off','created_at','updated_at'],
                              'employee_evaluations'=>['id','user_id','evaluator_id','period_start','period_end','target_amount','score','notes','created_at','updated_at']] as $table=>$allowed) {
                        $rows = [];
                        foreach ((array) ($data[$table] ?? []) as $row) {
                            // Jadwal/evaluasi hanya untuk user yang masih ada di sistem ini.
                            if (!is_array($row) || !in_array($row['user_id'] ?? null, $userIds)) continue;
                            if (isset($row['evaluator_id']) && !in_array($row['evaluator_id'], $userIds)) $row['evaluator_id'] = null;
                            $rows[] = $row;
                        }
                        $insert($table, $rows, $allowed);
                    }
                    if (is_array($data['settings'] ?? null)) {
                        $settings = array_intersect_key($data['settings'], Setting::DEFAULTS);
                        // Jangan timpa info backup terakhir milik sistem ini.
                        unset($settings['last_backup_at'], $settings['last_backup_by']);
                        Setting::setValues($settings);
                    }
                } finally {
                    Schema::enableForeignKeyConstraints();
                }
            });
        } catch (\Throwable $e) {
            return back()->with('error','Restore gagal dan data lama tidak berubah. Detail: '.$e->getMessage());
        }
        ActivityLog::record('restore', 'Restore data dari file backup JSON (mengganti data utama).');
        return redirect()->route('settings.backup')->with('success','Restore selesai. Data utama sudah diganti dari file backup.');
    }
}
