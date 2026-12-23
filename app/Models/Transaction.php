<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Transaction extends Model {
    use HasFactory;
    public const STATUSES = ['diterima'=>'Diterima','diproses'=>'Diproses','selesai'=>'Selesai','diambil'=>'Diambil','batal'=>'Batal'];
    public const PAYMENT_METHODS = ['tunai'=>'Tunai','transfer'=>'Transfer','qris'=>'QRIS','kartu'=>'Kartu Debit/Kredit','lainnya'=>'Lainnya'];
    protected $fillable = ['code','customer_id','user_id','transaction_date','pickup_date','status','payment_status',
        'subtotal','discount','total','paid_amount','remaining','payment_method',
        'od_sph','od_cyl','od_axis','od_add','os_sph','os_cyl','os_axis','os_add','pd','notes','stock_restored'];
    protected $casts = ['transaction_date'=>'date','pickup_date'=>'date',
        'subtotal'=>'decimal:2','discount'=>'decimal:2','total'=>'decimal:2','paid_amount'=>'decimal:2','remaining'=>'decimal:2',
        'od_sph'=>'decimal:2','od_cyl'=>'decimal:2','od_add'=>'decimal:2','os_sph'=>'decimal:2','os_cyl'=>'decimal:2','os_add'=>'decimal:2','pd'=>'decimal:2',
        'stock_restored'=>'boolean'];
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(TransactionItem::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class)->latest('paid_at'); }
    public function refreshPaymentStatus(): void {
        $paid = (float) $this->paid_amount; $total = (float) $this->total;
        $this->remaining = max($total - $paid, 0);
        $this->payment_status = $paid <= 0 ? 'belum_bayar' : ($paid >= $total ? 'lunas' : 'sebagian');
    }
    /** Kembalikan stok item ke produk, hanya sekali. */
    public function restoreStock(): void {
        if ($this->stock_restored) return;
        foreach ($this->items()->whereNotNull('product_id')->get() as $item) {
            Product::whereKey($item->product_id)->increment('stock', $item->qty);
        }
        $this->stock_restored = true;
    }
}
