<?php

namespace App\Livewire\Reports;

use Livewire\Component;
use App\Models\Warehouse;
use App\Models\ItemCategory;
use App\Models\Item;
use App\Models\WarehouseStock;
use App\Models\StockMutation;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use App\Traits\SortsReportCategories;

class StockCirculation extends Component
{
    use SortsReportCategories;

    #[Url]
    public $month;
    
    #[Url]
    public $year;
    
    #[Url]
    public $warehouse_id;
    
    #[Url]
    public $item_category_id;

    #[Url]
    public string $unit = 'kg'; // 'kg' | 'pcs'

    #[Url]
    public string $viewMode = 'matrix_in'; // 'matrix_in' | 'matrix_out' | 'matrix_book' | 'matrix_opname' | 'matrix_diff'

    public function mount()
    {
        abort_unless(
            auth()->user() && auth()->user()->can('reports:stock-circulation'),
            403
        );

        $this->month = $this->month ?: date('m');
        $this->year = $this->year ?: date('Y');
        
        $user = auth()->user();
        if ($this->warehouse_id === 'global') {
            abort_unless($user->can('stock_mutations:read-global'), 403, 'Anda tidak memiliki akses ke stok global semua gudang.');
        }

        if ($user->hasRole('checker') && !$user->hasRole('kepala_checker') && !$user->hasRole('superadmin')) {
            $this->warehouse_id = $user->warehouse_id;
        } else {
            if (!$this->warehouse_id) {
                if ($user->can('stock_mutations:read-global')) {
                    $this->warehouse_id = 'global';
                } else {
                    $warehouse = Warehouse::first();
                    $this->warehouse_id = $warehouse ? $warehouse->id : null;
                }
            }
        }

        if (!in_array($this->viewMode, ['matrix_in', 'matrix_out', 'matrix_book', 'matrix_opname', 'matrix_diff'], true)) {
            $this->viewMode = $this->viewMode === 'diff' ? 'matrix_diff' : 'matrix_in';
        }

        // Set default category if available (prefer TNE)
        if (!$this->item_category_id) {
            $this->item_category_id = ItemCategory::where('name', 'TNE')->value('id')
                ?? ItemCategory::orderBy('name')->value('id');
        }
    }

    public function updatedWarehouseId($value): void
    {
        $user = auth()->user();
        if ($value === 'global' && (!$user || !$user->can('stock_mutations:read-global'))) {
            $this->warehouse_id = $user?->warehouse_id;
            abort(403, 'Anda tidak memiliki akses ke stok global semua gudang.');
        }
    }

    #[Computed]
    public function warehouses()
    {
        $query = Warehouse::orderBy('name');
        
        $user = auth()->user();
        if ($user->hasRole('checker') && !$user->hasRole('kepala_checker') && !$user->hasRole('superadmin')) {
            $query->where('id', $user->warehouse_id);
        }

        $list = $query->pluck('name', 'id')->toArray();

        if ($user->can('stock_mutations:read-global')) {
            return ['global' => 'Semua Gudang (Global)'] + $list;
        }

        return $list;
    }

    #[Computed]
    public function categories()
    {
        return ItemCategory::orderBy('name')->pluck('name', 'id')->toArray();
    }

    #[Computed]
    public function months()
    {
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $val = str_pad($m, 2, '0', STR_PAD_LEFT);
            $months[$val] = Carbon::create()->month($m)->translatedFormat('F');
        }
        return $months;
    }

    #[Computed]
    public function years()
    {
        $years = [];
        $start = date('Y') - 2;
        $end = date('Y') + 1;
        for ($y = $start; $y <= $end; $y++) {
            $years[$y] = (string)$y;
        }
        return $years;
    }

    #[Computed]
    public function isProductionCategory()
    {
        if (!$this->item_category_id) return false;
        $category = ItemCategory::find($this->item_category_id);
        if (!$category) return false;
        
        $name = strtolower($category->name);
        return str_contains($name, 'tne') || str_contains($name, 'aren');
    }

    #[Computed]
    public function rawItems()
    {
        if (!$this->item_category_id) return collect();
        $category = ItemCategory::find($this->item_category_id);
        $catName = strtolower($category->name ?? '');

        $query = Item::with('category')->orderBy('name');
        if (str_contains($catName, 'tne')) {
            $query->whereHas('category', fn($q) => $q->where('name', 'LOS'));
        } elseif (str_contains($catName, 'aren')) {
            $query->where('item_category_id', $category->id)->where('name', 'like', '%LOS%');
        } else {
            $query->whereHas('category', fn($q) => $q->where('name', 'LOS'));
        }
        return $this->sortItems($query->get(), 'LOS');
    }

    #[Computed]
    public function resultItems()
    {
        if (!$this->item_category_id) return collect();
        $category = ItemCategory::find($this->item_category_id);
        $catName = strtolower($category->name ?? '');

        $query = Item::where('item_category_id', $this->item_category_id);
        if (str_contains($catName, 'aren')) {
            $query->where('name', 'not like', '%LOS%');
        }
        $items = $query->get();
        if ($category) {
            return $this->sortItems($items, $category->name);
        }
        return $items;
    }

    #[Computed]
    public function items()
    {
        // For non-production, return resultItems
        return $this->resultItems();
    }

    public function getItemMultiplier($item): float
    {
        if ($this->unit === 'pcs') {
            return 1.0;
        }

        // Satuan 'kg': konversi kuantitas item ke Kilogram berdasarkan berat item (dalam gram)
        $weightGrams = (float) ($item->weight ?? 1000);
        return $weightGrams > 0 ? ($weightGrams / 1000) : 1.0;
    }

    #[Computed]
    public function circulationData()
    {
        if (!$this->warehouse_id || !$this->item_category_id || !$this->month || !$this->year) {
            return null;
        }

        $startOfMonth = Carbon::create($this->year, $this->month, 1)->startOfDay();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        
        $items = $this->items();
        
        $itemIds = $items->pluck('id')->toArray();
        $itemsMapped = $items->keyBy('id');

        $isGlobal = ($this->warehouse_id === 'global');

        // 1. Ambil mutasi dalam bulan ini berdasarkan mutation_date (atau created_at jika mutation_date null)
        $allMutationsQuery = StockMutation::query();
        if (!$isGlobal) {
            $allMutationsQuery->where('warehouse_id', $this->warehouse_id);
        }
        $allMutations = $allMutationsQuery
            ->whereIn('item_id', $itemIds)
            ->where(function($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('mutation_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                  ->orWhere(function($sub) use ($startOfMonth, $endOfMonth) {
                      $sub->whereNull('mutation_date')
                          ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
                  });
            })
            ->get();

        // 2. Ambil saldo kumulatif sebelum tanggal 1 bulan ini (Saldo Awal)
        $balanceBeforeQuery = StockMutation::query();
        if (!$isGlobal) {
            $balanceBeforeQuery->where('warehouse_id', $this->warehouse_id);
        }
        $balanceBeforeMonth = $balanceBeforeQuery
            ->whereIn('item_id', $itemIds)
            ->where(function($q) use ($startOfMonth) {
                $q->where('mutation_date', '<', $startOfMonth->format('Y-m-d'))
                  ->orWhere(function($sub) use ($startOfMonth) {
                      $sub->whereNull('mutation_date')
                          ->where('created_at', '<', $startOfMonth);
                  });
            })
            ->selectRaw('item_id, SUM(CASE WHEN type = "in" THEN quantity ELSE -quantity END) as balance')
            ->groupBy('item_id')
            ->pluck('balance', 'item_id')
            ->toArray();

        // Cek juga fallback opname bulanan lama (yang belum punya tanggal harian)
        if ($isGlobal) {
            $opnamesMonth = \App\Models\StockOpname::whereNull('date')
                ->where('month', (int)$this->month)
                ->where('year', (int)$this->year)
                ->whereIn('item_id', $itemIds)
                ->selectRaw('item_id, SUM(actual_stock) as actual_stock')
                ->groupBy('item_id')
                ->get()
                ->keyBy('item_id');
        } else {
            $opnamesMonth = \App\Models\StockOpname::where('warehouse_id', $this->warehouse_id)
                ->whereNull('date')
                ->where('month', (int)$this->month)
                ->where('year', (int)$this->year)
                ->whereIn('item_id', $itemIds)
                ->get()
                ->keyBy('item_id');
        }

        $initialStocks = [];
        $runningBalances = [];

        foreach ($items as $item) {
            $mult = $this->getItemMultiplier($item);
            
            if ($opnamesMonth->has($item->id) && !isset($balanceBeforeMonth[$item->id])) {
                $initPcs = (float) $opnamesMonth[$item->id]->actual_stock;
            } else {
                $initPcs = (float) ($balanceBeforeMonth[$item->id] ?? 0);
            }

            $initialStocks[$item->id] = $initPcs * $mult;
            $runningBalances[$item->id] = $initialStocks[$item->id];
        }

        // Filter out Opname mutations from daily processing so they don't double count
        $mutations = $allMutations->filter(function($m) {
            return $m->reference_type !== \App\Models\StockOpname::class;
        });

        // 2b. Fetch daily StockOpname records for the month
        if ($isGlobal) {
            $dailyOpnamesMap = \App\Models\StockOpname::whereIn('item_id', $itemIds)
                ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->selectRaw('date, item_id, SUM(actual_stock) as actual_stock')
                ->groupBy('date', 'item_id')
                ->get()
                ->keyBy(fn($op) => Carbon::parse($op->date)->format('Y-m-d') . '_' . $op->item_id);
        } else {
            $dailyOpnamesMap = \App\Models\StockOpname::where('warehouse_id', $this->warehouse_id)
                ->whereIn('item_id', $itemIds)
                ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->get()
                ->keyBy(fn($op) => Carbon::parse($op->date)->format('Y-m-d') . '_' . $op->item_id);
        }

        // 3. Process daily data
        $dailyData = [];
        $daysInMonth = $startOfMonth->daysInMonth;

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $currentDate = $startOfMonth->copy()->addDays($d - 1)->format('Y-m-d');
            
            $dailyIn = [];
            $dailyOut = [];
            $dailyBal = [];
            $dailyActual = [];
            $dailyDiff = [];

            foreach ($items as $item) {
                $mult = $this->getItemMultiplier($item);

                $dayMuts = $mutations->filter(function($m) use ($item, $currentDate) {
                    $mDate = $m->mutation_date ? Carbon::parse($m->mutation_date)->format('Y-m-d') : $m->created_at->format('Y-m-d');
                    return $m->item_id === $item->id && $mDate === $currentDate;
                });
                
                if ($this->isProductionCategory) {
                    // Split logic for production
                    $inPembelian = $dayMuts->where('type', 'in')->where('transaction_category', '!=', 'Barang Jadi')->sum(fn($m) => $m->quantity * $mult);
                    $inHasilProduksi = $dayMuts->where('type', 'in')->where('transaction_category', 'Barang Jadi')->sum(fn($m) => $m->quantity * $mult);
                    $outPenjualan = $dayMuts->where('type', 'out')->where('transaction_category', '!=', 'Bahan Baku')->sum(fn($m) => $m->quantity * $mult);
                    $outPemakaian = $dayMuts->where('type', 'out')->where('transaction_category', 'Bahan Baku')->sum(fn($m) => $m->quantity * $mult);
                    
                    $in = $inPembelian + $inHasilProduksi;
                    $out = $outPenjualan + $outPemakaian;
                    
                    $dailyIn[$item->id] = [
                        'pembelian' => $inPembelian,
                        'hasil_produksi' => $inHasilProduksi
                    ];
                    $dailyOut[$item->id] = [
                        'penjualan' => $outPenjualan,
                        'pemakaian' => $outPemakaian
                    ];
                } else {
                    $in = $dayMuts->where('type', 'in')->sum(fn($m) => $m->quantity * $mult);
                    $out = $dayMuts->where('type', 'out')->sum(fn($m) => $m->quantity * $mult);
                    
                    $dailyIn[$item->id] = $in;
                    $dailyOut[$item->id] = $out;
                }
                
                // Update running balance
                $runningBalances[$item->id] += ($in - $out);
                
                if (!$this->isProductionCategory) {
                    $dailyIn[$item->id] = $in;
                    $dailyOut[$item->id] = $out;
                }
                
                $dailyBal[$item->id] = $runningBalances[$item->id];

                $opKey = $currentDate . '_' . $item->id;
                $actualVal = $dailyOpnamesMap->has($opKey)
                    ? (float) $dailyOpnamesMap[$opKey]->actual_stock * $mult
                    : null;
                $dailyActual[$item->id] = $actualVal;
                $dailyDiff[$item->id] = $actualVal !== null ? ($actualVal - $dailyBal[$item->id]) : null;
            }

            $dailyData[$d] = [
                'in' => $dailyIn,
                'out' => $dailyOut,
                'bal' => $dailyBal,
                'actual' => $dailyActual,
                'diff' => $dailyDiff,
            ];
        }

        return [
            'initial' => $initialStocks,
            'daily' => $dailyData,
        ];
    }

    public function render()
    {
        return view('livewire.reports.stock-circulation')
            ->title('Sirkulasi Stok Bulanan');
    }
}
