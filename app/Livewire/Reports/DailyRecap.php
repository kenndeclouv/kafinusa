<?php

namespace App\Livewire\Reports;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Market;
use App\Traits\SortsReportCategories;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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
        if (!in_array($this->activeTab, ['sales', 'warehouse', 'retur', 'diff'], true)) {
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
        $retur = [];
        $diff = [];

        $startDate = $startOfMonth->format('Y-m-d');
        $endDate = $endOfMonth->format('Y-m-d');

        // 1. Penjualan Sales (agregasi SQL langsung tanpa hidrasi Eloquent ribuan baris)
        $salesRows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
            ->whereIn('order_items.item_id', $itemIds)
            ->whereBetween('order_books.book_date', [$startDate, $endDate])
            ->when($marketId !== 'all' && is_numeric($marketId), fn ($q) => $q->where('order_books.market_id', (int) $marketId))
            ->selectRaw('DAY(order_books.book_date) as day, order_items.item_id, SUM(order_items.quantity) as total_qty')
            ->groupByRaw('DAY(order_books.book_date), order_items.item_id')
            ->get();

        foreach ($salesRows as $row) {
            $sales[(int) $row->day][(int) $row->item_id] = (float) $row->total_qty;
        }

        // 2. Penjualan Gudang Netto & Retur Gudang (agregasi SQL langsung dari DailySaleItem)
        $warehouseRows = DB::table('daily_sale_items')
            ->join('daily_sales', 'daily_sales.id', '=', 'daily_sale_items.daily_sale_id')
            ->where('daily_sales.item_category_id', $categoryId)
            ->whereIn('daily_sale_items.item_id', $itemIds)
            ->whereBetween('daily_sales.date', [$startDate, $endDate])
            ->when($marketId !== 'all' && is_numeric($marketId), fn ($q) => $q->where('daily_sales.market_id', (int) $marketId))
            ->selectRaw('DAY(daily_sales.date) as day, daily_sale_items.item_id, SUM(daily_sale_items.quantity - COALESCE(daily_sale_items.return_quantity, 0)) as total_qty, SUM(COALESCE(daily_sale_items.return_quantity, 0)) as retur_qty')
            ->groupByRaw('DAY(daily_sales.date), daily_sale_items.item_id')
            ->get();

        foreach ($warehouseRows as $row) {
            $warehouse[(int) $row->day][(int) $row->item_id] = (float) $row->total_qty;
            $rQty = (float) $row->retur_qty;
            if ($rQty > 0) {
                $retur[(int) $row->day][(int) $row->item_id] = $rQty;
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
            'retur' => $retur,
            'diff' => $diff,
            'month_label' => $startOfMonth->translatedFormat('F Y'),
        ];
    }

    #[Computed]
    public function availableMonths(): array
    {
        $options = [];
        $base = now()->startOfMonth();
        for ($i = 2; $i >= -12; $i--) {
            $d = $base->copy()->addMonths($i);
            $options[$d->format('Y-m')] = $d->translatedFormat('F Y');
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
        $v = Cache::get('dashboard_cache_version', 1);
        $cacheKey = "daily_recap_{$this->month}_{$this->categoryId}_{$this->marketId}_v{$v}";

        return Cache::rememberForever($cacheKey, function () {
            return self::buildMonthlyPayload($this->month, $this->categoryId, $this->marketId);
        });
    }

    public function render()
    {
        return view('livewire.reports.daily-recap')
            ->title('Rekapitulasi Penjualan');
    }
}
