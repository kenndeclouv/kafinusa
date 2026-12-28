<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompetitorPriceHistory extends Model
{
    protected $fillable = [
        'competitor_id',
        'item_id',
        'market_id',
        'recorded_date',
        'our_price_type',
        'our_price',
        'competitor_price',
        'recorded_by',
    ];

    protected $casts = [
        'recorded_date' => 'date',
        'our_price' => 'integer',
        'competitor_price' => 'integer',
    ];

    public function competitor()
    {
        return $this->belongsTo(Competitor::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function market()
    {
        return $this->belongsTo(Market::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
