<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailySaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'daily_sale_id',
        'item_id',
        'quantity',
        'return_quantity',
    ];

    protected $casts = [
        'quantity' => 'float',
        'return_quantity' => 'float',
    ];

    public function dailySale()
    {
        return $this->belongsTo(DailySale::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
