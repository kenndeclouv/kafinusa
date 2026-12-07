<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use \App\Traits\BustsDashboardCache;

    protected $touches = ['order'];
    protected $fillable = [
        'order_id',
        'item_id',
        'quantity',
        'price',
        'price_type',
        'truck_batch_label',
    ];

    protected static function booted()
    {
        static::deleting(function (OrderItem $orderItem) {
            ShipmentPlanItem::where('order_item_id', $orderItem->id)->delete();
        });
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function shipmentPlanItems()
    {
        return $this->hasMany(ShipmentPlanItem::class);
    }
}
