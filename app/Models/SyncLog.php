<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SyncLog extends Model {
    protected $fillable=['user_id','order_uuid','status','attempts','error'];
    protected $casts=['attempts'=>'integer'];
    public function user(){ return $this->belongsTo(User::class); }
}
