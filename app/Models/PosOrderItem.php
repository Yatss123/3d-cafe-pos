<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PosOrderItem extends Model {
    protected $fillable=['order_id','product_id','product_name','quantity','unit_price','line_total','customization','printed_at'];
    protected $casts=['quantity'=>'decimal:3','unit_price'=>'decimal:2','line_total'=>'decimal:2','customization'=>'array','printed_at'=>'datetime'];
    public function order(){ return $this->belongsTo(PosOrder::class,'order_id'); }
}

