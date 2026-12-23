<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\EmployeeEvaluation;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
/** Manajemen karyawan khusus Admin: jabatan, jadwal kerja, evaluasi &
 *  kinerja (transaksi dilayani + omzet diterima) per periode. */
class EmployeeController extends Controller {
    public function index(Request $request) {
        [$from, $to] = $this->period($request);
        $employees = User::with('workSchedules')
            ->orderByRaw("CASE WHEN role='admin' THEN 0 ELSE 1 END")->orderBy('name')->get()
            ->map(fn ($u) => (object) ['user' => $u, 'performance' => $this->performance($u, $from, $to)]);
        return view('settings.employees.index', compact('employees','from','to'));
    }
    public function show(Request $request, User $user) {
        [$from, $to] = $this->period($request);
        $user->load(['workSchedules','employeeEvaluations.evaluator']);
        $schedules = collect(WorkSchedule::DAYS)->mapWithKeys(fn ($label, $day) => [
            $day => $user->workSchedules->firstWhere('day_of_week', $day),
        ]);
        $evaluations = $user->employeeEvaluations->map(fn ($e) => (object) [
            'evaluation' => $e,
            'performance' => $this->performance($user, $e->period_start->toDateString(), $e->period_end->toDateString()),
        ]);
        return view('settings.employees.show', [
            'employee' => $user, 'schedules' => $schedules, 'evaluations' => $evaluations,
            'performance' => $this->performance($user, $from, $to), 'from' => $from, 'to' => $to,
        ]);
    }
    public function updatePosition(Request $request, User $user) {
        $data = $request->validate(['position' => 'nullable|string|max:100'],
            ['position.max' => 'Jabatan maksimal 100 karakter.']);
        $user->update(['position' => trim((string) ($data['position'] ?? '')) ?: null]);
        ActivityLog::record('karyawan', 'Mengubah jabatan '.$user->name.' menjadi '.($user->position ?: '-').'.');
        return back()->with('success', 'Jabatan '.$user->name.' diperbarui.');
    }
    /** Simpan jadwal 7 hari sekaligus (form per hari: libur / jam mulai-selesai). */
    public function updateSchedules(Request $request, User $user) {
        $data = $request->validate([
            'schedules' => 'required|array',
            'schedules.*.is_off' => 'nullable|boolean',
            'schedules.*.start_time' => 'nullable|date_format:H:i',
            'schedules.*.end_time' => 'nullable|date_format:H:i',
        ], [
            'schedules.*.start_time.date_format' => 'Jam mulai harus format HH:MM.',
            'schedules.*.end_time.date_format' => 'Jam selesai harus format HH:MM.',
        ]);
        foreach (WorkSchedule::DAYS as $day => $label) {
            $row = $data['schedules'][$day] ?? [];
            $isOff = !empty($row['is_off']);
            if (!$isOff && !empty($row['start_time']) && !empty($row['end_time'])
                && $row['end_time'] <= $row['start_time']) {
                return back()->withInput()->withErrors([
                    "schedules.$day.end_time" => "Jam selesai hari $label harus setelah jam mulai.",
                ]);
            }
            WorkSchedule::updateOrCreate(
                ['user_id' => $user->id, 'day_of_week' => $day],
                ['is_off' => $isOff,
                 'start_time' => $isOff ? null : ($row['start_time'] ?? null),
                 'end_time' => $isOff ? null : ($row['end_time'] ?? null)]);
        }
        ActivityLog::record('karyawan', 'Memperbarui jadwal kerja '.$user->name.'.');
        return back()->with('success', 'Jadwal kerja '.$user->name.' disimpan.');
    }
    public function storeEvaluation(Request $request, User $user) {
        $data = $request->validate([
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'target_amount' => 'nullable|numeric|min:0',
            'score' => 'nullable|numeric|between:0,100',
            'notes' => 'nullable|string|max:2000',
        ], [
            'period_start.required' => 'Awal periode wajib diisi.',
            'period_end.after_or_equal' => 'Akhir periode tidak boleh sebelum awal periode.',
            'score.between' => 'Skor harus antara 0 sampai 100.',
        ]);
        $evaluation = $user->employeeEvaluations()->create(array_merge($data, [
            'target_amount' => $data['target_amount'] ?? 0,
            'evaluator_id' => $request->user()?->id,
        ]));
        ActivityLog::record('karyawan', 'Menambah evaluasi '.$user->name.' periode '
            .tgl_id($evaluation->period_start).' — '.tgl_id($evaluation->period_end)
            .($evaluation->score !== null ? ' skor '.$evaluation->score : '').'.');
        return back()->with('success', 'Evaluasi '.$user->name.' ditambahkan.');
    }
    public function destroyEvaluation(User $user, EmployeeEvaluation $evaluation) {
        abort_unless($evaluation->user_id === $user->id, 404);
        $evaluation->delete();
        ActivityLog::record('karyawan', 'Menghapus evaluasi '.$user->name.' periode '
            .tgl_id($evaluation->period_start).' — '.tgl_id($evaluation->period_end).'.');
        return back()->with('success', 'Evaluasi dihapus.');
    }

    /** Kinerja: transaksi dilayani (dibuat user) + omzet diterima (pembayaran dicatat user). */
    private function performance(User $user, string $from, string $to): array {
        $trx = Transaction::where('user_id', $user->id)->where('status','!=','batal')
            ->whereDate('transaction_date','>=',$from)->whereDate('transaction_date','<=',$to);
        $received = (float) Payment::join('transactions','transactions.id','=','payments.transaction_id')
            ->where('payments.user_id', $user->id)->where('transactions.status','!=','batal')
            ->whereDate('payments.paid_at','>=',$from)->whereDate('payments.paid_at','<=',$to)
            ->sum('payments.amount');
        return [
            'transactions_count' => (clone $trx)->count(),
            'sales_total' => (float) (clone $trx)->sum('total'),
            'received_total' => $received,
        ];
    }
    private function period(Request $request): array {
        $from = $request->query('from') ?: Carbon::today()->startOfMonth()->toDateString();
        $to = $request->query('to') ?: Carbon::today()->toDateString();
        if ($from > $to) [$from, $to] = [$to, $from];
        return [$from, $to];
    }
}
