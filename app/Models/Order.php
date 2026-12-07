<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use \App\Traits\BustsDashboardCache;

    protected $touches = ['orderBook'];
    protected $fillable = [
        'order_book_id',
        'customer_id',
        'status',
        'price_type',
        'total_calculated_weight',
    ];

    protected static function booted()
    {
        static::deleting(function (Order $order) {
            $orderItemIds = $order->orderItems()->pluck('id');
            if ($orderItemIds->isNotEmpty()) {
                ShipmentPlanItem::whereIn('order_item_id', $orderItemIds)->delete();
                $order->orderItems()->delete();
            }
        });
    }

    public function orderBook()
    {
        return $this->belongsTo(OrderBook::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
