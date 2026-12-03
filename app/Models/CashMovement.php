<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CashMovement extends Model
{
    protected $fillable = [
        'uuid', 'cash_register_id', 'user_id', 'type', 'amount',
        'reason', 'reference', 'provided_by', 'category', 'remarks',
        'previous_balance', 'updated_balance', 'correction_of_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'previous_balance' => 'decimal:2',
        'updated_balance' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::creating(function ($m) {
            if (empty($m->uuid)) $m->uuid = (string) Str::uuid();
        });
    }

    public function register()
    {
        return $this->belongsTo(CashRegister::class, 'cash_register_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function correctionOf()
    {
        return $this->belongsTo(self::class, 'correction_of_id');
    }

    public function corrections()
    {
        return $this->hasMany(self::class, 'correction_of_id');
    }

    public function getIsInflowAttribute()
    {
        return in_array($this->type, ['opening', 'cash_sale', 'addition']);
    }
}
