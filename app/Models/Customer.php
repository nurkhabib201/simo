<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Customer extends Model {
    use HasFactory;
    protected $fillable = ['name','phone','email','address','birth_date','notes'];
    protected $casts = ['birth_date' => 'date'];
    public function transactions(): HasMany { return $this->hasMany(Transaction::class); }
}
