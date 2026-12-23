<?php

namespace App\Livewire\DailySales;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Traits\SortsReportCategories;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class GlobalRecap extends Component
{
    use SortsReportCategories;

    #[Url]
    public string $date = '';

    #[Url]
    public $selected_category_id = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('daily_sales:read'), 403);

        if (empty($this->date)) {
            $this->date = now()->format('Y-m-d');
        }
        if (!$this->selected_category_id) {
            $this->selected_category_id = ItemCategory::where('name', 'TNE')->value('id')
                ?? ItemCategory::where('name', '!=', 'Bahan Baku Petis')->orderBy('name')->value('id');
        }
    }

    #[Computed]
    public function categories(): array
    {
        return ItemCategory::where('name', '!=', 'Bahan Baku Petis')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    #[Computed]
    public function items()
    {
        if (!$this->selected_category_id) {
            return collect();
        }
        $cat = ItemCategory::find($this->selected_category_id);
        $items = Item::where('item_category_id', $this->selected_category_id)->get();
        return $cat ? $this->sortItems($items, $cat->name) : $items;
    }

    #[Computed]
    public function matrix(): array
    {
        if (!$this->selected_category_id || !$this->date) {
            return ['rows' => [], 'colTotals' => [], 'grandTotal' => 0];
        }

        $rowsRaw = DB::table('daily_sale_items')
            ->join('daily_sales', 'daily_sales.id', '=', 'daily_sale_items.daily_sale_id')
            ->join('markets', 'markets.id', '=', 'daily_sales.market_id')
            ->where('daily_sales.item_category_id', $this->selected_category_id)
            ->whereDate('daily_sales.date', $this->date)
            ->selectRaw('daily_sales.market_id, markets.name as market_name, daily_sale_items.item_id, SUM(daily_sale_items.quantity) as total_qty')
            ->groupBy('daily_sales.market_id', 'markets.name', 'daily_sale_items.item_id')
            ->orderBy('markets.name')
            ->get();

        $rows = [];
        $colTotals = [];
        $grandTotal = 0;

        foreach ($rowsRaw as $r) {
            $mId = (int) $r->market_id;
            $itemId = (int) $r->item_id;
            $qty = (float) $r->total_qty;

            if (!isset($rows[$mId])) {
                $rows[$mId] = [
                    'market_name' => $r->market_name,
                    'items' => [],
                    'row_total' => 0,
                ];
            }

            $rows[$mId]['items'][$itemId] = $qty;
            $rows[$mId]['row_total'] += $qty;
            $colTotals[$itemId] = ($colTotals[$itemId] ?? 0) + $qty;
            $grandTotal += $qty;
        }

        return [
            'rows' => array_values($rows),
            'colTotals' => $colTotals,
            'grandTotal' => $grandTotal,
        ];
    }

    public function render()
    {
        return view('livewire.daily-sales.global-recap')
            ->title('Penjualan Harian Global');
    }
}
