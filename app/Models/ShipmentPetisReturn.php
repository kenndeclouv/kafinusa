<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShipmentPetisReturn extends Model
{
    protected $fillable = [
        'shipment_plan_id',
        'batch_number',
        'item_id',
        'quantity',
        'return_date',
        'user_id',
    ];

    protected $casts = [
        'return_date' => 'date',
    ];

    public function shipmentPlan()
    {
        return $this->belongsTo(ShipmentPlan::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
