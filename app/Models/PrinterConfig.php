<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PrinterConfig extends Model {
    protected $fillable=['user_id','name','device_id','driver','paper_width_mm','paper_height_mm','bridge_url','is_default'];
    protected $casts=['is_default'=>'boolean','paper_width_mm'=>'integer','paper_height_mm'=>'integer'];
    public function user(){ return $this->belongsTo(User::class); }
}
