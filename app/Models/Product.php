<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Product extends Model {
    use HasFactory;
    public const CATEGORIES = ['frame'=>'Frame','lensa'=>'Lensa','softlens'=>'Softlens','aksesori'=>'Aksesori'];
    protected $fillable = ['sku','name','brand','category','purchase_price','selling_price','stock','min_stock','unit','description','is_active'];
    protected $casts = ['purchase_price'=>'decimal:2','selling_price'=>'decimal:2','stock'=>'integer','min_stock'=>'integer','is_active'=>'boolean'];
    public function items(): HasMany { return $this->hasMany(TransactionItem::class); }
    public function scopeActive($q) { return $q->where('is_active', true); }
    public function getIsLowStockAttribute(): bool { return $this->stock <= $this->min_stock; }
}
