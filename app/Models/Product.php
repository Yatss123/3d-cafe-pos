<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model {
    protected $fillable = ['category_id','name','sku','price','stock_qty','track_stock','is_available'];
    protected $casts = ['price'=>'decimal:2','stock_qty'=>'decimal:3','track_stock'=>'boolean','is_available'=>'boolean'];
    public function category(){ return $this->belongsTo(Category::class); }
    public function sizes(){ return $this->hasMany(ProductSize::class)->where('is_active',true)->orderBy('sort_order'); }
    public function modifiers(){ return $this->hasMany(ProductModifier::class)->where('is_active',true)->orderBy('sort_order'); }
}
