<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\EyeExamination;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
/** Rekam medis khusus Admin (petugas RO); kasir hanya boleh memakai resep
 *  terakhir saat membuat transaksi lewat latestPrescription(). */
class EyeExaminationController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->query('q'));
        $examinations = EyeExamination::with(['customer','examiner'])
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->whereHas('customer', fn ($c) => $c->where('name','like',"%$q%")->orWhere('phone','like',"%$q%"))
                ->orWhere('complaint','like',"%$q%")))
            ->when($request->query('customer_id'), fn ($query, $id) => $query->where('customer_id', $id))
            ->latest('examined_at')->latest('id')->paginate(12)->withQueryString();
        return view('eye-examinations.index', compact('examinations','q'));
    }
    public function create(Request $request) {
        return view('eye-examinations.form', [
            'examination' => new EyeExamination([
                'customer_id' => $request->query('customer_id'),
                'user_id' => $request->user()?->id,
                'examined_at' => now()->toDateString(),
            ]),
            'customers' => Customer::orderBy('name')->get(),
            'examiners' => User::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
    public function store(Request $request) {
        $data = $this->validated($request);
        $examination = EyeExamination::create($data);
        ActivityLog::record('rekam_medis', 'Menambah rekam medis '.$examination->customer?->name
            .' ('.tgl_id($examination->examined_at).'): '.rx_summary($examination).'.');
        return redirect()->route('eye-examinations.show', $examination)
            ->with('success', 'Rekam medis berhasil ditambahkan.');
    }
    public function show(EyeExamination $eyeExamination) {
        $eyeExamination->load(['customer','examiner']);
        $history = EyeExamination::where('customer_id', $eyeExamination->customer_id)
            ->whereKeyNot($eyeExamination->id)->latest('examined_at')->take(5)->get();
        return view('eye-examinations.show', ['examination' => $eyeExamination, 'history' => $history]);
    }
    public function edit(EyeExamination $eyeExamination) {
        return view('eye-examinations.form', [
            'examination' => $eyeExamination,
            'customers' => Customer::orderBy('name')->get(),
            'examiners' => User::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
    public function update(Request $request, EyeExamination $eyeExamination) {
        $eyeExamination->update($this->validated($request));
        ActivityLog::record('rekam_medis', 'Memperbarui rekam medis '.$eyeExamination->customer?->name
            .' ('.tgl_id($eyeExamination->examined_at).').');
        return redirect()->route('eye-examinations.show', $eyeExamination)
            ->with('success', 'Rekam medis berhasil diperbarui.');
    }
    public function destroy(EyeExamination $eyeExamination) {
        $label = $eyeExamination->customer?->name.' ('.tgl_id($eyeExamination->examined_at).')';
        $eyeExamination->delete();
        ActivityLog::record('rekam_medis', 'Menghapus rekam medis '.$label.'.');
        return redirect()->route('eye-examinations.index')->with('success', 'Rekam medis dihapus.');
    }

    /**
     * Resep terakhir pelanggan (rekam medis atau transaksi, yang paling baru)
     * untuk mengisi form transaksi. Kasir boleh memakai, tidak mengedit.
     */
    public function latestPrescription(Customer $customer) {
        $exam = $customer->eyeExaminations()->get()->first(fn ($e) => $e->has_prescription);
        $trx = $customer->transactions()->where('status','!=','batal')
            ->latest('transaction_date')->latest('id')->get()
            ->first(fn ($t) => collect(['od_sph','od_cyl','os_sph','os_cyl','pd'])
                ->contains(fn ($f) => $t->{$f} !== null));
        $pick = null; $source = null; $date = null;
        if ($exam && (!$trx || $exam->examined_at->gte($trx->transaction_date))) {
            [$pick, $source, $date] = [$exam, 'Rekam Medis', $exam->examined_at];
        } elseif ($trx) {
            [$pick, $source, $date] = [$trx, 'Transaksi '.$trx->code, $trx->transaction_date];
        }
        if (!$pick) {
            return response()->json(['message' => 'Belum ada resep terakhir untuk pelanggan ini.'], 404);
        }
        $fields = ['od_sph','od_cyl','od_axis','od_add','os_sph','os_cyl','os_axis','os_add','pd'];
        return response()->json([
            'source' => $source,
            'date' => $date?->toDateString(),
            'date_label' => tgl_id($date),
            'summary' => rx_summary($pick),
            'prescription' => collect($fields)->mapWithKeys(
                fn ($f) => [$f => $pick->{$f} === null ? null : (float) $pick->{$f}])->all(),
        ]);
    }

    private function validated(Request $request): array {
        $rx = 'nullable|numeric|between:-30,30';
        return $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'user_id' => 'nullable|exists:users,id',
            'examined_at' => 'required|date|before_or_equal:today',
            'complaint' => 'nullable|string|max:2000',
            'visus_od' => 'nullable|string|max:30',
            'visus_os' => 'nullable|string|max:30',
            'od_sph'=>$rx,'od_cyl'=>$rx,'od_axis'=>'nullable|integer|between:0,180','od_add'=>$rx,
            'os_sph'=>$rx,'os_cyl'=>$rx,'os_axis'=>'nullable|integer|between:0,180','os_add'=>$rx,
            'pd' => 'nullable|numeric|between:30,90',
            'notes' => 'nullable|string|max:2000',
            'recommendation' => 'nullable|string|max:2000',
            'next_control_date' => 'nullable|date|after_or_equal:examined_at',
        ], [
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'examined_at.required' => 'Tanggal pemeriksaan wajib diisi.',
            'examined_at.before_or_equal' => 'Tanggal pemeriksaan tidak boleh melebihi hari ini.',
            'next_control_date.after_or_equal' => 'Tanggal kontrol berikutnya tidak boleh sebelum tanggal pemeriksaan.',
            'od_axis.between' => 'AXIS OD harus antara 0 sampai 180.',
            'os_axis.between' => 'AXIS OS harus antara 0 sampai 180.',
            'pd.between' => 'PD harus antara 30 sampai 90 mm.',
        ]);
    }
}
