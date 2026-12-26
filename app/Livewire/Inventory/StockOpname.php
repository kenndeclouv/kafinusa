<?php

namespace App\Livewire\Inventory;

use App\Models\Warehouse;
use App\Models\ItemCategory;
use App\Models\Item;
use App\Models\StockOpname as StockOpnameModel;
use App\Models\WarehouseStock;
use App\Models\StockMutation;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Flux;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

#[Layout('layouts.app')]
class StockOpname extends Component
{
    public $warehouse_id;
    public $item_category_id;
    public $month;
    public $year;

    public $warehouses = [];
    public $categories = [];
    public $months = [];
    public $years = [];
    
    // Store input values here
    public $actualStocks = [];
    public $notes = [];

    public function mount()
    {
        \Illuminate\Support\Facades\Gate::authorize('stock_mutations:read');
        $this->warehouses = Warehouse::pluck('name', 'id')->toArray();
        $this->categories = ItemCategory::orderBy('name')->pluck('name', 'id')->toArray();
        
        for ($m = 1; $m <= 12; $m++) {
            $this->months[$m] = \Carbon\Carbon::create()->month($m)->translatedFormat('F');
        }
        
        for ($y = now()->year - 2; $y <= now()->year; $y++) {
            $this->years[$y] = (string) $y;
        }
        
        $this->warehouse_id = array_key_first($this->warehouses);
        $this->item_category_id = array_key_first($this->categories);
        $this->month = now()->month;
        $this->year = now()->year;
        
        $this->loadOpnames();
    }

    public function updated($property)
    {
        if (in_array($property, ['warehouse_id', 'item_category_id', 'month', 'year'])) {
            $this->loadOpnames();
        }
    }

    public function getItemsProperty()
    {
        if (!$this->item_category_id) return collect();
        return Item::where('item_category_id', $this->item_category_id)->orderBy('name')->get();
    }

    public function loadOpnames()
    {
        $this->actualStocks = [];
        $this->notes = [];

        if (!$this->warehouse_id || !$this->item_category_id) return;

        $items = $this->items;
        $opnames = StockOpnameModel::where('warehouse_id', $this->warehouse_id)
            ->where('month', $this->month)
            ->where('year', $this->year)
            ->whereIn('item_id', $items->pluck('id'))
            ->get()
            ->keyBy('item_id');

        foreach ($items as $item) {
            if ($opnames->has($item->id)) {
                $weight = ($item->weight > 0) ? (float) $item->weight : 1;
                $this->actualStocks[$item->id] = $opnames[$item->id]->actual_stock / $weight; // convert back to raw units for input
                $this->notes[$item->id] = $opnames[$item->id]->notes;
            } else {
                $this->actualStocks[$item->id] = ''; // empty means not opnamed yet
                $this->notes[$item->id] = '';
            }
        }
    }

    public function getSystemStock($itemId)
    {
        // For display only (if they want to see what system expects)
        // If they view current month, just show real WarehouseStock
        if ($this->month == now()->month && $this->year == now()->year) {
            $stock = WarehouseStock::where('warehouse_id', $this->warehouse_id)
                ->where('item_id', $itemId)
                ->value('current_stock') ?? 0;
            return $stock;
        }
        
        // Otherwise try to find existing opname system_stock
        $op = StockOpnameModel::where('warehouse_id', $this->warehouse_id)
            ->where('item_id', $itemId)
            ->where('month', $this->month)
            ->where('year', $this->year)
            ->first();
            
        $item = $this->items->firstWhere('id', $itemId);
        $weight = ($item && $item->weight > 0) ? (float) $item->weight : 1;

        return $op ? ($op->system_stock / $weight) : 0;
    }

    public function save()
    {
        $this->authorize('stock_mutations:create');

        $isCurrentMonth = ($this->month == now()->month && $this->year == now()->year);
        $opnameDate = Carbon::create($this->year, $this->month, 1)->format('Y-m-d');

        try {
            DB::transaction(function () use ($isCurrentMonth, $opnameDate) {
                foreach ($this->items as $item) {
                    if (!isset($this->actualStocks[$item->id]) || $this->actualStocks[$item->id] === '') {
                        continue;
                    }

                    $weight = ($item->weight > 0) ? (float) $item->weight : 1;
                    $rawActual = (float) $this->actualStocks[$item->id];
                    $actual = $rawActual * $weight;
                    
                    $existingOpname = StockOpnameModel::where([
                        'warehouse_id' => $this->warehouse_id,
                        'item_id' => $item->id,
                        'month' => $this->month,
                        'year' => $this->year,
                    ])->lockForUpdate()->first();

                    $oldActual = $existingOpname ? (float) $existingOpname->actual_stock : 0;
                    $delta = $actual - $oldActual;

                    // If no existing opname, we use current system stock to find the initial diff
                    $sys = $existingOpname ? (float) $existingOpname->system_stock : ($this->getSystemStock($item->id) * $weight);

                    $opname = StockOpnameModel::updateOrCreate(
                        [
                            'warehouse_id' => $this->warehouse_id,
                            'item_id' => $item->id,
                            'month' => $this->month,
                            'year' => $this->year,
                        ],
                        [
                            'date' => $opnameDate,
                            'system_stock' => $sys,
                            'actual_stock' => $actual,
                            'difference' => $actual - $sys,
                            'notes' => $this->notes[$item->id] ?? null,
                            'recorded_by_id' => auth()->id(),
                        ]
                    );

                    // Only adjust realtime stock if opname is for CURRENT month and there is a change
                    if ($isCurrentMonth && ($delta != 0 || !$existingOpname)) {
                        $stock = WarehouseStock::firstOrCreate(
                            [
                                'warehouse_id' => $this->warehouse_id,
                                'item_id' => $item->id,
                            ],
                            [
                                'current_stock' => 0,
                                'physical_stock' => 0,
                            ]
                        );
                        $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                        
                        // Adjust WarehouseStock by the DELTA (change in actual stock)
                        if ($existingOpname) {
                            $deltaPieces = $delta / $weight;
                            $stock->current_stock += $deltaPieces;
                            $stock->physical_stock += $deltaPieces;
                            $stock->save();
                        } else {
                            // First time creating opname for this month, set to actual stock in piece units
                            $stock->update([
                                'current_stock' => $rawActual,
                                'physical_stock' => $rawActual,
                            ]);
                        }

                        // Update or Create the ONE adjustment mutation for this opname
                        $mutation = StockMutation::firstOrNew([
                            'reference_type' => \App\Models\StockOpname::class,
                            'reference_id' => $opname->id,
                            'item_id' => $item->id,
                            'warehouse_id' => $this->warehouse_id,
                        ]);

                        $diffPieces = abs($opname->difference) / $weight;
                        if ($diffPieces > 0) {
                            $mutation->type = $opname->difference > 0 ? 'in' : 'out';
                            $mutation->quantity = $diffPieces;
                            $mutation->mutation_date = $opnameDate;
                            $mutation->transaction_category = 'Penyesuaian Opname';
                            $mutation->notes = 'Stok Awal (Opname): ' . ($this->notes[$item->id] ?? '-');
                            
                            if (!$mutation->exists) {
                                $mutation->user_id = auth()->id();
                                $mutation->created_at = Carbon::create($this->year, $this->month, 1)->startOfDay();
                            }
                            $mutation->save();
                        } elseif ($mutation->exists) {
                            $mutation->delete();
                        }
                    }
                }
            });

            Flux::toast(
                heading: 'Tersimpan',
                text: 'Stock Opname berhasil disimpan.',
                variant: 'success'
            );
            
            $this->loadOpnames();
        } catch (\Throwable $e) {
            \Log::error('Gagal menyimpan stock opname: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            Flux::toast(
                heading: 'Gagal Menyimpan Opname',
                text: 'Terjadi kesalahan sistem: ' . $e->getMessage(),
                variant: 'danger'
            );
        }
    }

    public function render()
    {
        return view('livewire.inventory.stock-opname');
    }
}
