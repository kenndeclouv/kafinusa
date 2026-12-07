<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpnameConfirmation extends Model
{
    protected $fillable = [
        'warehouse_id',
        'item_category_id',
        'date',
        'confirmed_by_id',
        'confirmed_at',
    ];

    protected $casts = [
        'date' => 'date',
        'confirmed_at' => 'datetime',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function category()
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    public function confirmedBy()
    {
        return $this->belongsTo(User::class, 'confirmed_by_id');
    }
}
