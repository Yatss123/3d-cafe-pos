<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    protected $fillable = [
        'item_type', 'item_id', 'user_id', 'type', 'quantity', 'reason', 'reference',
    ];
    protected $casts = ['quantity' => 'decimal:3'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
