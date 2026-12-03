<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProductSize extends Model {
    protected $fillable=['product_id','name','label','price','sort_order','is_active'];
    protected $casts=['price'=>'decimal:2','is_active'=>'boolean'];
    public function product(){ return $this->belongsTo(Product::class); }
}
