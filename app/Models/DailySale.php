<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DailySale extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'item_category_id',
        'market_id',
        'date',
        'user_id',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function category()
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    public function market()
    {
        return $this->belongsTo(Market::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(DailySaleItem::class);
    }

    public function stockMutations()
    {
        return $this->morphMany(StockMutation::class, 'reference');
    }

    /**
     * Membalik semua mutasi stok terkait penjualan harian ini.
     * Harus dipanggil di dalam DB::transaction().
     */
    public function reverseMutations(): void
    {
        $mutations = $this->stockMutations()->lockForUpdate()->get();

        foreach ($mutations as $mutation) {
            $stock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $mutation->warehouse_id, 'item_id' => $mutation->item_id],
                ['current_stock' => 0, 'physical_stock' => 0]
            );
            $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();

            if ($mutation->type === 'out') {
                $stock->current_stock += $mutation->quantity;
                $stock->physical_stock += $mutation->quantity;
            } else {
                $stock->current_stock -= $mutation->quantity;
                $stock->physical_stock -= $mutation->quantity;
            }

            $stock->save();
            $mutation->delete();
        }
    }

    /**
     * Memproses mutasi stok OUT (Penjualan Harian) & IN (Retur Pasar) untuk penjualan harian ini.
     * Harus dipanggil setelah DailySale & DailySaleItem disimpan.
     */
    public function processMutations(): void
    {
        DB::transaction(function () {
            $marketName = $this->market?->name ?? 'Pasar';
            $saleItems = $this->items()->with('item')->get();

            foreach ($saleItems as $saleItem) {
                $qty = (float) $saleItem->quantity;
                $retQty = (float) ($saleItem->return_quantity ?? 0);
                if ($qty <= 0 && $retQty <= 0) {
                    continue;
                }

                $stock = WarehouseStock::firstOrCreate(
                    ['warehouse_id' => $this->warehouse_id, 'item_id' => $saleItem->item_id],
                    ['current_stock' => 0, 'physical_stock' => 0]
                );
                $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();

                if ($qty > 0) {
                    $stock->current_stock -= $qty;
                    $stock->physical_stock -= $qty;

                    StockMutation::create([
                        'warehouse_id' => $this->warehouse_id,
                        'item_id' => $saleItem->item_id,
                        'type' => 'out',
                        'quantity' => $qty,
                        'reference_type' => self::class,
                        'reference_id' => $this->id,
                        'user_id' => $this->user_id,
                        'mutation_date' => $this->date,
                        'sender_name' => "Pasar: {$marketName}",
                        'transaction_category' => 'Penjualan Harian',
                        'notes' => "Penjualan Harian Pasar {$marketName}" . ($this->notes ? ": {$this->notes}" : ''),
                    ]);
                }

                if ($retQty > 0) {
                    $stock->current_stock += $retQty;
                    $stock->physical_stock += $retQty;

                    StockMutation::create([
                        'warehouse_id' => $this->warehouse_id,
                        'item_id' => $saleItem->item_id,
                        'type' => 'in',
                        'quantity' => $retQty,
                        'reference_type' => self::class,
                        'reference_id' => $this->id,
                        'user_id' => $this->user_id,
                        'mutation_date' => $this->date,
                        'sender_name' => "Retur Pasar: {$marketName}",
                        'transaction_category' => 'Retur Pasar',
                        'notes' => "Retur dari Pasar {$marketName}" . ($this->notes ? ": {$this->notes}" : ''),
                    ]);
                }

                $stock->save();
            }
        });
    }
}
