<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Product extends Model {
    use HasFactory;
    /** Kategori bawaan (slug => label); master kategori ada di tabel categories. */
    public const CATEGORIES = ['frame'=>'Frame','lensa'=>'Lensa','softlens'=>'Softlens','aksesori'=>'Aksesori'];
    /** Ambang alert stok menipis: stok aktif di bawah angka ini perlu diisi lagi. */
    public const LOW_STOCK_THRESHOLD = 5;
    protected $fillable = ['sku','name','brand','category','category_id','supplier_id','purchase_price','selling_price','stock','min_stock','unit','description','is_active'];
    protected $casts = ['purchase_price'=>'decimal:2','selling_price'=>'decimal:2','stock'=>'integer','min_stock'=>'integer','is_active'=>'boolean'];
    protected static function booted(): void {
        // Sinkronkan kolom string lama dari slug kategori master (kompatibilitas).
        static::saving(function (Product $p) {
            if ($p->category_id) {
                $slug = Category::whereKey($p->category_id)->value('slug');
                if ($slug) $p->category = $slug;
            }
            if (!$p->category) $p->category = 'aksesori';
        });
    }
    public function categoryMaster(): BelongsTo { return $this->belongsTo(Category::class, 'category_id'); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function items(): HasMany { return $this->hasMany(TransactionItem::class); }
    public function stockOpnames(): HasMany { return $this->hasMany(StockOpname::class)->latest('opname_date')->latest('id'); }
    public function scopeActive($q) { return $q->where('is_active', true); }
    /** Produk aktif dengan stok < 5: perlu alert isi stok. */
    public function scopeLowStockAlert($q) { return $q->active()->where('stock', '<', self::LOW_STOCK_THRESHOLD); }
    public function getIsLowStockAttribute(): bool { return $this->stock < self::LOW_STOCK_THRESHOLD; }
    public function getCategoryNameAttribute(): string {
        return $this->categoryMaster?->name ?? (self::CATEGORIES[$this->category] ?? ucfirst((string)$this->category));
    }
    public function getMarginAttribute(): float { return (float)$this->selling_price - (float)$this->purchase_price; }
}
