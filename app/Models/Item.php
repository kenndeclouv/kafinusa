<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    /** @use HasFactory<\Database\Factories\ItemFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'item_category_id',
        'code',
        'name',
        'voice_aliases',
        'weight',
        'photo',
        'prices',
        'is_saleable',
    ];

    protected $casts = [
        'prices' => 'array',
        'is_saleable' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::created(function (Item $item) {
            if (!is_array($item->prices)) {
                return;
            }
            foreach ($item->prices as $type => $val) {
                ItemPriceHistory::create([
                    'item_id' => $item->id,
                    'price_type' => (string) $type,
                    'old_price' => null,
                    'new_price' => (int) $val,
                    'changed_by' => auth()->id(),
                ]);
            }
        });

        static::updated(function (Item $item) {
            if (!$item->wasChanged('prices')) {
                return;
            }

            $rawOld = $item->getOriginal('prices');
            $old = is_string($rawOld) ? (json_decode($rawOld, true) ?: []) : (is_array($rawOld) ? $rawOld : []);
            $new = is_array($item->prices) ? $item->prices : [];

            $allTypes = array_unique(array_merge(array_keys($old), array_keys($new)));
            foreach ($allTypes as $type) {
                $hadOld = array_key_exists($type, $old);
                $oldVal = $hadOld ? (int) $old[$type] : null;
                $newVal = array_key_exists($type, $new) ? (int) $new[$type] : 0;

                if ($oldVal === $newVal) {
                    continue;
                }

                ItemPriceHistory::create([
                    'item_id' => $item->id,
                    'price_type' => (string) $type,
                    'old_price' => $oldVal,
                    'new_price' => $newVal,
                    'changed_by' => auth()->id(),
                ]);
            }
        });
    }

    public function priceHistories()
    {
        return $this->hasMany(ItemPriceHistory::class)->latest();
    }

    public function category()
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeSaleable($query)
    {
        return $query->where('is_saleable', true);
    }

    public function scopeSearch($query, $term)
    {
        $term = "%{$term}%";
        return $query->where(function ($q) use ($term) {
            $q->where('code', 'like', $term)
              ->orWhere('name', 'like', $term)
              ->orWhereHas('category', function ($q2) use ($term) {
                  $q2->where('name', 'like', $term);
              });
        });
    }

    public function warehouseStocks()
    {
        return $this->hasMany(WarehouseStock::class);
    }

    public function stockMutations()
    {
        return $this->hasMany(StockMutation::class);
    }
}
