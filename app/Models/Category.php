<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
class Category extends Model {
    protected $fillable = ['name','slug','description','is_active'];
    protected $casts = ['is_active'=>'boolean'];
    protected static function booted(): void {
        static::saving(function (Category $c) {
            if (!$c->slug) $c->slug = Str::slug($c->name);
        });
    }
    public function products(): HasMany { return $this->hasMany(Product::class); }
    public function scopeActive($q) { return $q->where('is_active', true); }
}
