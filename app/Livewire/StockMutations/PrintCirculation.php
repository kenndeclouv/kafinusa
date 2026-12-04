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

#[Layout('layouts.empty')]
class PrintCirculation extends Component
{
    use SortsReportCategories;
    public Warehouse $warehouse;
    public string $month;
    public ?int $categoryId = null;
    public string $unit = 'kg';

    public function mount(Warehouse $warehouse)
    {
        abort_unless(
            auth()->user() && auth()->user()->can('stock_mutations:read'),
            403
        );

        $this->warehouse = $warehouse;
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

        // 1. Initial stocks
        $initialStocks = StockMutation::where('warehouse_id', $this->warehouse->id)
            ->whereIn('item_id', $itemIds)
            ->where('mutation_date', '<', $startOfMonth->format('Y-m-d'))
            ->selectRaw('item_id, SUM(CASE WHEN type = "in" THEN quantity ELSE -quantity END) as balance')
            ->groupBy('item_id')
            ->pluck('balance', 'item_id')
            ->toArray();

        // 2. Monthly mutations
        $mutations = StockMutation::where('warehouse_id', $this->warehouse->id)
            ->whereIn('item_id', $itemIds)
            ->whereBetween('mutation_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
            ->selectRaw('item_id, mutation_date, type, SUM(quantity) as total_qty')
            ->groupBy('item_id', 'mutation_date', 'type')
            ->get();

        $matrixIn = [];
        $matrixOut = [];
        foreach ($mutations as $m) {
            $day = (int) Carbon::parse($m->mutation_date)->format('j');
            if ($m->type === 'in') {
                $matrixIn[$day][$m->item_id] = (int) $m->total_qty;
            } elseif ($m->type === 'out') {
                $matrixOut[$day][$m->item_id] = (int) $m->total_qty;
            }
        }

        // 3. Monthly opnames
        $opnames = StockOpname::where('warehouse_id', $this->warehouse->id)
            ->whereIn('item_id', $itemIds)
            ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
            ->get()
            ->keyBy(fn($o) => (int) $o->date->format('j') . '_' . $o->item_id);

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
                $dailyDiff[$day][$item->id] = $book - ($actual ?? 0);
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
        ]);
    }
}
