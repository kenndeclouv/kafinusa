<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionLock extends Model
{
    protected $fillable = [
        'warehouse_id',
        'item_category_id',
        'date',
        'locked_at',
        'locked_by',
    ];

    protected $casts = [
        'date' => 'date',
        'locked_at' => 'datetime',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function category()
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    public function locker()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }
}
