<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Payment extends Model {
    protected $fillable = ['transaction_id','amount','payment_method','paid_at','notes'];
    protected $casts = ['amount'=>'decimal:2','paid_at'=>'date'];
    public function transaction(): BelongsTo { return $this->belongsTo(Transaction::class); }
}
