<?php

namespace App\Livewire\Productions;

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
        abort_unless(auth()->user()->can('productions:read'), 403);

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

        $rowsRaw = DB::table('production_results')
            ->join('productions', 'productions.id', '=', 'production_results.production_id')
            ->join('warehouses', 'warehouses.id', '=', 'productions.warehouse_id')
            ->where('productions.item_category_id', $this->selected_category_id)
            ->whereDate('productions.date', $this->date)
            ->selectRaw('productions.warehouse_id, warehouses.name as warehouse_name, productions.team_name, production_results.item_id, SUM(production_results.quantity) as total_qty')
            ->groupBy('productions.warehouse_id', 'warehouses.name', 'productions.team_name', 'production_results.item_id')
            ->orderBy('warehouses.name')
            ->orderBy('productions.team_name')
            ->get();

        $rows = [];
        $colTotals = [];
        $grandTotal = 0;

        foreach ($rowsRaw as $r) {
            $key = $r->warehouse_id . '_' . ($r->team_name ?: '-');
            $itemId = (int) $r->item_id;
            $qty = (float) $r->total_qty;

            if (!isset($rows[$key])) {
                $rows[$key] = [
                    'warehouse_name' => $r->warehouse_name,
                    'team_name' => $r->team_name ?: '-',
                    'items' => [],
                    'row_total' => 0,
                ];
            }

            $rows[$key]['items'][$itemId] = $qty;
            $rows[$key]['row_total'] += $qty;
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
        return view('livewire.productions.global-recap')
            ->title('Produksi Harian Global');
    }
}
