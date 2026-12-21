<?php

namespace App\Livewire\Reports;

use App\Models\DailySale;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Market;
use App\Models\OrderBook;
use App\Traits\SortsReportCategories;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class DailyRecap extends Component
{
    use SortsReportCategories;

    #[Url]
    public string $month = '';

    #[Url]
    public ?int $categoryId = null;

    #[Url]
    public string $marketId = 'all';

    #[Url]
    public string $activeTab = 'diff'; // 'sales' | 'warehouse' | 'diff'

    public function mount(): void
    {
        abort_unless(
            auth()->user() && auth()->user()->can('reports:daily-recap'),
            403
        );

        if (empty($this->month)) {
            $this->month = now()->format('Y-m');
        }
        if (!$this->categoryId) {
            $this->categoryId = ItemCategory::where('name', 'TNE')->value('id')
                ?? ItemCategory::orderBy('name')->value('id');
        }
        if (!in_array($this->activeTab, ['sales', 'warehouse', 'diff'], true)) {
            $this->activeTab = 'diff';
        }
    }

    /**
     * Susun matriks bulanan (TGL 1..daysInMonth × Item) untuk:
     * - sales: OrderBook / OrderItem
     * - warehouse: DailySale / DailySaleItem (agregasi semua gudang)
     * - diff: warehouse - sales
     */
    public static function buildMonthlyPayload(string $month, ?int $categoryId, string $marketId = 'all'): array
    {
        $startOfMonth = Carbon::parse($month . '-01')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;

        if (!$categoryId) {
            return ['days' => range(1, $daysInMonth), 'sales' => [], 'warehouse' => [], 'diff' => []];
        }

        $itemIds = Item::where('item_category_id', $categoryId)->pluck('id')->all();
        if (empty($itemIds)) {
            return ['days' => range(1, $daysInMonth), 'sales' => [], 'warehouse' => [], 'diff' => []];
        }

        $sales = [];
        $warehouse = [];
        $diff = [];

        // 1. Penjualan Sales (OrderBook -> Order -> OrderItem)
        $orderBooksQuery = OrderBook::with(['orders.orderItems'])
            ->whereBetween('book_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')]);
        if ($marketId !== 'all' && is_numeric($marketId)) {
            $orderBooksQuery->where('market_id', (int) $marketId);
        }
        $orderBooks = $orderBooksQuery->get();

        foreach ($orderBooks as $book) {
            $day = (int) $book->book_date->format('j');
            foreach ($book->orders as $order) {
                foreach ($order->orderItems as $oi) {
                    if (!in_array($oi->item_id, $itemIds, true)) {
                        continue;
                    }
                    $sales[$day][$oi->item_id] = ($sales[$day][$oi->item_id] ?? 0) + (float) $oi->quantity;
                }
            }
        }

        // 2. Penjualan Gudang (DailySale -> DailySaleItem)
        $dailySalesQuery = DailySale::with('items')
            ->where('item_category_id', $categoryId)
            ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')]);
        if ($marketId !== 'all' && is_numeric($marketId)) {
            $dailySalesQuery->where('market_id', (int) $marketId);
        }
        $dailySales = $dailySalesQuery->get();

        foreach ($dailySales as $sale) {
            $day = (int) $sale->date->format('j');
            foreach ($sale->items as $si) {
                if (!in_array($si->item_id, $itemIds, true)) {
                    continue;
                }
                $warehouse[$day][$si->item_id] = ($warehouse[$day][$si->item_id] ?? 0) + (float) $si->quantity;
            }
        }

        // 3. Selisih (Gudang - Sales)
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dayItems = array_unique(array_merge(
                array_keys($sales[$d] ?? []),
                array_keys($warehouse[$d] ?? [])
            ));
            foreach ($dayItems as $itemId) {
                $w = (float) ($warehouse[$d][$itemId] ?? 0);
                $s = (float) ($sales[$d][$itemId] ?? 0);
                $diff[$d][$itemId] = $w - $s;
            }
        }

        return [
            'days' => range(1, $daysInMonth),
            'sales' => $sales,
            'warehouse' => $warehouse,
            'diff' => $diff,
            'month_label' => $startOfMonth->translatedFormat('F Y'),
        ];
    }

    #[Computed]
    public function availableMonths(): array
    {
        $options = [];
        $start = now()->subMonths(12)->startOfMonth();
        $end = now()->addMonths(2)->startOfMonth();
        $cursor = $end->copy();
        while ($cursor->gte($start)) {
            $options[$cursor->format('Y-m')] = $cursor->translatedFormat('F Y');
            $cursor->subMonth();
        }
        return $options;
    }

    #[Computed]
    public function categoriesOptions(): array
    {
        return ItemCategory::where('name', '!=', 'Bahan Baku Petis')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    #[Computed]
    public function marketsOptions(): array
    {
        return ['all' => 'Semua Pasar'] + Market::orderBy('name')->pluck('name', 'id')->toArray();
    }

    #[Computed]
    public function items()
    {
        if (!$this->categoryId) {
            return collect();
        }
        $cat = ItemCategory::find($this->categoryId);
        $items = Item::where('item_category_id', $this->categoryId)->get();
        return $cat ? $this->sortItems($items, $cat->name) : $items;
    }

    #[Computed]
    public function payload(): array
    {
        return self::buildMonthlyPayload($this->month, $this->categoryId, $this->marketId);
    }

    public function render()
    {
        return view('livewire.reports.daily-recap')
            ->title('Rekapitulasi Penjualan');
    }
}
