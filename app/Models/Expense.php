<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'user_id', 'description', 'category', 'amount', 'spent_at',
        'status', 'voided_by', 'voided_at', 'void_reason', 'payment_method',
    ];
    protected $casts = [
        'amount' => 'decimal:2',
        'spent_at' => 'date',
        'voided_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function voidedBy()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
