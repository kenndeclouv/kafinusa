<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionRawMaterial extends Model
{
    protected $fillable = [
        'production_id',
        'raw_item_id',
        'raw_quantity',
    ];

    protected $casts = [
        'raw_quantity' => 'float',
    ];

    public function production()
    {
        return $this->belongsTo(Production::class);
    }

    public function rawItem()
    {
        return $this->belongsTo(Item::class, 'raw_item_id');
    }
}
