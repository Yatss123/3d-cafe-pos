<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PosOrder extends Model {
    protected $table='pos_orders';
    protected $fillable=['uuid','order_number','user_id','cash_register_id','subtotal','discount','total','payment_method','amount_tendered','change_due','status','note','ordered_at','synced_at'];
    protected $casts=['subtotal'=>'decimal:2','discount'=>'decimal:2','total'=>'decimal:2','amount_tendered'=>'decimal:2','change_due'=>'decimal:2','ordered_at'=>'datetime','synced_at'=>'datetime'];
    public function items(){return $this->hasMany(PosOrderItem::class,'order_id');}

    public function user(){return $this->belongsTo(User::class);}

    public function cashRegister(){return $this->belongsTo(CashRegister::class,'cash_register_id');}

    /** Per-day sequential order number: YYMMDD-NNN */
    public static function nextOrderNumber(?string $date = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $prefix = $d->format('ymd');
        $last = static::where('order_number', 'like', $prefix . '-%')
            ->orderByDesc('id')
            ->value('order_number');
        $seq = $last ? (int) explode('-', $last)[1] + 1 : 1;
        return $prefix . '-' . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}

