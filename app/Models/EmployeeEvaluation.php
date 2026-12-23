<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Evaluasi kinerja karyawan per periode (target omzet diterima + skor). */
class EmployeeEvaluation extends Model {
    use HasFactory;
    protected $fillable = ['user_id','evaluator_id','period_start','period_end',
        'target_amount','score','notes'];
    protected $casts = ['period_start'=>'date','period_end'=>'date',
        'target_amount'=>'decimal:2','score'=>'decimal:2'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function evaluator(): BelongsTo { return $this->belongsTo(User::class, 'evaluator_id'); }
}
