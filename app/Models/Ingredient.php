<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    protected $fillable = [
        'name', 'unit', 'stock_qty', 'low_stock_threshold', 'is_active',
    ];
    protected $casts = [
        'stock_qty' => 'decimal:3',
        'low_stock_threshold' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function recipes()
    {
        return $this->hasMany(Recipe::class);
    }
}
