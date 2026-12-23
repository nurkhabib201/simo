<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class StockOpname extends Model {
    public const REASONS = [
        'opname_rutin'=>'Opname rutin','barang_masuk'=>'Barang masuk','rusak'=>'Rusak',
        'hilang'=>'Hilang','koreksi'=>'Koreksi','stok_awal'=>'Stok awal produk baru',
    ];
    protected $fillable = ['product_id','system_stock','physical_stock','difference','reason','notes','user_id','opname_date'];
    protected $casts = ['system_stock'=>'integer','physical_stock'=>'integer','difference'=>'integer','opname_date'=>'date'];
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function getReasonLabelAttribute(): string { return self::REASONS[$this->reason] ?? ucfirst(str_replace('_',' ',$this->reason)); }
}
