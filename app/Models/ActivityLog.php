<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
class ActivityLog extends Model {
    public const TYPES = [
        'login'=>'Login','logout'=>'Logout',
        'kategori'=>'Kategori','supplier'=>'Supplier','produk'=>'Produk','pelanggan'=>'Pelanggan',
        'transaksi'=>'Transaksi','pembayaran'=>'Pembayaran',
        'refund_item'=>'Refund Item','refund_nota'=>'Refund/Batal Nota',
        'stok_opname'=>'Stok Opname','pengaturan'=>'Pengaturan',
        'backup'=>'Backup','restore'=>'Restore',
        'rekam_medis'=>'Rekam Medis','karyawan'=>'Karyawan','user'=>'User',
    ];
    protected $fillable = ['user_id','type','description'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function getTypeLabelAttribute(): string { return self::TYPES[$this->type] ?? ucfirst(str_replace('_',' ',$this->type)); }

    /** Catat aktivitas; tidak pernah menggagalkan aksi utama. */
    public static function record(string $type, string $description, ?int $userId = null): void {
        try {
            if (!Schema::hasTable('activity_logs')) return;
            static::create([
                'user_id' => $userId ?? Auth::id(),
                'type' => $type,
                'description' => $description,
            ]);
        } catch (\Throwable) { /* log tidak boleh memblokir proses */ }
    }
}
