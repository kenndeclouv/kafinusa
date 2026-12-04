<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BustsDashboardCache;

class StockOpname extends Model
{
    use BustsDashboardCache;

    protected $fillable = [
        'warehouse_id',
        'item_id',
        'date',
        'month',
        'year',
        'system_stock',
        'actual_stock',
        'difference',
        'notes',
        'recorded_by_id',
    ];

    protected $casts = [
        'system_stock' => 'decimal:2',
        'actual_stock' => 'decimal:2',
        'difference' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::saving(function ($model) {
            if ($model->date) {
                $date = \Carbon\Carbon::parse($model->date);
                $model->attributes['date'] = $date->format('Y-m-d');
                $model->month = (int) $date->format('m');
                $model->year = (int) $date->format('Y');
            }
        });
    }

    public function getDateAttribute($value)
    {
        return $value ? \Carbon\Carbon::parse($value) : null;
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }
}
