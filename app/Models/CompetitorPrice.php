<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompetitorPrice extends Model
{
    protected $fillable = [
        'competitor_id',
        'item_id',
        'market_id',
        'price',
        'notes',
        'updated_by',
    ];

    protected $casts = [
        'price' => 'integer',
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

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
