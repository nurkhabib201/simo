<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Jadwal kerja karyawan per hari: day_of_week 1=Senin .. 7=Minggu. */
class WorkSchedule extends Model {
    use HasFactory;
    public const DAYS = [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'];
    protected $fillable = ['user_id','day_of_week','start_time','end_time','is_off'];
    protected $casts = ['day_of_week'=>'integer','is_off'=>'boolean'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function getDayLabelAttribute(): string { return self::DAYS[$this->day_of_week] ?? '-'; }
    public function getTimeLabelAttribute(): string {
        if ($this->is_off) return 'Libur';
        $fmt = fn ($t) => $t ? substr((string) $t, 0, 5) : '-';
        return $fmt($this->start_time).'–'.$fmt($this->end_time);
    }
}
