<?php

namespace App\Livewire\StockMutations;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\StockMutation;
use App\Models\StockOpname;
use App\Models\Warehouse;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use App\Traits\SortsReportCategories;

#[Layout('layouts.print')]
class PrintCirculation extends Component
{
    use SortsReportCategories;
    public ?Warehouse $warehouse = null;
    public bool $isGlobal = false;
    public string $month;
    public ?int $categoryId = null;
    public string $unit = 'kg';

    public function mount($warehouse = null)
    {
        abort_unless(
            auth()->user() && auth()->user()->can('stock_mutations:read'),
            403
        );

        if ($warehouse === null || $warehouse === 'global') {
            abort_unless(
                auth()->user()->can('stock_mutations:read-global'),
                403
            );
            $this->isGlobal = true;
            $this->warehouse = null;
        } else {
            $resolved = $warehouse instanceof Warehouse ? $warehouse : Warehouse::findOrFail($warehouse);
            $this->warehouse = $resolved;
            $this->isGlobal = false;
        }
        $this->month = request()->query('month', Carbon::today()->format('Y-m'));
        $this->categoryId = request()->query('category') ? (int) request()->query('category') : null;
        $this->unit = request()->query('unit', 'kg');

        if (!$this->categoryId) {
            $this->categoryId = ItemCategory::where('name', 'like', '%TNE%')->value('id')
                ?? ItemCategory::first()?->id;
        }
    }

    public function render()
    {
        $startOfMonth = Carbon::parse($this->month . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($this->month . '-01')->endOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;

        $category = ItemCategory::find($this->categoryId);
        $items = Item::where('item_category_id', $this->categoryId)->get();
        if ($category) {
            $items = $this->sortItems($items, $category->name);
        }
        $itemIds = $items->pluck('id')->toArray();

        // 1. Initial stocks (konsisten dengan StockMutations/Show.php: seluruh mutasi sebelum tgl 1)
        $initialQuery = StockMutation::query();
        if (!$this->isGlobal) {
            $initialQuery->where('warehouse_id', $this->warehouse->id);
        }
        $initialStocks = $initialQuery
            ->whereIn('item_id', $itemIds)
            ->where(function ($q) use ($startOfMonth) {
                $q->where('mutation_date', '<', $startOfMonth->format('Y-m-d'))
                  ->orWhere(function ($sub) use ($startOfMonth) {
                      $sub->whereNull('mutation_date')
                          ->where('created_at', '<', $startOfMonth);
                  });
            })
            ->selectRaw('item_id, SUM(CASE WHEN type = "in" THEN quantity ELSE -quantity END) as balance')
            ->groupBy('item_id')
            ->pluck('balance', 'item_id')
            ->toArray();

        // 2. Monthly mutations (kecuali penyesuaian opname agar konsisten dengan layar)
        $mutQuery = StockMutation::query();
        if (!$this->isGlobal) {
            $mutQuery->where('warehouse_id', $this->warehouse->id);
        }
        $mutations = $mutQuery
            ->whereIn('item_id', $itemIds)
            ->where(function ($q) {
                $q->whereNull('reference_type')
                  ->orWhere('reference_type', '!=', StockOpname::class);
            })
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('mutation_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                  ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                      $sub->whereNull('mutation_date')
                          ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
                  });
            })
            ->selectRaw('item_id, COALESCE(mutation_date, DATE(created_at)) as effective_date, type, SUM(quantity) as total_qty')
            ->groupBy('item_id', 'effective_date', 'type')
            ->get();

        $matrixIn = [];
        $matrixOut = [];
        foreach ($mutations as $m) {
            $day = (int) Carbon::parse($m->effective_date)->format('j');
            if ($m->type === 'in') {
                $matrixIn[$day][$m->item_id] = (float) $m->total_qty;
            } elseif ($m->type === 'out') {
                $matrixOut[$day][$m->item_id] = (float) $m->total_qty;
            }
        }

        // 3. Monthly opnames
        if ($this->isGlobal) {
            $opnames = StockOpname::whereIn('item_id', $itemIds)
                ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->selectRaw('date, item_id, SUM(actual_stock) as actual_stock')
                ->groupBy('date', 'item_id')
                ->get()
                ->keyBy(fn($o) => (int) Carbon::parse($o->date)->format('j') . '_' . $o->item_id);
        } else {
            $opnames = StockOpname::where('warehouse_id', $this->warehouse->id)
                ->whereIn('item_id', $itemIds)
                ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->get()
                ->keyBy(fn($o) => (int) $o->date->format('j') . '_' . $o->item_id);
        }

        // 4. Running balances
        $runningBalances = [];
        $convertedInitialStocks = [];
        foreach ($items as $item) {
            $mult = $this->unit === 'kg' ? ((float) ($item->weight ?: 1000) / 1000) : 1.0;
            $convertedInitialStocks[$item->id] = (float) ($initialStocks[$item->id] ?? 0) * $mult;
            $runningBalances[$item->id] = $convertedInitialStocks[$item->id];
        }

        $dailyBook = [];
        $dailyActual = [];
        $dailyDiff = [];

        $totalIn = array_fill_keys($itemIds, 0);
        $totalOut = array_fill_keys($itemIds, 0);

        for ($day = 1; $day <= $daysInMonth; $day++) {
            foreach ($items as $item) {
                $mult = $this->unit === 'kg' ? ((float) ($item->weight ?: 1000) / 1000) : 1.0;
                $in = ($matrixIn[$day][$item->id] ?? 0) * $mult;
                $out = ($matrixOut[$day][$item->id] ?? 0) * $mult;
                $matrixIn[$day][$item->id] = $in;
                $matrixOut[$day][$item->id] = $out;

                $totalIn[$item->id] += $in;
                $totalOut[$item->id] += $out;

                $book = $runningBalances[$item->id] + $in - $out;
                $runningBalances[$item->id] = $book;

                $dailyBook[$day][$item->id] = $book;

                $opKey = "{$day}_{$item->id}";
                $op = $opnames->get($opKey);
                $actual = $op ? ((float) $op->actual_stock * $mult) : null;

                $dailyActual[$day][$item->id] = $actual;
                $dailyDiff[$day][$item->id] = $actual !== null ? ($actual - $book) : null;
            }
        }

        return view('livewire.stock-mutations.print-circulation', [
            'days' => range(1, $daysInMonth),
            'items' => $items,
            'category' => $category,
            'initialStocks' => $convertedInitialStocks,
            'matrixIn' => $matrixIn,
            'matrixOut' => $matrixOut,
            'dailyBook' => $dailyBook,
            'dailyActual' => $dailyActual,
            'dailyDiff' => $dailyDiff,
            'totals' => [
                'in' => $totalIn,
                'out' => $totalOut,
                'ending_book' => $runningBalances,
            ],
            'monthLabel' => $startOfMonth->translatedFormat('F Y'),
            'unit' => $this->unit,
            'isGlobal' => $this->isGlobal,
        ]);
    }
}
