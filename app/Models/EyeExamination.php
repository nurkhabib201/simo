<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Rekam medis: satu kali pemeriksaan mata pelanggan oleh petugas RO. */
class EyeExamination extends Model {
    use HasFactory;
    protected $fillable = ['customer_id','user_id','examined_at','complaint','visus_od','visus_os',
        'od_sph','od_cyl','od_axis','od_add','os_sph','os_cyl','os_axis','os_add','pd',
        'notes','recommendation','next_control_date'];
    protected $casts = ['examined_at'=>'date','next_control_date'=>'date',
        'od_sph'=>'decimal:2','od_cyl'=>'decimal:2','od_add'=>'decimal:2',
        'os_sph'=>'decimal:2','os_cyl'=>'decimal:2','os_add'=>'decimal:2','pd'=>'decimal:2'];
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function examiner(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    /** Ada resep yang bisa dipakai ulang di transaksi? */
    public function getHasPrescriptionAttribute(): bool {
        return collect(['od_sph','od_cyl','os_sph','os_cyl','pd'])->contains(fn ($f) => $this->{$f} !== null);
    }
}
